<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\EquipmentCommand;
use App\Models\TargetRange;
use App\Services\DeviceGateway;
use App\Services\ReadingIngestor;
use Illuminate\Console\Command;

/**
 * Demo simulator. It sends readings through the same code as the real Device API
 * (ReadingIngestor and DeviceGateway) and follows the automation rules from the specification.
 * The dashboard clearly labels data from this device as simulated.
 */
class SimulateGreenhouse extends Command
{
    protected $signature = 'greenhouse:simulate
        {--once : Send a single reading and stop}
        {--interval=5 : Seconds between readings}
        {--scenario=normal : normal, hot, dry, gas or lowtank}
        {--hour= : Pretend it is this hour (0-23), e.g. --hour=2 to see the grow lights switch on}';

    protected $description = 'Send simulated greenhouse readings so the dashboard can be demonstrated without hardware.';

    public function handle(ReadingIngestor $ingestor, DeviceGateway $gateway): int
    {
        $scenario = (string) $this->option('scenario');
        if (! in_array($scenario, ['normal', 'hot', 'dry', 'gas', 'lowtank'], true)) {
            $this->error('Scenario must be one of: normal, hot, dry, gas, lowtank.');

            return self::FAILURE;
        }

        $device = Device::firstOrCreate(
            ['api_key_hash' => hash('sha256', 'simulator|'.config('app.key'))],
            ['name' => 'Demo simulator', 'is_simulator' => true],
        );

        $rules = config('greenhouse.rules');
        $s = [
            'temp' => 26.0, 'hum' => 68.0, 'soil' => 1700, 'tank' => 8.0, 'gas' => 900,
            'out' => ['pump' => false, 'fans' => false, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => true],
            'locked' => false, 'override' => [], 'dry_since' => null, 'pump_until' => 0.0, 'last_pump' => 0.0,
        ];

        $this->info("Simulating (scenario: {$scenario}). Press Ctrl+C to stop.");

        do {
            $ranges = TargetRange::all()->keyBy('metric');
            $now = microtime(true);
            $hour = $this->option('hour') !== null ? (int) $this->option('hour') : (int) now()->setTimezone('Asia/Manila')->format('G');

            // --- environment ---
            $sun = ($hour >= 6 && $hour <= 18) ? sin(M_PI * ($hour - 6) / 12) : 0.0;
            $lux = round($sun * 18000 + mt_rand(0, 40), 1);
            $tempTarget = 23 + 6 * $sun + ($scenario === 'hot' ? 10 : 0) - ($s['out']['fans'] ? 3 : 0);
            $s['temp'] += ($tempTarget - $s['temp']) * 0.15 + (mt_rand(-10, 10) / 100);
            $humTarget = 72 - ($s['temp'] - 24) * 1.5 + ($s['out']['humidifier'] ? 10 : 0) - ($s['out']['fans'] ? 8 : 0);
            $s['hum'] += ($humTarget - $s['hum']) * 0.2 + (mt_rand(-20, 20) / 100);
            $s['soil'] += $scenario === 'dry' ? 60 : 4;
            $s['tank'] = $scenario === 'lowtank' ? 28.0 : min(max($s['tank'] + 0.01, 6.0), 14.0);
            $s['gas'] = $scenario === 'gas' ? 3000 + mt_rand(0, 200) : 850 + mt_rand(0, 100);

            if ($s['out']['pump']) {
                $s['soil'] -= 150;
                $s['tank'] += 0.2;
            }
            $s['soil'] = (int) max(700, min(3200, $s['soil']));

            // --- automation rules (file.md section 9) ---
            $soilMax = $ranges->get('soil_raw')?->max_value;
            $luxMin = $ranges->get('light_lux')?->min_value;
            $gasRange = $ranges->get('gas_raw');
            $gasMax = $gasRange?->max_value;
            $gasEnabled = (bool) ($gasRange?->is_calibrated ?? true);
            $tankMax = $ranges->get('water_distance_cm')?->max_value;

            $tankLow = $tankMax !== null && $s['tank'] > $tankMax;
            $tempHigh = $s['temp'] >= $rules['temp_high_c'];
            $gasPct = \App\Support\SensorConverter::gasPct($s['gas']) ?? 0.0;
            $gasNeedFan = false;
            if ($gasEnabled && $gasMax !== null) {
                $gasHyst = max(0.0, (float) $gasMax - 5.0);
                $gasNeedFan = $gasPct > (float) $gasMax || ($s['out']['fans'] && $gasPct > $gasHyst);
            }

            $s['override'] = array_filter($s['override'], fn ($o) => $o['until'] > $now);

            if ($s['locked']) {
                $s['out'] = ['pump' => false, 'fans' => false, 'humidifier' => false, 'grow_lights' => false, 'vent_open' => false];
            } else {
                $auto = [
                    'grow_lights' => $luxMin !== null && $lux < $luxMin,
                    'humidifier' => $tempHigh,
                    'fans' => $tempHigh || $gasNeedFan,
                    'vent_open' => ! $tempHigh,
                ];

                $dry = $soilMax !== null && $s['soil'] > $soilMax;
                $s['dry_since'] = $dry ? ($s['dry_since'] ?? $now) : null;

                if (! $s['out']['pump'] && $dry && $s['dry_since'] !== null
                    && ($now - $s['dry_since']) >= $rules['soil_dry_hold_seconds']
                    && ($now - $s['last_pump']) >= $rules['pump_auto_wait_minutes'] * 60
                    && ! $tankLow) {
                    $s['pump_until'] = $now + app(\App\Services\EquipmentService::class)->timeOnSeconds('water_pump');
                    $s['last_pump'] = $now;
                    $auto['pump'] = true;
                } else {
                    $auto['pump'] = $s['out']['pump'] && $now < $s['pump_until'];
                }

                foreach ($auto as $key => $value) {
                    $s['out'][$key] = isset($s['override'][$key]) ? $s['override'][$key]['state'] : $value;
                }
                if ($tankLow) {
                    $s['out']['pump'] = false; // water-tank low blocks the pump
                }
            }

            // --- send like the real controller ---
            $payload = [
                'temperature_c' => round($s['temp'], 1),
                'humidity_pct' => round(max(20, min(98, $s['hum'])), 1),
                'soil_raw' => $s['soil'],
                'light_lux' => $lux,
                'water_distance_cm' => round($s['tank'], 1),
                'gas_raw' => $s['gas'],
                'dht_ok' => true,
                'emergency_stop' => $s['locked'],
                'outputs' => $s['out'],
                'firmware' => 'simulator',
            ];

            $ingestor->ingest($device, $payload, '127.0.0.1');

            foreach ($gateway->pull($device) as $command) {
                $model = EquipmentCommand::find($command['id']);
                if (! $model) {
                    continue;
                }

                $expires = $now + 120;
                if ($command['action'] === 'emergency_stop') {
                    $s['locked'] = true;
                    $s['override'] = [];
                } elseif ($command['action'] === 'emergency_release') {
                    $s['locked'] = false;
                } else {
                    $field = $command['equipment'] === 'vent' ? 'vent_open' : $command['equipment'];
                    $s['override'][$field] = ['state' => $command['action'] === 'on', 'until' => $expires];
                    $s['out'][$field] = $command['action'] === 'on';
                }

                $gateway->acknowledge($device, $model, true);
                $this->line("  command {$command['id']}: {$command['equipment']} {$command['action']}");
            }

            $this->line(sprintf(
                '%s  %.1f°C  %.0f%%  soil %d  %d lux  tank %.1f cm  gas %d  | pump:%s fans:%s hum:%s lights:%s vent:%s',
                now()->format('H:i:s'), $payload['temperature_c'], $payload['humidity_pct'], $s['soil'], $lux, $s['tank'], $s['gas'],
                (int) $s['out']['pump'], (int) $s['out']['fans'], (int) $s['out']['humidifier'], (int) $s['out']['grow_lights'], (int) $s['out']['vent_open'],
            ));

            if ($this->option('once')) {
                break;
            }

            sleep(max(1, (int) $this->option('interval')));
        } while (true);

        return self::SUCCESS;
    }
}
