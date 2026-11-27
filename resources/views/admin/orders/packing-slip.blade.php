@php
    /** @var \App\Models\Order $order */
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Packing Slip {{ $order->number }}</title>
    <style>
        body { font-family: Georgia, serif; color: #1c1b1a; margin: 40px; }
        h1 { letter-spacing: 0.08em; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { text-align: left; padding: 8px 4px; border-bottom: 1px solid #ddd; }
        .muted { color: #6b6560; font-size: 14px; }
        .box { border: 1px solid #ddd; padding: 16px; margin-top: 24px; }
    </style>
</head>
<body>
    <h1>LATAPA · Packing Slip</h1>
    <p class="muted">{{ $order->number }} · {{ $order->created_at?->format('d M Y H:i') }}</p>

    <div class="box">
        <strong>Ship to</strong><br>
        {{ $order->customer_name }}<br>
        {{ $order->phone }}<br>
        {{ $order->address }}<br>
        {{ $order->district }}
        @if ($order->delivery_note)
            <p class="muted">Note: {{ $order->delivery_note }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Stitch / Size</th>
                <th>Qty</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->stitching }}@if($item->size) / {{ $item->size }}@endif</td>
                    <td>{{ $item->quantity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="margin-top:24px;">
        Payment: {{ strtoupper($order->payment_method) }} · {{ $order->payment_status }} · Total BDT {{ number_format($order->total_bdt) }}
    </p>
</body>
</html>
