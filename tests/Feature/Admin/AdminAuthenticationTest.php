<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_login_screen_can_be_rendered_with_security_headers(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_active_admin_can_authenticate_and_access_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'boss@example.com',
            'password' => 'secret-pass',
        ]);
        $admin->assignRole('Super Admin');

        $response = $this->post(route('admin.login.store'), [
            'email' => 'boss@example.com',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()->last_login_at);

        $this->assertDatabaseHas('activity_logs', [
            'causer_id' => $admin->id,
            'log_name' => 'auth',
            'event' => 'admin_login',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_customer_cannot_log_in_through_admin_portal(): void
    {
        User::factory()->customer()->create([
            'email' => 'buyer@example.com',
            'password' => 'secret-pass',
        ]);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'buyer@example.com',
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_authenticate(): void
    {
        $admin = User::factory()->admin()->inactive()->create([
            'email' => 'inactive@example.com',
            'password' => 'secret-pass',
        ]);
        $admin->assignRole('Super Admin');

        $response = $this->post(route('admin.login.store'), [
            'email' => 'inactive@example.com',
            'password' => 'secret-pass',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_admin_can_logout_and_activity_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Super Admin');

        $response = $this->actingAs($admin, 'admin')->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');

        $this->assertDatabaseHas('activity_logs', [
            'causer_id' => $admin->id,
            'event' => 'admin_logout',
        ]);
    }

    public function test_admin_login_validation_rejects_invalid_input(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => 'not-an-email',
            'password' => '',
        ]);

        $response->assertSessionHasErrors(['email', 'password']);
    }
}
