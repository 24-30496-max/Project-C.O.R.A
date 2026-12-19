<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipmentCommand;
use App\Services\DeviceGateway;
use App\Services\ReadingIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Device API (used by the ESP32-S3). Authenticated by the X-Device-Key header (see AuthenticateDevice).
 *   POST /api/device/readings            send sensor values + output states, receive pending commands
 *   POST /api/device/commands/{id}/ack   confirm that a command was applied (or rejected)
 *   GET  /api/device/ping                connectivity check
 */
class DeviceController extends Controller
{
    public function readings(Request $request, ReadingIngestor $ingestor, DeviceGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'temperature_c' => ['nullable', 'numeric', 'between:-40,125'],
            'humidity_pct' => ['nullable', 'numeric', 'between:0,100'],
            'soil_raw' => ['nullable', 'integer', 'between:0,4095'],
            'soil_moisture' => ['nullable', 'numeric', 'between:0,100'],
            'light_lux' => ['nullable', 'numeric', 'between:0,200000'],
            'water_distance_cm' => ['nullable', 'numeric', 'between:0,500'],
            'gas_raw' => ['nullable', 'integer', 'between:0,4095'],
            'dht_ok' => ['nullable', 'boolean'],
            'emergency_stop' => ['nullable', 'boolean'],
            'firmware' => ['nullable', 'string', 'max:40'],
            'mode' => ['nullable', 'string', 'max:32'],
            'source' => ['nullable', 'string', 'max:32'],
            'manual_override' => ['nullable', 'boolean'],
            'outputs' => ['nullable', 'array'],
            'outputs.pump' => ['nullable', 'boolean'],
            'outputs.fans' => ['nullable', 'boolean'],
            'outputs.humidifier' => ['nullable', 'boolean'],
            'outputs.grow_lights' => ['nullable', 'boolean'],
            'outputs.vent_open' => ['nullable', 'boolean'],
        ]);

        $device = $request->attributes->get('device');
        $reading = $ingestor->ingest($device, $data, $request->ip());

        return response()->json([
            'ok' => true,
            'reading_id' => $reading->id,
            'server_time' => now()->toIso8601String(),
            'commands' => $gateway->pull($device),
        ], 201);
    }

    public function ack(Request $request, EquipmentCommand $command, DeviceGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'applied' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:160'],
        ]);

        $device = $request->attributes->get('device');
        abort_unless($command->device_id === $device->id, 404);

        $gateway->acknowledge($device, $command, (bool) $data['applied'], $data['note'] ?? null);

        return response()->json(['ok' => true]);
    }

    public function ping(Request $request): JsonResponse
    {
        return response()->json(['ok' => true, 'server_time' => now()->toIso8601String()]);
    }
}
