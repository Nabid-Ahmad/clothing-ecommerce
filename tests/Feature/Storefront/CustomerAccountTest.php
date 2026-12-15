<?php

namespace Tests\Feature\Storefront;

use App\Models\CustomerAddress;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_customer_can_manage_profile_addresses_wishlist_and_view_orders(): void
    {
        $customer = User::factory()->customer()->create();
        $otherCustomer = User::factory()->customer()->create();
        $product = Product::factory()->published()->create(['name' => 'Linen Kurta', 'stock_quantity' => 5]);

        // Dashboard, Profile, Orders, Wishlist render cleanly
        $this->actingAs($customer, 'web')->get(route('customer.account'))->assertOk();
        $this->actingAs($customer, 'web')->get(route('customer.profile'))->assertOk();
        $this->actingAs($customer, 'web')->get(route('customer.orders'))->assertOk();

        // Update profile
        $this->actingAs($customer, 'web')
            ->put(route('customer.profile.update'), [
                'name' => 'Updated Customer',
                'email' => $customer->email,
                'phone' => '01812345678',
                'marketing_opt_in' => 1,
            ])
            ->assertRedirect();

        $this->assertSame('Updated Customer', $customer->fresh()->name);

        // Add address
        $this->actingAs($customer, 'web')
            ->post(route('customer.addresses.store'), [
                'label' => 'Home',
                'recipient_name' => 'Updated Customer',
                'phone' => '01812345678',
                'division' => 'Dhaka',
                'district' => 'Dhaka',
                'upazila_thana' => 'Uttara',
                'address_line' => 'Sector 7, Road 10',
                'is_default_shipping' => 1,
            ])
            ->assertRedirect();

        $address = CustomerAddress::query()->where('user_id', $customer->id)->firstOrFail();

        // Another customer cannot delete this address
        $this->actingAs($otherCustomer, 'web')
            ->delete(route('customer.addresses.destroy', $address))
            ->assertForbidden();

        // Toggle wishlist
        $this->actingAs($customer, 'web')
            ->post(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertRedirect();

        $this->actingAs($customer, 'web')
            ->get(route('customer.wishlist'))
            ->assertOk()
            ->assertSee('Linen Kurta');
    }
}
