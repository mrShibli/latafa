@php
    /** @var \App\Models\Order $order */
    $brand = brand_name();
    $logo = brand_logo_data_uri();
    $due = $order->dueBalance();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            color: #1c1b1a;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #73123F;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header td { vertical-align: middle; }
        .brand-name {
            font-size: 22px;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            color: #73123F;
            font-weight: bold;
        }
        .doc-title {
            text-align: right;
            font-size: 18px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #1c1b1a;
            font-weight: bold;
        }
        .meta {
            color: #6e6a66;
            font-size: 10px;
            text-align: right;
            margin-top: 4px;
        }
        .logo { max-height: 42px; max-width: 180px; }
        .grid { width: 100%; border-collapse: separate; border-spacing: 10px 0; margin: 0 -10px 14px; }
        .grid td { width: 50%; vertical-align: top; }
        .box {
            border: 1px solid #d9d2c8;
            border-radius: 4px;
            padding: 10px 12px;
            min-height: 96px;
        }
        .box-title {
            font-size: 9px;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #73123F;
            font-weight: bold;
            margin-bottom: 6px;
        }
        .box strong { font-size: 12px; }
        .muted { color: #6e6a66; }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        table.items th {
            background: #73123F;
            color: #fff;
            font-size: 9px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            text-align: left;
            padding: 8px 8px;
        }
        table.items th.num,
        table.items td.num { text-align: right; }
        table.items td {
            border-bottom: 1px solid #e8e2d8;
            padding: 8px;
            vertical-align: top;
        }
        table.items tr:nth-child(even) td { background: #faf8f5; }
        .item-sub { color: #6e6a66; font-size: 9px; margin-top: 2px; }
        .totals-wrap { width: 100%; margin-top: 14px; }
        .totals-wrap td { vertical-align: top; }
        .totals {
            width: 240px;
            border: 1px solid #d9d2c8;
            border-radius: 4px;
            margin-left: auto;
        }
        .totals td {
            padding: 6px 10px;
            border-bottom: 1px solid #efeae2;
        }
        .totals tr:last-child td { border-bottom: 0; }
        .totals .label { color: #6e6a66; }
        .totals .grand td {
            background: #73123F;
            color: #fff;
            font-weight: bold;
            font-size: 12px;
            padding-top: 8px;
            padding-bottom: 8px;
        }
        .totals .due td {
            background: #f2ede4;
            font-weight: bold;
            color: #73123F;
        }
        .note-box {
            border: 1px solid #d9d2c8;
            border-radius: 4px;
            padding: 10px 12px;
            margin-top: 14px;
        }
        .footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #e8e2d8;
            color: #6e6a66;
            font-size: 9px;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width:55%;">
                @if ($logo)
                    <img class="logo" src="{{ $logo }}" alt="{{ $brand }}">
                @else
                    <div class="brand-name">{{ $brand }}</div>
                @endif
            </td>
            <td style="width:45%;">
                <div class="doc-title">Invoice</div>
                <div class="meta">
                    {{ $order->number }} · {{ $order->created_at?->format('d M Y') }}<br>
                    Status: {{ $order->statusLabel() }}
                </div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <tr>
            <td>
                <div class="box">
                    <div class="box-title">Bill to</div>
                    <strong>{{ $order->customer_name }}</strong><br>
                    {{ $order->phone }}
                    @if ($order->email)
                        <br>{{ $order->email }}
                    @endif
                </div>
            </td>
            <td>
                <div class="box">
                    <div class="box-title">Ship to</div>
                    <strong>{{ $order->customer_name }}</strong><br>
                    {{ $order->address }}<br>
                    {{ $order->district }}
                    @if ($order->is_dhaka_metro)
                        <span class="muted"> · Dhaka metro</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:46%;">Item</th>
                <th style="width:18%;">Stitch / Size</th>
                <th class="num" style="width:10%;">Qty</th>
                <th class="num" style="width:13%;">Unit</th>
                <th class="num" style="width:13%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        @if ($item->product_slug)
                            <div class="item-sub">{{ $item->product_slug }}</div>
                        @endif
                    </td>
                    <td>
                        {{ ucfirst((string) $item->stitching) }}
                        @if ($item->size)
                            / {{ $item->size }}
                        @endif
                    </td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ number_format($item->unit_price_bdt) }}</td>
                    <td class="num">{{ number_format($item->lineTotal()) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td style="width:55%; padding-right:12px;">
                <div class="box" style="min-height:auto;">
                    <div class="box-title">Payment</div>
                    Method: <strong>{{ strtoupper((string) $order->payment_method) }}</strong><br>
                    Status: <strong>{{ $order->paymentStatusLabel() }}</strong>
                    @if ($order->payment_reference)
                        <br>Reference: {{ $order->payment_reference }}
                    @endif
                    @if ($order->promo_code)
                        <br>Promo: {{ $order->promo_code }}
                    @endif
                    @if ($order->consignment_id)
                        <br>Courier: {{ $order->courier_name ?: $order->courier_provider }} · {{ $order->consignment_id }}
                    @endif
                </div>
            </td>
            <td style="width:45%;">
                <table class="totals">
                    <tr>
                        <td class="label">Subtotal</td>
                        <td class="num">BDT {{ number_format($order->subtotal_bdt) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Shipping</td>
                        <td class="num">BDT {{ number_format($order->shipping_bdt) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Discount</td>
                        <td class="num">BDT {{ number_format($order->discount_bdt) }}</td>
                    </tr>
                    <tr class="grand">
                        <td>Total</td>
                        <td class="num">BDT {{ number_format($order->total_bdt) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Advance paid</td>
                        <td class="num">BDT {{ number_format($order->advance_bdt) }}</td>
                    </tr>
                    <tr class="due">
                        <td>Due balance</td>
                        <td class="num">BDT {{ number_format($due) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($order->delivery_note)
        <div class="note-box">
            <div class="box-title">Delivery note</div>
            {{ $order->delivery_note }}
        </div>
    @endif

    <div class="footer">
        Thank you for shopping with {{ $brand }}.
        This invoice was generated on {{ now()->format('d M Y H:i') }}.
    </div>
</body>
</html>
