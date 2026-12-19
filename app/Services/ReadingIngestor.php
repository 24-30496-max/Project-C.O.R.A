<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Equipment;
use App\Models\EquipmentCommand;
use App\Models\SensorReading;
use App\Support\SensorConverter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Sensor Module intake: stores a reading, syncs equipment state, then evaluates alerts. */
class ReadingIngestor
{
    /** equipment key => accepted field names in the device payload "outputs" / "actuators" / "relays" */
    private const OUTPUT_FIELDS = [
        'water_pump' => ['pump', 'water_pump', 'r1', 'relay1'],
        'ventilation_fans' => ['fans', 'fan', 'intake_fan', 'exhaust_fan', 'exhaust_fans', 'ventilation_fans', 'exhaust', 'r3', 'relay3'],
        'humidifier' => ['humidifier', 'misting', 'mist', 'r2', 'relay2'],
        'grow_lights' => ['grow_lights', 'lights', 'light', 'grow_light', 'r4', 'relay4'],
        'mesh_cover' => ['vent_open', 'mesh_cover', 'shade_mesh', 'mesh', 'shade', 'cover', 'vent', 'shade_deg', 'shade_angle', 'servo'],
    ];

    private const ANGLE_FIELDS = ['shade_deg', 'shade_angle', 'servo'];

    public function __construct(
        private AlertService $alerts,
        private EquipmentService $equipment,
        private CoraAiStatusService $aiStatus,
    ) {
    }

    public function ingest(Device $device, array $data, ?string $ip = null): SensorReading
    {
        $reading = DB::transaction(function () use ($device, $data, $ip) {
            $soilMoisture = isset($data['soil_moisture']) && $data['soil_moisture'] !== null
                ? round(max(0.0, min(100.0, (float) $data['soil_moisture'])), 1)
                : (isset($data['soil_raw']) ? SensorConverter::soilPct($data['soil_raw']) : null);

            $reading = SensorReading::create([
                'device_id' => $device->id,
                'temperature_c' => $data['temperature_c'] ?? null,
                'humidity_pct' => $data['humidity_pct'] ?? null,
                'soil_raw' => $data['soil_raw'] ?? null,
                'soil_moisture' => $soilMoisture,
                'light_lux' => $data['light_lux'] ?? null,
                'water_distance_cm' => $data['water_distance_cm'] ?? null,
                'gas_raw' => $data['gas_raw'] ?? null,
                'dht_ok' => (bool) ($data['dht_ok'] ?? true),
                // The v1 telemetry body has no emergency flag, so keep the lock the server already knows.
                'emergency_stop' => (bool) ($data['emergency_stop'] ?? $device->emergency_locked),
                'recorded_at' => now(),
            ]);

            $newFirmware = $data['firmware'] ?? $device->firmware;
            $now = now();
            if (
                (bool) $device->emergency_locked !== (bool) $reading->emergency_stop
                || $device->firmware !== $newFirmware
                || ($ip !== null && $device->last_ip !== $ip)
                || $device->last_seen_at === null
                || $device->last_seen_at->lt($now->copy()->subSeconds(5))
            ) {
                $device->forceFill([
                    'last_seen_at' => $now,
                    'last_ip' => $ip ?? $device->last_ip,
                    'emergency_locked' => $reading->emergency_stop,
                    'firmware' => $newFirmware,
                ])->save();
            }

            $items = $this->syncEquipment($device, $data['outputs'] ?? [], $data);
            $this->syncPumpLockout($device, $data['pump_lock_remaining_sec'] ?? null, $items['water_pump'] ?? null);

            return $reading;
        });

        // Evaluate alerts and AI cache outside the DB transaction to avoid holding row locks.
        $this->alerts->evaluate($reading);
        $this->aiStatus->evaluateAndStore($device, $reading);

        return $reading;
    }

    private function syncPumpLockout(Device $device, mixed $remainingSec, ?Equipment $pump = null): void
    {
        if ($remainingSec === null) {
            return;
        }

        $sec = max(0, (int) $remainingSec);
        $key = "pump_lock_until:device:{$device->id}";

        if ($sec > 0) {
            Cache::put($key, now()->addSeconds($sec)->toIso8601String(), now()->addSeconds($sec + 30));

            $pump = $pump ?? Equipment::where('key', 'water_pump')->first();
            if ($pump) {
                EquipmentCommand::where('device_id', $device->id)
                    ->where('equipment_id', $pump->id)
                    ->whereIn('status', ['pending', 'delivered'])
                    ->update(['status' => 'completed', 'applied_at' => now()]);

                $this->equipment->recordState($pump, false, 'auto');
            }
        } else {
            Cache::forget($key);
        }
    }

