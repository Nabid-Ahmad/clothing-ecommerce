<?php

namespace Tests\Feature\Auth;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_with_normalized_bangladesh_phone_and_profile(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Rahim Uddin',
            'email' => 'rahim@example.com',
            'phone' => '+8801712345678',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertRedirect(route('customer.account'));
        $this->assertAuthenticated('web');

        $user = User::query()->where('email', 'rahim@example.com')->firstOrFail();

        $this->assertSame(UserType::Customer, $user->user_type);
        $this->assertSame('01712345678', $user->phone);
        $this->assertNotNull($user->customerProfile);
    }

    public function test_customer_registration_rejects_invalid_bangladesh_phone(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'badphone@example.com',
            'phone' => '12345',
            'password' => 'SecurePass123',
            'password_confirmation' => 'SecurePass123',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest('web');
    }

    public function test_customer_can_login_access_account_and_logout(): void
    {
        $customer = User::factory()->customer()->create([
            'email' => 'customer@example.com',
            'password' => 'customer-pass',
        ]);

        $this->post(route('login.store'), [
            'email' => 'customer@example.com',
            'password' => 'customer-pass',
        ])->assertRedirect(route('customer.account'));

        $this->assertAuthenticatedAs($customer, 'web');

        $this->actingAs($customer, 'web')
            ->get(route('customer.account'))
            ->assertOk()
            ->assertSee($customer->name);

        $this->actingAs($customer, 'web')
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest('web');
    }

    public function test_admin_cannot_authenticate_on_customer_guard(): void
    {
        User::factory()->admin()->create([
            'email' => 'staff@example.com',
            'password' => 'staff-pass',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'staff@example.com',
            'password' => 'staff-pass',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_guest_is_redirected_to_customer_login_for_account_route(): void
    {
        $this->get(route('customer.account'))->assertRedirect(route('login'));
    }
}
