<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\EquipmentEvent;
use App\Models\SensorReading;
use App\Models\TargetRange;
use App\Support\SensorConverter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/** Dashboard API data: one JSON-ready snapshot of the greenhouse, used by pages and by polling. */
class DashboardData
{
    /** Words shown next to a reading when it is outside its target range. */
    private const STATUS_TEXT = [
        'temperature_c' => ['high' => 'Too hot', 'low' => 'Too cool'],
        'humidity_pct' => ['high' => 'Too humid', 'low' => 'Too dry'],
        'soil_moisture' => ['high' => 'Soil wet', 'low' => 'Soil dry'],
        'soil_raw' => ['high' => 'Soil wet', 'low' => 'Soil dry'],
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
            'equipment' => $this->equipment($device),
            'events' => $this->recentEvents(),
            'commands' => $this->recentCommands(),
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
            if ($metric === 'soil_moisture' && ! $range) {
                $range = $ranges->get('soil_raw');
            }
            $rawValue = $reading?->{$metric};
            if ($metric === 'soil_moisture' && $rawValue === null && $reading?->soil_raw !== null) {
                $value = SensorConverter::soilPct($reading->soil_raw);
            } else {
                $value = SensorConverter::convert($metric, $rawValue);
            }
            $min = $range?->min_value;
            $max = $range?->max_value;
            if ($metric === 'gas_raw' && (($min !== null && $min >= 50) || ($max !== null && $max > 100))) {
                $min = 0.0;
                $max = 30.0;
            }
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

            $label = match ($metric) {
                'soil_moisture', 'soil_raw' => 'Soil moisture',
                'gas_raw' => 'Air quality (MQ-135)',
                default => $range?->label ?? $metric,
            };
            $unit = in_array($metric, ['soil_moisture', 'soil_raw', 'gas_raw'], true) ? '%' : $range?->unit;

            $out[] = [
                'key' => $metric,
                'label' => $label,
                'unit' => $unit,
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

    private function equipment(?Device $device = null): array
    {
        $open = EquipmentCommand::whereIn('status', ['pending', 'delivered'])
            ->whereNotNull('equipment_id')->get()->keyBy('equipment_id');

        $pumpLockUntil = null;
        $pumpLockRemaining = 0;
        if ($device) {
            $cachedUntil = Cache::get("pump_lock_until:device:{$device->id}");
            if (is_string($cachedUntil) && $cachedUntil !== '') {
                try {
                    $until = Carbon::parse($cachedUntil);
                    $diff = (int) ceil(now()->diffInSeconds($until, false));
                    if ($diff > 0) {
                        $pumpLockUntil = $until->toIso8601String();
                        $pumpLockRemaining = $diff;
                    }
                } catch (\Throwable) {
                }
            }
        }

        return Equipment::orderBy('id')->get()->map(function (Equipment $e) use ($open, $pumpLockUntil, $pumpLockRemaining) {
            $cfg = config("greenhouse.equipment.{$e->key}", []);
            $pending = $open->get($e->id);
            $isPump = $e->key === 'water_pump';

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
                'lock_remaining_sec' => $isPump ? $pumpLockRemaining : 0,
                'lock_until' => $isPump ? $pumpLockUntil : null,
            ];
        })->values()->all();
    }

    private const COMPACT_LABELS = [
        'water_pump' => 'Water pump',
        'ventilation_fans' => 'Ventilation fans',
        'humidifier' => 'Misting humidifier',
        'grow_lights' => 'Grow lights',
        'mesh_cover' => 'Retractable mesh cover',
    ];

    private function recentEvents(): array
    {
        return EquipmentEvent::with(['equipment:id,label,key'])
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(function (EquipmentEvent $ev) {
                $key = $ev->equipment?->key;

                return [
                    'label' => $key ? (self::COMPACT_LABELS[$key] ?? $ev->equipment->label) : 'System',
                    'time' => $ev->created_at->timezone('Asia/Manila')->format('H:i:s'),
                    'is_on' => (bool) $ev->is_on,
                    'state' => $key ? (config("greenhouse.equipment.{$key}." . ($ev->is_on ? 'on' : 'off')) ?? ($ev->is_on ? 'Running' : 'Stopped')) : ($ev->is_on ? 'On' : 'Off'),
                    'source' => $ev->source === 'auto' ? 'Auto rule' : 'Manual',
                ];
            })
            ->values()
            ->all();
    }

    private function recentCommands(): array
    {
        return EquipmentCommand::with(['equipment:id,label,key'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (EquipmentCommand $c) {
                $key = $c->equipment?->key;
                $statusLabel = match ($c->status) {
                    'applied', 'completed' => 'Done',
                    'delivered' => 'Delivered',
                    'cancelled' => 'Cancelled',
                    'expired' => 'Superseded',
                    'rejected' => 'Rejected',
                    default => 'Pending',
                };

                return [
                    'label' => $key ? (self::COMPACT_LABELS[$key] ?? $c->equipment->label) : 'System',
                    'time' => $c->created_at->timezone('Asia/Manila')->format('H:i:s'),
                    'action' => ucfirst($c->action),
                    'status' => $c->status,
                    'status_label' => $statusLabel,
                ];
            })
            ->values()
            ->all();
    }
}