    /** @return \Illuminate\Support\Collection<string, Equipment> */
    private function syncEquipment(Device $device, array $outputs, array $context = [])
    {
        $flatOutputs = [];
        foreach ($outputs as $k => $v) {
            if (is_array($v)) {
                foreach ($v as $nk => $nv) {
                    $flatOutputs[strtolower((string) $nk)] = $nv;
                }
            } else {
                $flatOutputs[strtolower((string) $k)] = $v;
            }
        }

        $reportedSource = isset($context['source']) && is_string($context['source'])
            ? strtolower(trim($context['source']))
            : null;
        $reportedMode = isset($context['mode']) && is_string($context['mode'])
            ? strtolower(trim($context['mode']))
            : null;
        $manualOverride = $this->toBool($context['manual_override'] ?? null) === true;
        $telemetryIsManual = $reportedSource === 'manual'
            || $manualOverride
            || ($reportedMode === 'manual' && $reportedSource !== 'auto');
        $commandWindow = now()->subSeconds(max(60, (int) config('greenhouse.command_ttl_seconds', 120)));
        $staleDeliveredCutoff = now()->subSeconds(5);

        $items = Equipment::all()->keyBy('key');

        // Load all active or recently completed commands for this device in one query instead of N+1 per-item queries.
        $commandsByEquipment = EquipmentCommand::where('device_id', $device->id)
            ->where(function ($q) use ($commandWindow) {
                $q->whereIn('status', ['pending', 'delivered'])
                    ->orWhere(function ($q2) use ($commandWindow) {
                        $q2->where('status', 'completed')
                            ->where(function ($q3) use ($commandWindow) {
                                $q3->where('applied_at', '>=', $commandWindow)
                                    ->orWhere(function ($q4) use ($commandWindow) {
                                        $q4->whereNull('applied_at')->where('updated_at', '>=', $commandWindow);
                                    });
                            });
                    });
            })
            ->orderByDesc('id')
            ->get()
            ->groupBy('equipment_id');

        $commandIdsToComplete = [];

        foreach (self::OUTPUT_FIELDS as $key => $fields) {
            if (! isset($items[$key])) {
                continue;
            }

            $matchedField = null;
            foreach ($fields as $field) {
                if (array_key_exists($field, $flatOutputs) && $flatOutputs[$field] !== null) {
                    $matchedField = $field;
                    break;
                }
            }

            if ($matchedField === null) {
                continue;
            }

            $rawValue = $flatOutputs[$matchedField];
            $isOn = in_array($matchedField, self::ANGLE_FIELDS, true)
                ? ((int) $rawValue) > 0
                : $this->toBool($rawValue);

            if ($isOn === null) {
                continue;
            }

            $item = $items[$key];
            $expectedAction = $isOn ? 'ON' : 'OFF';
            $oppositeAction = $isOn ? 'OFF' : 'ON';
            $eqCommands = $commandsByEquipment->get($item->id, collect());

            $confirmedCommand = $eqCommands->first(fn (EquipmentCommand $c) => in_array($c->status, ['pending', 'delivered'], true) && $c->action === $expectedAction);

            $source = 'auto';
            $userId = null;

            if ($confirmedCommand) {
                foreach ($eqCommands as $c) {
                    if (in_array($c->status, ['pending', 'delivered'], true) && $c->action === $expectedAction) {
                        $commandIdsToComplete[] = $c->id;
                    }
                }

                $source = 'manual';
                $userId = $confirmedCommand->requested_by;
            } else {
                // Do not let stale telemetry overwrite an in-flight manual command with Auto rule.
                $inFlightOpposite = $eqCommands->contains(fn (EquipmentCommand $c) => in_array($c->status, ['pending', 'delivered'], true)
                    && $c->action === $oppositeAction
                    && $c->created_at
                    && $c->created_at->gte($commandWindow));

                if ($inFlightOpposite) {
                    continue;
                }

                // If ESP32 already collected/delivered a command and telemetry confirms live state, clear stale delivered status.
                foreach ($eqCommands as $c) {
                    if ($c->status === 'delivered' && $c->delivered_at && $c->delivered_at->lte($staleDeliveredCutoff)) {
                        $commandIdsToComplete[] = $c->id;
                    }
                }

                $recentCompletedCommand = $eqCommands->first(fn (EquipmentCommand $c) => $c->status === 'completed' && $c->action === $expectedAction);

                if ($recentCompletedCommand) {
                    $source = 'manual';
                    $userId = $recentCompletedCommand->requested_by;
                } elseif ($telemetryIsManual) {
                    $source = 'manual';
                } elseif (in_array($reportedSource, ['emergency', 'fallback'], true)) {
                    $source = $reportedSource;
                }
            }

            $this->equipment->recordState($item, $isOn, $source, $userId);
        }

        if ($commandIdsToComplete !== []) {
            EquipmentCommand::whereIn('id', array_unique($commandIdsToComplete))
                ->update(['status' => 'completed', 'applied_at' => now()]);
        }

        return $items;
    }

    private function toBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        if (is_string($value)) {
            return filter_var(trim($value), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        return null;
    }
}
