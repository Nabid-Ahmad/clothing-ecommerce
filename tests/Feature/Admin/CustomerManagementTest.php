<?php

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\CustomerProfile;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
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

    private function makeCustomer(array $attributes = [], float $spent = 0): User
    {
        $customer = User::factory()->customer()->create($attributes);
        CustomerProfile::query()->create(['user_id' => $customer->id, 'total_spent' => $spent]);

        return $customer;
    }

    public function test_customer_list_supports_search_status_filter_and_sorting(): void
    {
        $this->makeCustomer(['name' => 'Rahim Uddin', 'email' => 'rahim@example.test', 'phone' => '01711111111'], 500);
        $this->makeCustomer(['name' => 'Karima Begum', 'email' => 'karima@example.test'], 9000);
        $this->makeCustomer(['name' => 'Blocked Person', 'status' => UserStatus::Banned]);

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.index', ['search' => 'rahim']))
            ->assertOk()
            ->assertSee('Rahim Uddin')
            ->assertDontSee('Karima Begum');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.index', ['search' => '01711111111']))
            ->assertOk()
            ->assertSee('Rahim Uddin');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.index', ['status' => 'banned']))
            ->assertOk()
            ->assertSee('Blocked Person')
            ->assertDontSee('Karima Begum');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.index', ['sort' => 'top_spenders']))
            ->assertOk()
            ->assertSeeInOrder(['Karima Begum', 'Rahim Uddin']);
    }

    public function test_customer_list_never_shows_admin_accounts(): void
    {
        $otherAdmin = User::factory()->admin()->create(['email' => 'hidden-admin@example.test']);

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertDontSee($otherAdmin->email)
            ->assertSee('No customers found');

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.show', $this->superAdmin))
            ->assertNotFound();
    }

    public function test_customer_detail_page_renders_with_orders_and_addresses(): void
    {
        $customer = $this->makeCustomer(['name' => 'Detail Customer']);
        $customer->addresses()->create([
            'label' => 'Home',
            'recipient_name' => 'Detail Customer',
            'phone' => '01712345678',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan',
            'address_line' => 'Road 5',
            'is_default_shipping' => true,
        ]);

        $this->actingAs($this->superAdmin, 'admin')
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Detail Customer')
            ->assertSee('Road 5')
            ->assertSee('has not placed any orders');
    }

    public function test_admin_can_ban_customer_which_blocks_login_and_logs_the_change(): void
    {
        $customer = $this->makeCustomer(['email' => 'ban-me@example.test']);

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.customers.status', $customer), ['status' => 'banned', 'reason' => 'Fake orders'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(UserStatus::Banned, $customer->fresh()->status);
        $this->assertTrue(ActivityLog::query()->where('log_name', 'customer')->where('event', 'status_changed')->exists());

        $this->post(route('login.store'), ['email' => 'ban-me@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_banned_customer_with_open_session_cannot_place_order(): void
    {
        $customer = $this->makeCustomer(['phone' => '01733445566']);
        $product = Product::factory()->published()->create(['regular_price' => 900, 'stock_quantity' => 5]);

        $this->actingAs($customer, 'web')->postJson(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertOk();

        $customer->forceFill(['status' => UserStatus::Banned])->save();

        $this->actingAs($customer->fresh(), 'web')->post(route('checkout.store'), [
            'customer_name' => $customer->name,
            'customer_phone' => '01733445566',
            'division' => 'Dhaka',
            'district' => 'Dhaka',
            'upazila_thana' => 'Gulshan',
            'address_line' => 'Road 1',
            'shipping_zone' => 'inside_dhaka',
            'payment_method' => 'cod',
        ])->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_status_update_validates_and_rejects_no_op(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.customers.status', $customer), ['status' => 'nonsense'])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.customers.status', $customer), ['status' => 'active'])
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_save_internal_notes(): void
    {
        $customer = $this->makeCustomer();

        $this->actingAs($this->superAdmin, 'admin')
            ->post(route('admin.customers.notes', $customer), ['notes' => 'Prefers evening delivery'])
            ->assertRedirect();

        $this->assertSame('Prefers evening delivery', $customer->customerProfile->fresh()->notes);
    }

    public function test_viewer_role_can_view_but_not_manage_and_guests_are_redirected(): void
    {
        $customer = $this->makeCustomer();
        $viewer = User::factory()->admin()->create();
        $viewer->assignRole('Order & Fulfillment Executive');

        $this->actingAs($viewer, 'admin')->get(route('admin.customers.show', $customer))->assertOk();
        $this->actingAs($viewer, 'admin')
            ->post(route('admin.customers.status', $customer), ['status' => 'banned'])
            ->assertForbidden();
        $this->actingAs($viewer, 'admin')
            ->post(route('admin.customers.notes', $customer), ['notes' => 'x'])
            ->assertForbidden();

        auth('admin')->logout();
        $this->get(route('admin.customers.index'))->assertRedirect(route('admin.login'));
    }
}
