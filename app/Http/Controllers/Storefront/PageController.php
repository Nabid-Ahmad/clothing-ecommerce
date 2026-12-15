<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function about(): View
    {
        $name = $this->siteName();

        return $this->render('About '.$name, [
            ['About us', "{$name} is a Bangladesh-based online clothing store. We select everyday and occasion wear, price it honestly, and deliver it nationwide."],
            ['Our promise', 'The price you see on a product is the price you pay for it. Delivery charges and any coupon discount are shown clearly before you place your order, and you pay nothing extra at the door.'],
        ]);
    }

    public function shippingAndReturns(): View
    {
        $inside = (float) $this->settings->get('shipping.inside_dhaka_fee', 70);
        $outside = (float) $this->settings->get('shipping.outside_dhaka_fee', 130);

        return $this->render('Shipping & Returns', [
            ['Delivery charges', 'Delivery inside Dhaka is ৳'.number_format($inside, 0).' and outside Dhaka is ৳'.number_format($outside, 0).'. Free delivery may apply above the free-shipping threshold or with a free-shipping coupon; the exact amount is always shown in your bag and at checkout.'],
            ['Delivery time', 'Orders are confirmed by phone or message and dispatched with our courier partners. Delivery usually takes 1–3 working days inside Dhaka and 3–5 working days elsewhere in Bangladesh.'],
            ['Cash on delivery', 'You can pay the courier in cash when your parcel arrives. Please check the parcel before paying.'],
            ['Returns', 'If you receive a wrong, damaged or unsuitable item, request a return from your account within the return window shown on your order. Returned goods must be unused and in original condition. Refunds for prepaid orders are sent to the original payment method after we inspect the item.'],
            ['Cancellation', 'You can cancel an order online before it ships. Prepaid orders that need cancelling should be raised with our support team so the refund can be arranged.'],
        ]);
    }

    public function privacy(): View
    {
        $name = $this->siteName();

        return $this->render('Privacy Policy', [
            ['What we collect', "When you order from {$name} we collect your name, phone number, delivery address, order history and, if you create an account, your email address. We do not store card or mobile-wallet credentials; online payments are completed on the payment provider's own page."],
            ['How we use it', 'We use your details only to process and deliver orders, send order updates, handle returns and support requests, and prevent fraud. We share delivery details with courier partners and payment details with payment providers only as needed to complete your order.'],
            ['Your choices', 'You can update your profile and addresses from your account, and you can ask us to correct or delete your personal data by contacting support, except where we must keep records by law.'],
        ]);
    }

    public function terms(): View
    {
        $name = $this->siteName();

        return $this->render('Terms & Conditions', [
            ['Orders', "By placing an order with {$name} you confirm that the information you give is correct. An order is accepted when we confirm it. We may cancel orders for stock errors, suspected fraud or an unreachable phone number and will refund any payment made."],
            ['Prices', 'All prices are in Bangladeshi Taka (৳). Prices and offers can change at any time, but the price shown when you place your order is the price you pay.'],
            ['Coupons', 'Coupon codes are valid for the conditions shown (minimum order, validity period and usage limits) and cannot be exchanged for cash.'],
            ['Liability', 'Product photos are for guidance and colours may vary slightly by screen. Our liability is limited to the value of the goods ordered.'],
        ]);
    }

    private function siteName(): string
    {
        return (string) $this->settings->get('general.site_name', config('app.name'));
    }

    /**
     * @param  list<array{0: string, 1: string}>  $sections
     */
    private function render(string $title, array $sections): View
    {
        return view('storefront.page', ['title' => $title, 'sections' => $sections]);
    }
}
