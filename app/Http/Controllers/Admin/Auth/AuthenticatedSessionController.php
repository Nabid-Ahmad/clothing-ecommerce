<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminLoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => strtolower((string) $request->string('email')),
            'password' => (string) $request->string('password'),
            'user_type' => UserType::Admin->value,
            'status' => UserStatus::Active->value,
        ];

        $remember = $request->boolean('remember');

        if (! Auth::guard('admin')->attempt($credentials, $remember)) {
            Log::channel('security')->warning('Failed admin login attempt.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
            ]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Invalid administrator credentials or inactive account.']);
        }

        $request->session()->regenerate();

        /** @var User $admin */
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now()])->save();

        $this->activityLogger->log(
            logName: 'auth',
            event: 'admin_login',
            description: "Administrator {$admin->name} signed in.",
            causer: $admin,
            subject: $admin,
            request: $request,
        );

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User|null $admin */
        $admin = Auth::guard('admin')->user();

        if ($admin !== null) {
            $this->activityLogger->log(
                logName: 'auth',
                event: 'admin_logout',
                description: "Administrator {$admin->name} signed out.",
                causer: $admin,
                subject: $admin,
                request: $request,
            );
        }

        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
