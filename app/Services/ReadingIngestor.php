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
        'ventilation_fans' => ['fans', 'fan', 'intake_fan', 'exhaust_fan', 'ventilation_fans', 'exhaust', 'r3', 'relay3'],
        'humidifier' => ['humidifier', 'misting', 'mist', 'r2', 'relay2'],
        'grow_lights' => ['grow_lights', 'lights', 'light', 'grow_light', 'r4', 'relay4'],
        'mesh_cover' => ['vent_open', 'mesh_cover', 'mesh', 'shade', 'cover', 'vent', 'shade_deg', 'shade_angle', 'servo'],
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
        return DB::transaction(function () use ($device, $data, $ip) {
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

            $device->forceFill([
                'last_seen_at' => now(),
                'last_ip' => $ip,
                'emergency_locked' => $reading->emergency_stop,
                'firmware' => $data['firmware'] ?? $device->firmware,
            ])->save();

            $this->syncEquipment($device, $data['outputs'] ?? []);
            $this->syncPumpLockout($device, $data['pump_lock_remaining_sec'] ?? null);
            $this->alerts->evaluate($reading);
            $this->aiStatus->evaluateAndStore($device, $reading);

            return $reading;
        });
    }

    private function syncPumpLockout(Device $device, mixed $remainingSec): void
    {
        if ($remainingSec === null) {
            return;
        }

        $sec = max(0, (int) $remainingSec);
        $key = "pump_lock_until:device:{$device->id}";

        if ($sec > 0) {
            Cache::put($key, now()->addSeconds($sec)->toIso8601String(), now()->addSeconds($sec + 30));

            $pump = Equipment::where('key', 'water_pump')->first();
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

    private function syncEquipment(Device $device, array $outputs): void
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

        $items = Equipment::all()->keyBy('key');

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

            $confirmedCommand = EquipmentCommand::where('device_id', $device->id)
                ->where('equipment_id', $item->id)
                ->whereIn('status', ['pending', 'delivered'])
                ->where('action', $expectedAction)
                ->latest('id')
                ->first();

            if ($confirmedCommand) {
                EquipmentCommand::where('device_id', $device->id)
                    ->where('equipment_id', $item->id)
                    ->whereIn('status', ['pending', 'delivered'])
                    ->where('action', $expectedAction)
                    ->update(['status' => 'completed', 'applied_at' => now()]);
            } else {
                // If ESP32 already collected/delivered a command and telemetry confirms live state, clear stale delivered status.
                EquipmentCommand::where('device_id', $device->id)
                    ->where('equipment_id', $item->id)
                    ->where('status', 'delivered')
                    ->where('delivered_at', '<=', now()->subSeconds(5))
                    ->update(['status' => 'completed', 'applied_at' => now()]);
            }

            $source = $confirmedCommand ? 'manual' : 'auto';
            $userId = $confirmedCommand?->requested_by;

            $this->equipment->recordState($item, $isOn, $source, $userId);
        }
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
