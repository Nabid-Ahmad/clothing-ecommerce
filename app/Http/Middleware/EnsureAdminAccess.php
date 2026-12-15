<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');

        if (! $guard->check()) {
            return redirect()->guest(route('admin.login'));
        }

        $user = $guard->user();

        if (! $user->isAdmin() || ! $user->isActive()) {
            Log::channel('security')->warning('Blocked unauthorized or inactive admin panel access attempt.', [
                'user_id' => $user->getKey(),
                'user_type' => $user->user_type->value,
                'status' => $user->status->value,
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            $guard->logout();

            if ($request->expectsJson()) {
                abort(403, 'Unauthorized admin access.');
            }

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Your administrator account is not active or lacks access.']);
        }

        return $next($request);
    }
}
