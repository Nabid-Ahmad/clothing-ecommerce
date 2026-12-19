<?php

namespace App\Providers;

use App\Models\User;
use App\View\Composers\AdminLayoutComposer;
use App\View\Composers\StorefrontLayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::before(function (User $user, string $ability): ?bool {
            return $user->isAdmin() && $user->hasRole('Super Admin', 'admin') ? true : null;
        });

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $identifier = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('track-order', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('coupon', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->user('web')?->getKey() ?: $request->ip());
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->user()?->getKey() ?: $request->ip());
        });

        View::composer(['layouts.storefront', 'storefront.*'], StorefrontLayoutComposer::class);
        View::composer('layouts.admin', AdminLayoutComposer::class);
    }
}
