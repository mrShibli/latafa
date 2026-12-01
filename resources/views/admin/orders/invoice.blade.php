@php
    /** @var \App\Models\Order $order */
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        body { font-family: Georgia, serif; color: #1c1b1a; margin: 40px; }
        h1 { letter-spacing: 0.08em; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { text-align: left; padding: 8px 4px; border-bottom: 1px solid #ddd; }
        .muted { color: #6b6560; font-size: 14px; }
    </style>
</head>
<body>
    <h1>Latafa</h1>
    <p class="muted">Invoice {{ $order->number }} · {{ $order->created_at?->format('d M Y') }}</p>
    <p>
        <strong>{{ $order->customer_name }}</strong><br>
        {{ $order->phone }}<br>
        {{ $order->address }}, {{ $order->district }}
    </p>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Price</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        <div class="muted">{{ $item->stitching }} @if($item->size) · {{ $item->size }} @endif</div>
                    </td>
                    <td>{{ $item->quantity }}</td>
                    <td>BDT {{ number_format($item->unit_price_bdt * $item->quantity) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top:24px;">
        Subtotal: BDT {{ number_format($order->subtotal_bdt) }}<br>
        Shipping: BDT {{ number_format($order->shipping_bdt) }}<br>
        Discount: BDT {{ number_format($order->discount_bdt) }}<br>
        <strong>Total: BDT {{ number_format($order->total_bdt) }}</strong><br>
        Advance paid: BDT {{ number_format($order->advance_bdt) }}<br>
        Due balance: BDT {{ number_format($order->dueBalance()) }}<br>
        Payment: {{ strtoupper($order->payment_method) }} · {{ $order->payment_status }}
    </p>
</body>
</html>
