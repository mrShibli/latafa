<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\MetaPixel;
use App\Services\OrderNotifier;
use App\Support\BangladeshDistricts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(): View|RedirectResponse
    {
        $cart = array_values(session('cart', []));

        if ($cart === []) {
            return redirect()->route('home')->with('status', __('Your bag is empty.'));
        }

        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $methods = BangladeshDistricts::enabledPaymentMethods();
        $user = Auth::user();
        $defaultAddress = $user?->addresses()->where('is_default', true)->first()
            ?? $user?->addresses()->first();

        $activeCoupons = Coupon::query()
            ->where('is_active', true)
            ->get(['code', 'type', 'value', 'min_subtotal'])
            ->map(fn (Coupon $c) => [
                'code' => strtoupper($c->code),
                'type' => $c->type,
                'value' => $c->value,
                'min_subtotal' => $c->min_subtotal,
            ])
            ->values()
            ->all();

        return view('pages.checkout', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'districts' => BangladeshDistricts::all(),
            'paymentMethods' => $methods,
            'checkoutSettings' => Setting::group('checkout'),
            'prefill' => [
                'customer_name' => old('customer_name', $defaultAddress?->recipient_name ?? $user?->name),
                'phone' => old('phone', $defaultAddress?->phone ?? $user?->phone),
                'email' => old('email', $user?->email),
                'district' => old('district', $defaultAddress?->district),
                'address' => old('address', $defaultAddress?->address),
            ],
            'activeCoupons' => $activeCoupons,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = array_values(session('cart', []));

        if ($cart === []) {
            return redirect()->route('home')->with('status', __('Your bag is empty.'));
        }

        $allowedPayments = array_keys(BangladeshDistricts::enabledPaymentMethods());

        if ($allowedPayments === []) {
            throw ValidationException::withMessages([
                'payment_method' => 'No payment methods are currently enabled. Please contact concierge.',
            ]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in($allowedPayments)],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ], [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
        ]);

        foreach ($cart as $item) {
            $product = Product::query()->find($item['product_id'] ?? 0);
            if ($product && ! $product->hasStock((int) $item['quantity'])) {
                return back()->withErrors(['cart' => "{$product->name} is out of stock."])->withInput();
            }
            if (($item['stitching'] ?? '') === 'stitched' && empty($item['size'])) {
                return back()->withErrors(['cart' => 'Stitched items require a size.'])->withInput();
            }
        }

        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $shipping = BangladeshDistricts::shippingFee($validated['district']);
        $discount = 0;
        $coupon = null;
        $promoInput = isset($validated['promo_code']) ? strtoupper(trim((string) $validated['promo_code'])) : '';

        if ($promoInput !== '') {
            $coupon = Coupon::query()->where('code', $promoInput)->first();

            if ($coupon && $coupon->isValidForSubtotal($subtotal)) {
                $discount = $coupon->discountFor($subtotal);
            } elseif ($promoInput === 'LATAFA10') {
                $discount = (int) round($subtotal * 0.10);
            } else {
                throw ValidationException::withMessages([
                    'promo_code' => 'This promo code is invalid or not applicable.',
                ]);
            }
        }

        $threshold = (int) (Setting::getValue('checkout', 'cod_threshold', 10000));
        $status = ($validated['payment_method'] === 'cod' && ($subtotal + $shipping - $discount) >= $threshold)
            ? 'pending_confirmation'
            : 'processing';

        $order = DB::transaction(function () use ($validated, $cart, $subtotal, $shipping, $discount, $coupon, $status, $promoInput) {
            $order = Order::query()->create([
                'user_id' => Auth::id(),
                'number' => Order::generateNumber(),
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'district' => $validated['district'],
                'is_dhaka_metro' => BangladeshDistricts::isDhakaMetro($validated['district']),
                'address' => $validated['address'],
                'delivery_note' => $validated['delivery_note'] ?? null,
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'unpaid',
                'payment_reference' => $validated['payment_reference'] ?? null,
                'promo_code' => $promoInput !== '' ? $promoInput : null,
                'subtotal_bdt' => $subtotal,
                'shipping_bdt' => $shipping,
                'discount_bdt' => $discount,
                'total_bdt' => max(0, $subtotal + $shipping - $discount),
                'status' => $status,
            ]);

            foreach ($cart as $item) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['name'],
                    'product_slug' => $item['slug'] ?? null,
                    'image' => $item['image'] ?? null,
                    'stitching' => $item['stitching'] ?? 'unstitched',
                    'size' => $item['size'] ?? null,
                    'unit_price_bdt' => $item['price'],
                    'quantity' => $item['quantity'],
                ]);

                if (! empty($item['product_id'])) {
                    Product::query()->find($item['product_id'])?->adjustStock(
                        -1 * (int) $item['quantity'],
                        'sale',
                        'Order '.$order->number,
                        $order->id
                    );
                }
            }

            if ($coupon) {
                $coupon->increment('used_count');
            }

            return $order;
        });

        session()->forget('cart');
        $order->load('items');
        OrderNotifier::send($order, 'notify_order_placed');

        $eventId = MetaPixel::eventId();
        MetaPixel::sendCapi('Purchase', [
            'currency' => 'BDT',
            'value' => $order->total_bdt,
            'content_ids' => $order->items->pluck('product_id')->filter()->values()->all(),
            'content_type' => 'product',
            'num_items' => $order->items->sum('quantity'),
            'order_id' => $order->number,
        ], [
            'email' => $order->email,
            'phone' => $order->phone,
        ], $eventId);

        session()->flash('meta_purchase', [
            'event_id' => $eventId,
            'value' => $order->total_bdt,
            'currency' => 'BDT',
            'contents' => $order->items->map(fn ($i) => [
                'id' => $i->product_id,
                'quantity' => $i->quantity,
                'item_price' => $i->unit_price_bdt,
            ])->values()->all(),
        ]);

        session()->put('order_placed_'.$order->number, true);

        return redirect()->route('orders.success', $order);
    }
}
