<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use App\Models\SensorReading;
use App\Models\TargetRange;
use App\Support\SensorConverter;
use Illuminate\Support\Collection;

/**
 * Alert and Notification Service.
 * Mirrors the LCD warnings from the system specification. One open alert per code;
 * it is resolved automatically when the condition clears.
 */
class AlertService
{
    /** code => [message (same wording as the LCD), severity] */
    public const DEFINITIONS = [
        'EMERGENCY' => ['EMERGENCY: HOLD STOP', 'critical'],
        'TANK_LOW' => ['WARNING: TANK LOW', 'critical'],
        'GAS_SPIKE' => ['WARNING: GAS SPIKE', 'critical'],
        'DHT22' => ['WARNING: DHT22', 'warning'],
        'TEMP_HIGH' => ['WARNING: TEMP HIGH', 'warning'],
        'HUM_LOW' => ['WARNING: HUM LOW', 'warning'],
        'HUM_HIGH' => ['WARNING: HUM HIGH', 'warning'],
        'SOIL_DRY' => ['WARNING: SOIL DRY', 'warning'],
        'DARK' => ['WARNING: DARK', 'warning'],
        'OFFLINE' => ['WARNING: NO DATA FROM CONTROLLER', 'critical'],
    ];

    /** alert code => target_ranges.metric whose max_alert_repeats applies (others use the default of 5). */
    private const REPEAT_METRIC = [
        'TEMP_HIGH' => 'temperature_c', 'DHT22' => 'temperature_c', 'HUM_LOW' => 'humidity_pct', 'HUM_HIGH' => 'humidity_pct',
        'SOIL_DRY' => 'soil_moisture', 'DARK' => 'light_lux', 'TANK_LOW' => 'water_distance_cm', 'GAS_SPIKE' => 'gas_raw',
    ];

    public function __construct(private SmsService $sms)
    {
    }

    public function evaluate(SensorReading $reading): void
    {
        $isSimulator = (bool) $reading->device?->is_simulator; // demo data must never cost SMS credit
        $ranges = TargetRange::all()->keyBy('metric');
        $active = $this->activeConditions($reading, $ranges);
        $open = Alert::open()->get()->keyBy('code');

        foreach ($active as $code => $detail) {
            $alert = $open->get($code);

            if (! $alert) {
                [$message, $severity] = self::DEFINITIONS[$code];
                $alert = Alert::create([
                    'code' => $code,
                    'severity' => $severity,
                    'message' => $message,
                    'detail' => $detail,
                    'opened_at' => now(),
                ]);
            }

            // New and still-open alerts both go through the repeat limit (owner-only, default 5 per issue).
            // Defer external TextBee HTTP call until after the response is sent to keep telemetry fast.
            if (! $isSimulator && $this->sms->enabled()) {
                $repeatLimit = $this->repeatLimit($code, $ranges);
                $sms = $this->sms;
                dispatch(function () use ($sms, $alert, $repeatLimit) {
                    $sms->notifyAlert($alert, $repeatLimit);
                })->afterResponse();
            }
        }

        foreach ($open as $code => $alert) {
            if (! array_key_exists($code, $active)) {
                $alert->forceFill(['resolved_at' => now()])->save();
            }
        }
    }

    /**
     * Raises one OFFLINE alert (and its SMS) when the real controller has gone silent.
     * It is resolved by evaluate() as soon as the controller reports again.
     * Run every minute by the scheduler (greenhouse:check-connection). The demo simulator is ignored.
     */
    public function checkConnection(): bool
    {
        $existing = Alert::open()->where('code', 'OFFLINE')->first();
        if ($existing) {
            // Still silent: repeat the owner SMS within the limit.
            $this->sms->notifyAlert($existing, $this->repeatLimit('OFFLINE', TargetRange::all()->keyBy('metric')));

            return false;
        }

        $lost = Device::query()
            ->where('is_simulator', false)
            ->whereNotNull('last_seen_at')
            ->get()
            ->first(fn (Device $device) => ! $device->isOnline());

        if (! $lost) {
            return false;
        }

        [$message, $severity] = self::DEFINITIONS['OFFLINE'];
        $alert = Alert::create([
            'code' => 'OFFLINE',
            'severity' => $severity,
            'message' => $message,
            'detail' => sprintf('%s last reported at %s.', $lost->name, $lost->last_seen_at->timezone(config('app.timezone'))->format('H:i')),
            'opened_at' => now(),
        ]);
        $this->sms->notifyAlert($alert, $this->repeatLimit('OFFLINE', TargetRange::all()->keyBy('metric')));

        return true;
    }

    private function repeatLimit(string $code, Collection $ranges): int
    {
        $metric = self::REPEAT_METRIC[$code] ?? null;

        return max(0, (int) ($ranges->get($metric)?->max_alert_repeats ?? 5));
    }

    /** @return array<string, string> code => detail text */
    private function activeConditions(SensorReading $r, Collection $ranges): array
    {
        $active = [];

        if ($r->emergency_stop) {
            $active['EMERGENCY'] = 'Emergency stop is engaged on the controller.';
        }

        if (! $r->dht_ok) {
            $active['DHT22'] = 'The temperature and humidity sensor is not responding.';
        } else {
            $tempLimit = $ranges->get('temperature_c')?->max_value ?? config('greenhouse.rules.temp_high_c');
            if ($r->temperature_c !== null && $r->temperature_c >= $tempLimit) {
                $active['TEMP_HIGH'] = sprintf('%.1f °C, limit %.1f °C', $r->temperature_c, $tempLimit);
            }

            $hum = $ranges->get('humidity_pct');
            if ($r->humidity_pct !== null && $hum) {
                if ($hum->min_value !== null && $r->humidity_pct < $hum->min_value) {
                    $active['HUM_LOW'] = sprintf('%.0f %%, minimum %.0f %%', $r->humidity_pct, $hum->min_value);
                }
                if ($hum->max_value !== null && $r->humidity_pct > $hum->max_value) {
                    $active['HUM_HIGH'] = sprintf('%.0f %%, maximum %.0f %%', $r->humidity_pct, $hum->max_value);
                }
            }
        }

        $soil = $ranges->get('soil_moisture') ?? $ranges->get('soil_raw');
        $soilPct = $r->soil_moisture ?? SensorConverter::soilPct($r->soil_raw);
        if ($soilPct !== null && $soil?->min_value !== null && $soilPct < $soil->min_value) {
            $active['SOIL_DRY'] = sprintf('Soil moisture %.1f%%, dry below %.0f%%', $soilPct, $soil->min_value);
        }

        $light = $ranges->get('light_lux');
        if ($r->light_lux !== null && $light?->min_value !== null && $r->light_lux < $light->min_value) {
            $active['DARK'] = sprintf('%.0f lux, minimum %.0f lux', $r->light_lux, $light->min_value);
        }

        $water = $ranges->get('water_distance_cm');
        if ($r->water_distance_cm !== null && $water?->max_value !== null && $r->water_distance_cm > $water->max_value) {
            $active['TANK_LOW'] = sprintf('Water surface %.1f cm below the sensor, limit %.1f cm', $r->water_distance_cm, $water->max_value);
        }

        $gas = $ranges->get('gas_raw');
        $gasPct = SensorConverter::gasPct($r->gas_raw);
        if ($gasPct !== null && $gas?->max_value !== null && $gasPct > $gas->max_value) {
            $active['GAS_SPIKE'] = sprintf('Air-quality reading %.1f%%, limit %.0f%%', $gasPct, $gas->max_value);
        }

        return $active;
    }
}
