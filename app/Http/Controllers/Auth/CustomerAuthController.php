<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CustomerLoginRequest;
use App\Http\Requests\Auth\CustomerRegisterRequest;
use App\Models\CustomerProfile;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(CustomerLoginRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => strtolower((string) $request->string('email')),
            'password' => (string) $request->string('password'),
            'user_type' => UserType::Customer->value,
            'status' => UserStatus::Active->value,
        ];

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        /** @var User $customer */
        $customer = Auth::guard('web')->user();
        $customer->forceFill(['last_login_at' => now()])->save();

        $this->cartService->mergeGuestCartToUser($request, $customer);

        return redirect()->intended(route('customer.account'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(CustomerRegisterRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = DB::transaction(function () use ($request): User {
            $customer = User::query()->create([
                'name' => (string) $request->string('name'),
                'email' => strtolower((string) $request->string('email')),
                'phone' => $request->input('phone'),
                'password' => (string) $request->string('password'),
                'user_type' => UserType::Customer,
                'status' => UserStatus::Active,
                'last_login_at' => now(),
            ]);

            CustomerProfile::query()->create([
                'user_id' => $customer->getKey(),
                'marketing_opt_in' => false,
            ]);

            return $customer;
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $this->cartService->mergeGuestCartToUser($request, $user);

        return redirect()->route('customer.account');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
