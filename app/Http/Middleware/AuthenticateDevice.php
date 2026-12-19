<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Device API authentication.
 * The ESP32-S3 sends its secret in the X-API-Key header (the legacy X-Device-Key header still works). Only a SHA-256 hash of the key is stored.
 */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-API-Key') ?: $request->header('X-Device-Key');

        if (! is_string($key) || strlen($key) < 32) {
            return response()->json(['ok' => false, 'error' => 'missing_or_invalid_device_key'], 401);
        }

        $device = Device::where('api_key_hash', hash('sha256', $key))->first();

        if (! $device) {
            return response()->json(['ok' => false, 'error' => 'unknown_device_key'], 401);
        }

        // Heartbeat: every valid request counts as contact; throttle DB writes to at most once every 5s unless IP changed.
        $now = now();
        if ($device->last_ip !== $request->ip() || $device->last_seen_at === null || $device->last_seen_at->lt($now->copy()->subSeconds(5))) {
            $device->forceFill(['last_seen_at' => $now, 'last_ip' => $request->ip()])->save();
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
