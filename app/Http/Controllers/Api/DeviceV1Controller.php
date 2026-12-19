<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetRange;
use App\Services\CoraAiStatusService;
use App\Services\DeviceGateway;
use App\Services\ReadingIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Device API v1 (ESP32-S3), Project C.O.R.A. spec section 6. Header: X-API-Key (see AuthenticateDevice).
 *   POST /api/v1/device/telemetry   sensor values every 20 s
 *   GET  /api/v1/device/poll        target ranges, emergency lock and pending commands every 15 s
 *   POST /api/v1/device/ack         actuator state / command acknowledgement
 */
class DeviceV1Controller extends Controller
{
    public function telemetry(Request $request, ReadingIngestor $ingestor): JsonResponse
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
            'firmware' => ['nullable', 'string', 'max:40'],
            'pump_lock_remaining_sec' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $reading = $ingestor->ingest($request->attributes->get('device'), $data, $request->ip());

        return response()->json(['status' => 'ok', 'reading_id' => $reading->id]);
    }

    public function poll(Request $request, DeviceGateway $gateway, CoraAiStatusService $aiStatus): JsonResponse
    {
        $device = $request->attributes->get('device');

        $rangeRows = TargetRange::orderBy('id')->get();

        $ranges = $rangeRows->mapWithKeys(fn (TargetRange $r) => [
            $r->pollKey() => [
                'min_value' => $r->min_value,
                'max_value' => $r->max_value,
                'time_on_seconds' => (int) $r->time_on_seconds,
            ],
        ]);

        $aiPayload = $aiStatus->forDevice($device);

        return response()->json([
            'emergency_locked' => (bool) $device->emergency_locked,
            'target_ranges' => $ranges,
            'thresholds' => (object) TargetRange::toThresholds($rangeRows),
            'commands' => $gateway->pullV1($device),
            'ai' => $aiPayload,
            'ai_summary' => $aiPayload,
        ]);
    }

    public function ack(Request $request, DeviceGateway $gateway): JsonResponse
    {
        $data = $request->validate([
            'command_id' => ['nullable', 'integer'],
            'equipment_key' => ['required', 'string', 'max:24'],
            'is_on' => ['required', 'boolean'],
            'source' => ['required', 'in:auto,manual,fallback,emergency'],
        ]);

        $gateway->acknowledgeV1(
            $request->attributes->get('device'),
            isset($data['command_id']) ? (int) $data['command_id'] : null,
            $data['equipment_key'],
            (bool) $data['is_on'],
            $data['source'],
        );

        return response()->json(['status' => 'acknowledged']);
    }
}
