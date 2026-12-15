<?php

namespace Tests\Feature\Storefront;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, SettingsSeeder::class]);
        $this->product = Product::factory()->published()->create();
        $this->customer = User::factory()->customer()->create();
    }

    private function deliveredOrderFor(User $user, OrderStatus $status = OrderStatus::Delivered): Order
    {
        $order = Order::query()->forceCreate([
            'order_number' => 'ORD-'.random_int(1000, 9999),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_phone' => '01711000000',
            'status' => $status,
            'payment_status' => 'paid',
            'payment_method' => 'cod',
            'currency' => 'BDT',
            'subtotal' => 100, 'discount_amount' => 0, 'shipping_cost' => 0, 'tax_amount' => 0,
            'grand_total' => 100, 'paid_amount' => 100, 'due_amount' => 0,
            'shipping_address_json' => ['address_line' => 'x'],
            'placed_at' => now(), 'delivered_at' => now(),
        ]);
        OrderItem::query()->forceCreate([
            'order_id' => $order->id, 'product_id' => $this->product->id, 'product_name' => $this->product->name,
            'sku' => $this->product->sku, 'quantity' => 1, 'unit_price' => 100, 'line_total' => 100,
        ]);

        return $order;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return ['rating' => 5, 'title' => 'Great fit', 'body' => 'Fabric is soft and the size is perfect.'];
    }

    public function test_only_customers_with_a_delivered_order_can_review_and_review_starts_pending(): void
    {
        $this->actingAs($this->customer, 'web')
            ->post(route('product.reviews.store', $this->product->slug), $this->payload())
            ->assertSessionHasErrors('review');
        $this->assertDatabaseCount('product_reviews', 0);

        $this->deliveredOrderFor($this->customer, OrderStatus::Shipped);
        $this->post(route('product.reviews.store', $this->product->slug), $this->payload())->assertSessionHasErrors('review');

        $this->deliveredOrderFor($this->customer);
        $this->post(route('product.reviews.store', $this->product->slug), $this->payload())->assertSessionHasNoErrors();

        $review = ProductReview::query()->firstOrFail();
        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertSame(0, $this->product->fresh()->reviews_count);
    }

    public function test_guests_cannot_review_and_one_review_per_product(): void
    {
        $this->post(route('product.reviews.store', $this->product->slug), $this->payload())->assertRedirect(route('login'));

        $this->deliveredOrderFor($this->customer);
        $this->actingAs($this->customer, 'web');
        $this->post(route('product.reviews.store', $this->product->slug), $this->payload())->assertSessionHasNoErrors();
        $this->post(route('product.reviews.store', $this->product->slug), $this->payload())->assertSessionHasErrors('review');
        $this->assertDatabaseCount('product_reviews', 1);
    }

    public function test_review_input_is_validated(): void
    {
        $this->deliveredOrderFor($this->customer);

        $this->actingAs($this->customer, 'web')
            ->post(route('product.reviews.store', $this->product->slug), ['rating' => 9, 'body' => 'short'])
            ->assertSessionHasErrors(['rating', 'body']);
    }

    public function test_admin_approval_updates_rating_and_shows_on_storefront_only_when_approved(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole('Super Admin');
        $approved = ProductReview::factory()->create(['product_id' => $this->product->id, 'rating' => 5, 'status' => ReviewStatus::Pending, 'body' => 'Loved this shirt a lot']);
        $other = ProductReview::factory()->create(['product_id' => $this->product->id, 'rating' => 3, 'status' => ReviewStatus::Pending, 'body' => 'Colour faded quickly in wash']);

        $this->get(route('product.show', $this->product->slug))->assertOk()->assertDontSee('Loved this shirt a lot');

        $this->actingAs($admin, 'admin')->post(route('admin.reviews.moderate', $approved), ['status' => 'approved'])->assertRedirect();
        $this->actingAs($admin, 'admin')->post(route('admin.reviews.moderate', $other), ['status' => 'approved'])->assertRedirect();

        $product = $this->product->fresh();
        $this->assertSame(2, $product->reviews_count);
        $this->assertEquals(4.0, (float) $product->avg_rating);

        $this->get(route('product.show', $this->product->slug))->assertOk()->assertSee('Loved this shirt a lot');

        $this->actingAs($admin, 'admin')->post(route('admin.reviews.moderate', $other), ['status' => 'rejected']);
        $this->assertSame(1, $this->product->fresh()->reviews_count);
        $this->assertEquals(5.0, (float) $this->product->fresh()->avg_rating);

        $this->actingAs($admin, 'admin')->delete(route('admin.reviews.destroy', $approved))->assertRedirect();
        $this->assertSame(0, $this->product->fresh()->reviews_count);
        $this->actingAs($admin, 'admin')->get(route('admin.reviews.index'))->assertOk();
    }

    public function test_moderation_requires_permission(): void
    {
        $review = ProductReview::factory()->pending()->create(['product_id' => $this->product->id]);
        $marketing = User::factory()->admin()->create();
        $marketing->assignRole('Order & Fulfillment Executive');

        $this->actingAs($marketing, 'admin')->post(route('admin.reviews.moderate', $review), ['status' => 'approved'])->assertForbidden();
        $this->assertSame(ReviewStatus::Pending, $review->fresh()->status);
    }
}
