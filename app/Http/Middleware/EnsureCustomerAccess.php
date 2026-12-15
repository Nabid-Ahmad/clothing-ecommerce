<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');

        if (! $guard->check()) {
            return redirect()->guest(route('login'));
        }

        $user = $guard->user();

        if (! $user->isCustomer() || ! $user->isActive()) {
            $guard->logout();

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Your customer account is not active.']);
        }

        return $next($request);
    }
}
