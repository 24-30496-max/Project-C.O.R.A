<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Equipment;
use App\Models\SensorReading;
use Illuminate\Support\Facades\DB;

/** Sensor Module intake: stores a reading, syncs equipment state, then evaluates alerts. */
class ReadingIngestor
{
    /** equipment key => field name in the device payload "outputs" */
    private const OUTPUT_FIELDS = [
        'water_pump' => 'pump',
        'ventilation_fans' => 'fans',
        'humidifier' => 'humidifier',
        'grow_lights' => 'grow_lights',
        'mesh_cover' => 'vent_open',
    ];

    public function __construct(private AlertService $alerts, private EquipmentService $equipment)
    {
    }

    public function ingest(Device $device, array $data, ?string $ip = null): SensorReading
    {
        return DB::transaction(function () use ($device, $data, $ip) {
            $reading = SensorReading::create([
                'device_id' => $device->id,
                'temperature_c' => $data['temperature_c'] ?? null,
                'humidity_pct' => $data['humidity_pct'] ?? null,
                'soil_raw' => $data['soil_raw'] ?? null,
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
            $this->alerts->evaluate($reading);

            return $reading;
        });
    }

    private function syncEquipment(Device $device, array $outputs): void
    {
        $source = 'auto';
        $items = Equipment::all()->keyBy('key');

        foreach (self::OUTPUT_FIELDS as $key => $field) {
            if (! isset($outputs[$field], $items[$key])) {
                continue;
            }
            $this->equipment->recordState($items[$key], (bool) $outputs[$field], $source);
        }
    }
}
