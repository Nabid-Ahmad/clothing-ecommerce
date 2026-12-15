<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }} — {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #111; margin: 0; padding: 32px; background: #fff; }
        .sheet { max-width: 800px; margin: 0 auto; }
        .row { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; }
        .muted { color: #666; font-size: 13px; }
        h1 { margin: 0; font-size: 24px; letter-spacing: -0.02em; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 14px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th.num, td.num { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { width: 280px; margin-left: auto; margin-top: 20px; font-size: 14px; }
        .totals div { display: flex; justify-content: space-between; padding: 4px 0; }
        .totals .grand { font-weight: 700; font-size: 16px; border-top: 2px solid #111; margin-top: 6px; padding-top: 8px; }
        .print-btn { margin-bottom: 20px; padding: 8px 16px; background: #111; color: #fff; border: 0; border-radius: 6px; cursor: pointer; font-size: 13px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="no-print" style="text-align: right;">
            <button type="button" class="print-btn" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <div class="row">
            <div>
                <h1>{{ config('app.name') }}</h1>
                <p class="muted">Tax Invoice / Order Receipt</p>
            </div>
            <div style="text-align: right;">
                <strong>{{ $order->order_number }}</strong>
                <div class="muted">Date: {{ $order->placed_at?->format('M d, Y') }}</div>
                <div class="muted">Payment: {{ $order->payment_method->label() }} ({{ $order->payment_status->label() }})</div>
            </div>
        </div>

        @php $addr = $order->shipping_address_json ?? []; @endphp
        <div class="row" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
            <div>
                <strong>Bill / Ship To:</strong><br>
                {{ $order->customer_name }}<br>
                {{ $order->customer_phone }}<br>
                <span class="muted">
                    {{ $addr['address_line'] ?? '' }}, {{ $addr['upazila_thana'] ?? '' }}, {{ $addr['district'] ?? '' }}, {{ $addr['division'] ?? '' }}
                </span>
            </div>
            <div style="text-align: right;">
                <strong>Order Status:</strong> {{ $order->status->label() }}
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>SKU</th>
                    <th class="num">Unit Price</th>
                    <th class="num">Qty</th>
                    <th class="num">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }} @if($item->variant_name)<span class="muted">({{ $item->variant_name }})</span>@endif</td>
                        <td class="muted">{{ $item->sku }}</td>
                        <td class="num">৳{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">৳{{ number_format((float) $item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>৳{{ number_format((float) $order->subtotal, 2) }}</span></div>
            @if ((float) $order->discount_amount > 0)
                <div><span>Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</span><span>−৳{{ number_format((float) $order->discount_amount, 2) }}</span></div>
            @endif
            <div><span>Shipping</span><span>৳{{ number_format((float) $order->shipping_cost, 2) }}</span></div>
            <div class="grand"><span>Grand Total</span><span>৳{{ number_format((float) $order->grand_total, 2) }}</span></div>
            <div><span>Paid</span><span>৳{{ number_format((float) $order->paid_amount, 2) }}</span></div>
            <div><span>Due</span><span>৳{{ number_format((float) $order->due_amount, 2) }}</span></div>
        </div>
    </div>
</body>
</html>

