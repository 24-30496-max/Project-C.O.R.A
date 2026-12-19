<?php

use App\Http\Controllers\AiIntelligenceController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\DeviceV1Controller;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Device API (ESP32-S3). Served under /api. Legacy routes: X-Device-Key. v1 routes: X-API-Key.
|--------------------------------------------------------------------------
*/
Route::prefix('device')->middleware(['device.key', 'throttle:device'])->group(function () {
    Route::get('/ping', [DeviceController::class, 'ping']);
    Route::post('/readings', [DeviceController::class, 'readings']);
    Route::post('/commands/{command}/ack', [DeviceController::class, 'ack'])->whereNumber('command');
});

Route::post('/devices/telemetry', [TelemetryController::class, 'store'])->middleware(['device.key', 'throttle:device']);
Route::post('/tft/ai-refresh', [AiIntelligenceController::class, 'tftRefresh'])->middleware(['device.key', 'throttle:device']);
Route::get('/esp32/tft-summary', [AiIntelligenceController::class, 'tftSummary'])->middleware(['auth.device', 'throttle:device']);

// Device API v1 (spec section 6). The /api/device/* routes above stay as the legacy contract.
Route::prefix('v1/device')->middleware(['auth.device', 'throttle:device'])->group(function () {
    Route::post('/telemetry', [DeviceV1Controller::class, 'telemetry']);
    Route::get('/poll', [DeviceV1Controller::class, 'poll']);
    Route::post('/ack', [DeviceV1Controller::class, 'ack']);
});
