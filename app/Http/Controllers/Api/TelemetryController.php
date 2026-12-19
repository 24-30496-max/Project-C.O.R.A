<?php

namespace App\Http\Controllers\Api;

use App\Events\TelemetryUpdated;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\TelemetryReading;
use App\Services\ReadingIngestor;
use App\Support\SensorConverter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function store(Request $request, ReadingIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:80'],
            'mode' => ['required', 'string', 'max:32'],
            'estop' => ['required', 'boolean'],
            'status' => ['required', 'string', 'max:32'],
            'temperature' => ['nullable', 'numeric', 'between:-40,125'],
            'humidity' => ['nullable', 'numeric', 'between:0,100'],
            'soil_moisture' => ['nullable', 'numeric', 'between:0,100'],
            'air_volts' => ['nullable', 'numeric'],
            'lux' => ['nullable', 'numeric', 'min:0'],
            'water_level_cm' => ['nullable', 'numeric', 'min:0'],
            'soil_raw' => ['nullable', 'integer', 'between:0,4095'],
            'pump_lock_remaining_sec' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'source' => ['nullable', 'string', 'max:32'],
            'manual_override' => ['nullable', 'boolean'],
            'actuators' => ['required_without_all:relays,outputs', 'nullable', 'array'],
            'relays' => ['nullable', 'array'],
            'outputs' => ['nullable', 'array'],
        ]);

        $device = $request->attributes->get('device') ?? Device::current();
        abort_unless($device, 422, 'No greenhouse device is registered.');

        $rawOutputs = $this->extractActuatorOutputs($data);
        $data['actuators'] = $rawOutputs;

        $reading = TelemetryReading::create($data);

        $sensorData = [
            'temperature_c' => $data['temperature'] ?? null,
            'humidity_pct' => $data['humidity'] ?? null,
            'soil_raw' => $data['soil_raw'] ?? null,
            'soil_moisture' => $data['soil_moisture'] ?? null,
            'light_lux' => $data['lux'] ?? null,
            'water_distance_cm' => $data['water_level_cm'] ?? null,
            'gas_raw' => array_key_exists('gas_raw', $data)
                ? $data['gas_raw']
                : (array_key_exists('air_volts', $data) ? (int) round(($data['air_volts'] / 3.3) * 4095) : null),
            'dht_ok' => true,
            'emergency_stop' => (bool) $data['estop'],
            'firmware' => null,
            'mode' => $data['mode'],
            'source' => $data['source'] ?? null,
            'manual_override' => $data['manual_override'] ?? null,
            'outputs' => $rawOutputs,
            'pump_lock_remaining_sec' => $data['pump_lock_remaining_sec'] ?? null,
        ];
        $ingestor->ingest($device, $sensorData, $request->ip());

        $broadcastData = $data;
        $broadcastData['soil_pct'] = SensorConverter::soilPct($sensorData['soil_raw']);
        $broadcastData['gas_pct'] = SensorConverter::gasPct($sensorData['gas_raw']);
        $broadcastData['pump_lock_remaining_sec'] = (int) ($data['pump_lock_remaining_sec'] ?? 0);

        $deviceId = $data['device_id'];
        dispatch(function () use ($deviceId, $broadcastData) {
            try {
                TelemetryUpdated::dispatch($deviceId, $broadcastData);
            } catch (\Throwable) {
                // Never fail or stall device telemetry if Reverb is temporarily unreachable.
            }
        })->afterResponse();

        return response()->json(['ok' => true, 'id' => $reading->id], 201);
    }

    /** Merge flat or nested actuator/relay/output maps from ESP32 payloads. */
    private function extractActuatorOutputs(array $data): array
    {
        $merged = [];

        foreach (['outputs', 'relays', 'actuators'] as $container) {
            if (! isset($data[$container]) || ! is_array($data[$container])) {
                continue;
            }
            foreach ($data[$container] as $k => $v) {
                if (is_array($v)) {
                    foreach ($v as $nk => $nv) {
                        $merged[(string) $nk] = $nv;
                    }
                } else {
                    $merged[(string) $k] = $v;
                }
            }
        }

        return $merged;
    }
}
