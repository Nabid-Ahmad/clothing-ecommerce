<?php

namespace App\Actions\Checkout;

use App\Actions\Inventory\AdjustStockAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CouponService;
use App\Services\Orders\OrderFulfillmentService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PlaceCodOrderAction
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CouponService $couponService,
        private readonly AdjustStockAction $adjustStock,
        private readonly PaymentService $paymentService,
        private readonly OrderFulfillmentService $fulfillmentService,
    ) {}

    /**
     * Transactional order placement with stock deduction idempotency flag and initial payment record.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Request $request, array $data): Order
    {
        $cart = $this->cartService->resolveCart($request);
        if ($cart === null) {
            throw new InvalidArgumentException('Your shopping cart is empty.');
        }

        $shippingZone = (string) ($data['shipping_zone'] ?? 'inside_dhaka');
        $paymentMethod = PaymentMethod::tryFrom((string) ($data['payment_method'] ?? 'cod')) ?? PaymentMethod::Cod;

        return DB::transaction(function () use ($request, $cart, $data, $shippingZone, $paymentMethod): Order {
            $cart->load(['items.product', 'items.variant', 'coupon']);

            if ($cart->items->isEmpty()) {
                throw new InvalidArgumentException('Your shopping cart is empty.');
            }

            $summary = $this->cartService->summary($request, $shippingZone, (string) ($data['customer_phone'] ?? ''));

            if ($summary['coupon_error'] !== null) {
                throw new InvalidArgumentException('Your coupon could not be applied: '.$summary['coupon_error']);
            }
            if ($summary['items'] === []) {
                throw new InvalidArgumentException('No purchasable items remain in your cart.');
            }

            /** @var User|null $customer */
            $customer = $request->user('web');

            if ($customer !== null && ! $customer->isActive()) {
                throw new InvalidArgumentException('Your account is not allowed to place orders. Please contact support.');
            }

            $orderNumber = $this->generateOrderNumber();

            $shippingAddress = [
                'recipient_name' => $data['customer_name'],
                'phone' => $data['customer_phone'],
                'division' => $data['division'],
                'district' => $data['district'],
                'upazila_thana' => $data['upazila_thana'],
                'postal_code' => $data['postal_code'] ?? null,
                'address_line' => $data['address_line'],
            ];

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $customer?->id,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? $customer?->email,
                'customer_phone' => $data['customer_phone'],
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Unpaid,
                'payment_method' => $paymentMethod,
                'currency' => (string) config('ecommerce.currency.code', 'BDT'),
                'subtotal' => $summary['subtotal'],
                'discount_amount' => $summary['discount'],
                'shipping_cost' => $summary['shipping'],
                'coupon_code' => $summary['coupon']['code'] ?? null,
                'tax_amount' => 0.00,
                'grand_total' => $summary['total'],
                'paid_amount' => 0.00,
                'due_amount' => $summary['total'],
                'shipping_address_json' => $shippingAddress,
                'billing_address_json' => $shippingAddress,
                'customer_note' => $data['customer_note'] ?? null,
                'source' => 'web',
                'placed_at' => now(),
                'stock_deducted_at' => now(),
            ]);

            foreach ($cart->items as $cartItem) {
                $product = $cartItem->product;
                $variant = $cartItem->variant;

                if ($product === null || $product->status !== ProductStatus::Published) {
                    throw new InvalidArgumentException('One or more items in your cart are no longer available.');
                }

                if ($product->isVariable() && ($variant === null || ! $variant->is_active)) {
                    throw new InvalidArgumentException("Selected variant for {$product->name} is unavailable.");
                }

                $unitPrice = $variant !== null ? $variant->effectivePrice($product) : $product->effectivePrice();
                $costPrice = $variant?->cost_price ?? $product->cost_price;

                if ($product->track_inventory) {
                    $this->adjustStock->execute(
                        product: $product,
                        type: StockMovementType::OrderDeduction,
                        quantity: $cartItem->quantity,
                        variant: $variant,
                        actor: $customer,
                        reason: "Order {$order->order_number}",
                        referenceType: Order::class,
                        referenceId: $order->id,
                    );
                }

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $unitPrice,
                    'cost_price' => $costPrice,
                    'discount_amount' => 0.00,
                    'line_total' => round($unitPrice * $cartItem->quantity, 2),
                ]);

                $product->increment('sales_count', $cartItem->quantity);
            }

            if ($summary['coupon'] !== null) {
                $coupon = $cart->coupon;
                if ($coupon === null) {
                    throw new InvalidArgumentException('Your coupon is no longer available.');
                }

                $this->couponService->redeem(
                    coupon: $coupon,
                    order: $order,
                    subtotal: (float) $summary['subtotal'],
                    discount: (float) $summary['discount'],
                    user: $customer,
                    phone: (string) $data['customer_phone'],
                );
            }

            $this->paymentService->createInitialPayment($order, $paymentMethod);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::Pending->value,
                'comment' => "Order placed via {$paymentMethod->label()}.",
                'is_customer_visible' => true,
                'changed_by' => $customer?->id,
                'created_at' => now(),
            ]);

            if ($customer !== null && $customer->customerProfile !== null) {
                $customer->customerProfile->increment('total_orders_count');
                $customer->customerProfile->increment('total_spent', (float) $order->grand_total);
            }

            $cart->items()->delete();
            $cart->forceFill(['coupon_id' => null])->save();

            $this->fulfillmentService->notifyStakeholders($order, 'placed');

            return $order->load(['items', 'payments']);
        });
    }

    private function generateOrderNumber(): string
    {
        do {
            $code = 'ORD-'.now()->format('ymd').'-'.strtoupper(Str::random(4));
        } while (Order::query()->where('order_number', $code)->exists());

        return $code;
    }
}
