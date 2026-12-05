<?php

namespace App\Http\Controllers\Api;

use App\Events\TelemetryUpdated;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\TelemetryReading;
use App\Services\ReadingIngestor;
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
            'soil_moisture' => ['nullable', 'numeric'],
            'air_volts' => ['nullable', 'numeric'],
            'lux' => ['nullable', 'numeric', 'min:0'],
            'water_level_cm' => ['nullable', 'numeric', 'min:0'],
            'soil_raw' => ['nullable', 'integer', 'between:0,4095'],
            'actuators' => ['required', 'array'],
            'actuators.*' => ['nullable', 'boolean'],
        ]);

        $device = $request->attributes->get('device') ?? Device::current();
        abort_unless($device, 422, 'No greenhouse device is registered.');

        $reading = TelemetryReading::create($data);

        $sensorData = [
            'temperature_c' => $data['temperature'] ?? null,
            'humidity_pct' => $data['humidity'] ?? null,
            'soil_raw' => $data['soil_raw'] ?? null,
            'light_lux' => $data['lux'] ?? null,
            'water_distance_cm' => $data['water_level_cm'] ?? null,
            'gas_raw' => array_key_exists('gas_raw', $data)
                ? $data['gas_raw']
                : (array_key_exists('air_volts', $data) ? (int) round(($data['air_volts'] / 3.3) * 4095) : null),
            'dht_ok' => true,
            'emergency_stop' => (bool) $data['estop'],
            'firmware' => null,
            'outputs' => $data['actuators'],
        ];
        $ingestor->ingest($device, $sensorData, $request->ip());

        TelemetryUpdated::dispatch($data['device_id'], $data);

        return response()->json(['ok' => true, 'id' => $reading->id], 201);
    }
}
