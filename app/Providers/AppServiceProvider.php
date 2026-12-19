<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination.leaf');
        Paginator::defaultSimpleView('pagination.leaf');

        // Role-based access control.
        // use-dashboard: approved Farm Staff or Owner/Admin.  administer: approved Owner/Admin only.  super-admin: super_admin only.
        Gate::define('use-dashboard', fn (User $user) => $user->canUseDashboard());
        Gate::define('administer', fn (User $user) => $user->canUseDashboard() && $user->isOwner());
        Gate::define('super-admin', fn (User $user) => $user->canUseDashboard() && $user->isSuperAdmin());

        // Rate limits (protection against abuse and brute force).
        RateLimiter::for('device', function (Request $request) {
            $key = (string) ($request->header('X-API-Key') ?: $request->header('X-Device-Key'));

            return Limit::perMinute(240)->by($key !== '' ? hash('sha256', $key) : (string) $request->ip());
        });
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by((string) $request->ip()));
        RateLimiter::for('interact', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: (string) $request->ip()));
        RateLimiter::for('track', fn (Request $request) => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
