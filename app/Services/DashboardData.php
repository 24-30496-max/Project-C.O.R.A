<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\SensorReading;
use App\Models\TargetRange;

/** Dashboard API data: one JSON-ready snapshot of the greenhouse, used by pages and by polling. */
class DashboardData
{
    /** Words shown next to a reading when it is outside its target range. */
    private const STATUS_TEXT = [
        'temperature_c' => ['high' => 'Too hot', 'low' => 'Too cool'],
        'humidity_pct' => ['high' => 'Too humid', 'low' => 'Too dry'],
        'soil_raw' => ['high' => 'Soil dry', 'low' => 'Soil wet'],
        'light_lux' => ['high' => 'Very bright', 'low' => 'Dark'],
        'water_distance_cm' => ['high' => 'Tank low', 'low' => 'Tank full'],
        'gas_raw' => ['high' => 'Gas spike', 'low' => 'Very clean'],
    ];

    public function snapshot(): array
    {
        $device = Device::current();
        $reading = $device
            ? SensorReading::where('device_id', $device->id)->orderByDesc('recorded_at')->first()
            : null;

        return [
            'server_time' => now()->toIso8601String(),
            'device' => $this->device($device),
            'recorded_at' => $reading?->recorded_at?->toIso8601String(),
            'metrics' => $this->metrics($reading),
            'equipment' => $this->equipment(),
            'alerts' => Alert::open()->orderByRaw("CASE severity WHEN 'critical' THEN 0 ELSE 1 END")->orderByDesc('opened_at')->get()
                ->map(fn (Alert $a) => [
                    'id' => $a->id,
                    'code' => $a->code,
                    'severity' => $a->severity,
                    'message' => $a->message,
                    'detail' => $a->detail,
                    'opened_at' => $a->opened_at->toIso8601String(),
                    'acknowledged' => $a->acknowledged_at !== null,
                ])->values(),
        ];
    }

    private function device(?Device $device): array
    {
        if (! $device) {
            return ['exists' => false, 'online' => false, 'name' => null, 'is_simulator' => false, 'emergency_locked' => false, 'age_seconds' => null];
        }

        return [
            'exists' => true,
            'online' => $device->isOnline(),
            'name' => $device->name,
            'is_simulator' => $device->is_simulator,
            'emergency_locked' => $device->emergency_locked,
            'age_seconds' => $device->last_seen_at ? (int) $device->last_seen_at->diffInSeconds(now(), true) : null,
        ];
    }

    private function metrics(?SensorReading $reading): array
    {
        $ranges = TargetRange::all()->keyBy('metric');
        $scales = config('greenhouse.scales');
        $out = [];

        foreach (SensorReading::METRICS as $metric) {
            $range = $ranges->get($metric);
            $value = $reading?->{$metric};
            $min = $range?->min_value;
            $max = $range?->max_value;
            $faulty = $reading && ! $reading->dht_ok && in_array($metric, ['temperature_c', 'humidity_pct'], true);

            $status = 'none';
            $text = $faulty ? 'Sensor fault' : 'No data';

            if ($value !== null && ! $faulty) {
                $status = 'ok';
                $text = 'In range';

                if ($min !== null && $value < $min) {
                    $status = 'low';
                }
                if ($max !== null && ($metric === 'temperature_c' ? $value >= $max : $value > $max)) {
                    $status = 'high';
                }
                if ($status !== 'ok') {
                    $text = self::STATUS_TEXT[$metric][$status];
                }
            } elseif ($faulty) {
                $status = 'fault';
                $value = null;
            }

            $out[] = [
                'key' => $metric,
                'label' => $range?->label ?? $metric,
                'unit' => $range?->unit,
                'value' => $value,
                'min' => $min,
                'max' => $max,
                'status' => $status,
                'status_text' => $text,
                'calibrated' => (bool) $range?->is_calibrated,
                'scale' => $scales[$metric],
            ];
        }

        return $out;
    }

    private function equipment(): array
    {
        $open = EquipmentCommand::whereIn('status', ['pending', 'delivered'])
            ->whereNotNull('equipment_id')->get()->keyBy('equipment_id');

        return Equipment::orderBy('id')->get()->map(function (Equipment $e) use ($open) {
            $cfg = config("greenhouse.equipment.{$e->key}", []);
            $pending = $open->get($e->id);

            return [
                'key' => $e->key,
                'label' => $e->label,
                'is_on' => $e->is_on,
                'state' => $e->stateLabel(),
                'source' => $e->last_source,
                'changed_at' => $e->last_changed_at?->toIso8601String(),
                'verb_on' => $cfg['verb_on'] ?? 'Turn on',
                'verb_off' => $cfg['verb_off'] ?? 'Turn off',
                'pending' => $pending ? $pending->action : null,
            ];
        })->values()->all();
    }
}
