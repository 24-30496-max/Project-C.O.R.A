<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirects browser (web) traffic to HTTPS when GREENHOUSE_FORCE_HTTPS=true.
 * The device API (routes/api.php) is not affected: the ESP32-S3 uses plain HTTP with a device key on the farm Wi-Fi.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('greenhouse.force_https') && ! $request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
