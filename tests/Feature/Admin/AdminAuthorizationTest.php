<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
        ]);
    }

    public function test_guest_is_redirected_to_admin_login_for_protected_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.roles.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.settings.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.activity-logs.index'))->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_customer_cannot_access_admin_panel(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer, 'web')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_super_admin_can_access_all_foundation_admin_routes(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Super Admin');

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('currency_code');

        $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.activity-logs.index'))
            ->assertOk();
    }

    public function test_restricted_role_is_forbidden_from_unauthorized_modules(): void
    {
        $orderExecutive = User::factory()->admin()->create();
        $orderExecutive->assignRole('Order & Fulfillment Executive');

        $this->actingAs($orderExecutive, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($orderExecutive, 'admin')
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $this->actingAs($orderExecutive, 'admin')
            ->get(route('admin.settings.index'))
            ->assertForbidden();

        $this->actingAs($orderExecutive, 'admin')
            ->get(route('admin.activity-logs.index'))
            ->assertForbidden();
    }

    public function test_banned_admin_is_logged_out_by_middleware(): void
    {
        $admin = User::factory()->admin()->banned()->create();
        $admin->assignRole('Super Admin');

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }
}
