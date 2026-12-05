@php
    /** @var iterable<\App\Models\Order> $orders */
    $brand = brand_name();
    $logo = brand_logo_data_uri();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Packing Slips</title>
    <style>
        @page { margin: 6mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            color: #1c1b1a;
            font-size: 9px;
            line-height: 1.35;
            margin: 0;
        }
        .slip { page-break-after: always; }
        .slip:last-child { page-break-after: auto; }
        .header {
            width: 100%;
            border-bottom: 1.5px solid #73123F;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header td { vertical-align: middle; }
        .logo { max-height: 28px; max-width: 120px; }
        .brand-name {
            font-size: 13px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #73123F;
            font-weight: bold;
        }
        .doc-title {
            text-align: right;
            font-size: 11px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            font-weight: bold;
        }
        .meta {
            text-align: right;
            color: #6e6a66;
            font-size: 8px;
            margin-top: 2px;
        }
        .box {
            border: 1px solid #cfc6b8;
            border-radius: 3px;
            padding: 7px 8px;
            margin-bottom: 7px;
        }
        .box-title {
            font-size: 8px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #73123F;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .box strong { font-size: 10px; }
        .address-line { margin-top: 1px; }
        .muted { color: #6e6a66; }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }
        table.items th {
            background: #73123F;
            color: #fff;
            font-size: 7.5px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            text-align: left;
            padding: 5px 5px;
        }
        table.items th.num,
        table.items td.num { text-align: right; }
        table.items td {
            border-bottom: 1px solid #e4ddd2;
            padding: 5px;
            vertical-align: top;
        }
        .footer-box {
            border: 1px solid #cfc6b8;
            border-radius: 3px;
            padding: 6px 8px;
            margin-top: 8px;
            background: #faf8f5;
        }
        .collect {
            margin-top: 6px;
            border: 1.5px solid #73123F;
            border-radius: 3px;
            padding: 6px 8px;
            text-align: center;
            font-weight: bold;
            font-size: 11px;
            color: #73123F;
        }
    </style>
</head>
<body>
    @foreach ($orders as $order)
        @php $due = $order->dueBalance(); @endphp
        <section class="slip">
            <table class="header">
                <tr>
                    <td style="width:58%;">
                        @if ($logo)
                            <img class="logo" src="{{ $logo }}" alt="{{ $brand }}">
                        @else
                            <div class="brand-name">{{ $brand }}</div>
                        @endif
                    </td>
                    <td style="width:42%;">
                        <div class="doc-title">Packing slip</div>
                        <div class="meta">{{ $order->number }} · {{ $order->created_at?->format('d M Y H:i') }}</div>
                    </td>
                </tr>
            </table>

            <div class="box">
                <div class="box-title">Ship to</div>
                <strong>{{ $order->customer_name }}</strong>
                <div class="address-line">{{ $order->phone }}</div>
                <div class="address-line">{{ $order->address }}</div>
                <div class="address-line">
                    {{ $order->district }}
                    @if ($order->is_dhaka_metro)
                        <span class="muted"> · Dhaka metro</span>
                    @endif
                </div>
                @if ($order->delivery_note)
                    <div class="address-line muted" style="margin-top:4px;">Note: {{ $order->delivery_note }}</div>
                @endif
            </div>

            @if ($order->consignment_id || $order->courier_name || $order->courier_tracking_number)
                <div class="box">
                    <div class="box-title">Courier</div>
                    {{ $order->courier_name ?: strtoupper((string) $order->courier_provider) }}
                    @if ($order->consignment_id)
                        · {{ $order->consignment_id }}
                    @endif
                    @if ($order->courier_tracking_number)
                        <br>Tracking: {{ $order->courier_tracking_number }}
                    @endif
                    @if ($order->courier_status)
                        <br><span class="muted">Status: {{ $order->courier_status }}</span>
                    @endif
                </div>
            @endif

            <div class="box" style="padding:0; overflow:hidden;">
                <div class="box-title" style="padding:7px 8px 0;">Items to pack</div>
                <table class="items">
                    <thead>
                        <tr>
                            <th style="width:58%;">Item</th>
                            <th style="width:27%;">Stitch / Size</th>
                            <th class="num" style="width:15%;">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>
                                    {{ ucfirst((string) $item->stitching) }}
                                    @if ($item->size) / {{ $item->size }} @endif
                                </td>
                                <td class="num">{{ $item->quantity }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="footer-box">
                Payment: {{ strtoupper((string) $order->payment_method) }} · {{ $order->paymentStatusLabel() }}
                · Total BDT {{ number_format($order->total_bdt) }}
                @if ((int) $order->advance_bdt > 0)
                    · Advance BDT {{ number_format($order->advance_bdt) }}
                @endif
            </div>

            @if ($due > 0)
                <div class="collect">Collect COD: BDT {{ number_format($due) }}</div>
            @endif
        </section>
    @endforeach
</body>
</html>
