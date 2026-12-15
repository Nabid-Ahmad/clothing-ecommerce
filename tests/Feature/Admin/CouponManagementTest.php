<?php

namespace Tests\Feature\Admin;

use App\Models\Coupon;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponManagementTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'eid-2026',
            'name' => 'Eid Offer',
            'discount_type' => 'percentage',
            'discount_value' => 15,
            'max_discount_amount' => 500,
            'min_order_amount' => 1000,
            'usage_limit' => 100,
            'usage_limit_per_user' => 1,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_admin_can_create_a_coupon_and_code_is_normalised(): void
    {
        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload())
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHasNoErrors();

        $coupon = Coupon::query()->where('code', 'EID-2026')->firstOrFail();
        $this->assertEquals(15, $coupon->discount_value);
        $this->assertTrue($coupon->is_active);
    }

    public function test_validation_rejects_bad_coupons(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload(['code' => 'taken']))
            ->assertSessionHasErrors('code');

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload(['discount_value' => 150]))
            ->assertSessionHasErrors('discount_value');

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload(['discount_type' => 'fixed', 'discount_value' => 100, 'max_discount_amount' => 50]))
            ->assertSessionHasErrors('max_discount_amount');

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload(['starts_at' => '2026-12-20 10:00', 'expires_at' => '2026-12-10 10:00']))
            ->assertSessionHasErrors('expires_at');

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.coupons.store'), $this->payload(['code' => 'bad code!', 'discount_value' => 0]))
            ->assertSessionHasErrors(['code', 'discount_value']);

        $this->assertDatabaseCount('coupons', 1);
    }

    public function test_admin_can_update_and_delete_a_coupon(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAVE10']);

        $this->actingAs($this->superAdmin, 'admin')
            ->put(route('admin.coupons.update', $coupon), $this->payload(['code' => 'SAVE10', 'discount_value' => 20]))
            ->assertRedirect(route('admin.coupons.index'))
            ->assertSessionHasNoErrors();

        $this->assertEquals(20, $coupon->fresh()->discount_value);

        $this->actingAs($this->superAdmin, 'admin')
            ->delete(route('admin.coupons.destroy', $coupon))
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertSoftDeleted($coupon);
    }

    public function test_pages_render_and_filters_work(): void
    {
        Coupon::factory()->create(['code' => 'LIVE-ONE']);
        Coupon::factory()->expired()->create(['code' => 'DEAD-ONE']);

        $this->actingAs($this->superAdmin, 'admin')->get(route('admin.coupons.create'))->assertOk()->assertSee('Create Coupon');
        $this->actingAs($this->superAdmin, 'admin')->get(route('admin.coupons.edit', Coupon::query()->firstOrFail()))->assertOk()->assertSee('Save Coupon');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.coupons.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee('DEAD-ONE')
            ->assertDontSee('LIVE-ONE');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.coupons.index', ['search' => 'live']))
            ->assertOk()
            ->assertSee('LIVE-ONE')
            ->assertDontSee('DEAD-ONE');
    }

    public function test_roles_without_coupon_permission_are_blocked(): void
    {
        $executive = User::factory()->admin()->create();
        $executive->assignRole('Order & Fulfillment Executive');

        $this->actingAs($executive, 'admin')->get(route('admin.coupons.index'))->assertForbidden();
        $this->actingAs($executive, 'admin')->post(route('admin.coupons.store'), $this->payload())->assertForbidden();

        auth('admin')->logout();
        $this->get(route('admin.coupons.index'))->assertRedirect(route('admin.login'));
    }
}
