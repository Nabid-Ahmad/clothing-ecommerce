<?php

use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsureCustomerAccess;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            $adminPrefix = trim((string) config('ecommerce.admin_prefix', 'admin'), '/');

            Route::middleware('web')
                ->prefix($adminPrefix)
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware('api')
                ->prefix('webhooks')
                ->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->appendToGroup('web', SecurityHeadersMiddleware::class);

        $middleware->alias([
            'admin.access' => EnsureAdminAccess::class,
            'customer.access' => EnsureCustomerAccess::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            $adminPrefix = trim((string) config('ecommerce.admin_prefix', 'admin'), '/');

            if ($request->is($adminPrefix) || $request->is($adminPrefix.'/*')) {
                return route('admin.login');
            }

            return route('login');
        });

        $middleware->redirectUsersTo(function (Request $request): string {
            $adminPrefix = trim((string) config('ecommerce.admin_prefix', 'admin'), '/');

            if ($request->is($adminPrefix) || $request->is($adminPrefix.'/*')) {
                return route('admin.dashboard');
            }

            return route('customer.account');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
