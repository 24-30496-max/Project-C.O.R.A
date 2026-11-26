<?php

namespace App\Http\Middleware;

use App\Models\Article;
use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Data analytics: records one row per HTML page view (after the response is sent, so pages are not slowed down).
 * A random token is placed in the page so the browser can report time-on-page with a small beacon.
 * IP addresses are never stored in clear text.
 */
class TrackPageView
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('view_token', (string) Str::uuid());

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->shouldTrack($request, $response)) {
            return;
        }

        try {
            $article = $request->route('article');

            PageView::create([
                'view_token' => $request->attributes->get('view_token'),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'route_name' => $request->route()?->getName(),
                'article_id' => $article instanceof Article ? $article->id : null,
                'user_id' => $request->user()?->id,
                'session_hash' => $request->hasSession() ? substr(hash('sha256', $request->session()->getId()), 0, 40) : null,
                'ip_hash' => substr(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')), 0, 40),
                'referrer' => Str::limit((string) $request->headers->get('referer'), 250, ''),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'device_type' => $this->deviceType((string) $request->userAgent()),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Analytics must never break a page.
        }
    }

    private function shouldTrack(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        if ($response->getStatusCode() !== 200 || ! $request->route()) {
            return false;
        }

        $name = (string) $request->route()->getName();

        return ! str_starts_with($name, 'dashboard.api.') && ! str_starts_with($name, 'track.') && ! str_contains($name, 'export');
    }

    private function deviceType(string $ua): string
    {
        if (preg_match('/ipad|tablet/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/mobile|android|iphone/i', $ua) ? 'mobile' : 'desktop';
    }
}
