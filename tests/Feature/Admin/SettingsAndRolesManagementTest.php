<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsAndRolesManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class]);

        $this->superAdmin = User::factory()->admin()->create();
        $this->superAdmin->assignRole('Super Admin');
    }

    public function test_admin_can_update_shipping_and_boolean_settings(): void
    {
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.settings.update'), [
                'settings' => [
                    'shipping' => ['inside_dhaka_fee' => '90', 'free_shipping_threshold' => '3000'],
                    'store' => ['guest_checkout_enabled' => '0'],
                    'general' => ['site_name' => 'My Clothing Store'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('90', Setting::query()->where('key', 'inside_dhaka_fee')->value('value'));
        $this->assertSame('0', Setting::query()->where('key', 'guest_checkout_enabled')->value('value'));
        $this->assertSame('My Clothing Store', Setting::query()->where('key', 'site_name')->value('value'));
    }

    public function test_settings_reject_invalid_values_and_unknown_keys_are_ignored(): void
    {
        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.settings.update'), [
                'settings' => ['shipping' => ['inside_dhaka_fee' => '-5']],
            ])
            ->assertSessionHasErrors('settings.shipping.inside_dhaka_fee');

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.settings.update'), [
                'settings' => ['shipping' => ['made_up_key' => 'x']],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('settings', ['key' => 'made_up_key']);
    }

    public function test_user_without_permission_cannot_update_settings(): void
    {
        $manager = User::factory()->admin()->create();
        $manager->assignRole('Finance & Reports Viewer');

        $this->actingAs($manager, 'admin')
            ->put(route('admin.settings.update'), ['settings' => ['general' => ['site_name' => 'Hacked']]])
            ->assertForbidden();
    }

    public function test_admin_can_sync_role_permissions_but_not_super_admin(): void
    {
        $role = Role::findByName('Content & SEO Editor', 'admin');

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.roles.update', $role), ['permissions' => ['products.view', 'orders.view']])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['products.view', 'orders.view'], $role->fresh()->permissions->pluck('name')->all());

        $superRole = Role::findByName('Super Admin', 'admin');
        $before = $superRole->permissions()->count();

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.roles.update', $superRole), ['permissions' => []])
            ->assertSessionHasErrors('role');

        $this->assertSame($before, $superRole->fresh()->permissions()->count());
    }

    public function test_role_update_rejects_unknown_permissions(): void
    {
        $role = Role::findByName('Content & SEO Editor', 'admin');

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.roles.update', $role), ['permissions' => ['does.not.exist']])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_settings_and_roles_pages_render(): void
    {
        $this->actingAs($this->superAdmin, 'admin')->get(route('admin.settings.index'))->assertOk()->assertSee('Save Settings');
        $this->actingAs($this->superAdmin, 'admin')->get(route('admin.roles.index'))->assertOk()->assertSee('Content & SEO Editor');
    }
}
