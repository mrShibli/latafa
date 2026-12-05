<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Coupon;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\InventoryService;
use App\Services\MetaPixel;
use App\Services\OrderNotifier;
use App\Support\BangladeshDistricts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $checkoutSettings = Setting::group('checkout');
        $showPayment = (bool) ($checkoutSettings['checkout_show_payment'] ?? false);
        $methods = $showPayment ? BangladeshDistricts::enabledPaymentMethods() : [];
        $user = Auth::user();
        $defaultAddress = $user?->addresses()->where('is_default', true)->first()
            ?? $user?->addresses()->first();

        $activeCoupons = Coupon::query()
            ->where('is_active', true)
            ->where('show_on_checkout', true)
            ->get()
            ->filter(fn (Coupon $coupon): bool => $coupon->isValidForSubtotal(PHP_INT_MAX))
            ->map(fn (Coupon $coupon): array => $coupon->toCheckoutArray())
            ->values()
            ->all();

        return view('pages.checkout', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'districts' => BangladeshDistricts::all(),
            'paymentMethods' => $methods,
            'showPayment' => $showPayment,
            'checkoutSettings' => $checkoutSettings,
            'prefill' => [
                'customer_name' => old('customer_name', $defaultAddress?->recipient_name ?? $user?->name),
                'phone' => old('phone', $defaultAddress?->phone ?? $user?->phone),
                'email' => old('email', $user?->email),
                'district' => old('district', $defaultAddress?->district),
                'address' => old('address', $defaultAddress?->address),
            ],
            'activeCoupons' => $activeCoupons,
            'promoHint' => $activeCoupons[0]['code'] ?? null,
        ]);
    }

    /**
     * Checks one typed code so private coupons never have to be sent to the browser.
     */
    public function checkPromo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40'],
        ]);

        $cart = array_values(session('cart', []));
        $subtotal = (int) collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $coupon = Coupon::query()->where('code', strtoupper(trim($validated['code'])))->first();

        if (! $coupon || ! $coupon->isValidForSubtotal($subtotal)) {
            return response()->json(['valid' => false]);
        }

        return response()->json(['valid' => true, 'coupon' => $coupon->toCheckoutArray()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cart = array_values(session('cart', []));

        if ($cart === []) {
            return redirect()->route('home')->with('status', __('Your bag is empty.'));
        }

        $user = Auth::user();
        $checkoutSettings = Setting::group('checkout');
        $showPayment = (bool) ($checkoutSettings['checkout_show_payment'] ?? false);

        if ($user?->cod_blocked) {
            throw ValidationException::withMessages([
                'cart' => 'Cash on delivery is not available for this account. Please contact concierge.',
            ]);
        }

        $rules = [
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^01[3-9]\d{8}$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'district' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ];

        if ($showPayment) {
            $allowedPayments = array_keys(BangladeshDistricts::enabledPaymentMethods());

            if ($allowedPayments === []) {
                throw ValidationException::withMessages([
                    'payment_method' => 'No payment methods are currently enabled. Please contact concierge.',
                ]);
            }

            $rules['payment_method'] = ['required', 'in:'.implode(',', $allowedPayments)];
        }

        $validated = $request->validate($rules, [
            'phone.regex' => 'Enter a valid Bangladesh mobile number (01XXXXXXXXX).',
        ]);

        $paymentMethod = $showPayment
            ? ($validated['payment_method'] ?? 'cod')
            : 'cod';

        foreach ($cart as $item) {
            if (($item['stitching'] ?? '') === 'stitched' && empty($item['size'])) {
                return back()->withErrors(['cart' => 'Stitched items require a size.'])->withInput();
            }
        }

        $requestedByProduct = collect($cart)
            ->filter(fn ($item) => ! empty($item['product_id']))
            ->groupBy('product_id')
            ->map(fn ($lines) => (int) $lines->sum('quantity'));

        foreach (Product::query()->whereIn('id', $requestedByProduct->keys())->get() as $product) {
            if ($product->isUpcoming() || ! $product->isLivePublished()) {
                return back()->withErrors(['cart' => "{$product->name} is not available to purchase yet."])->withInput();
            }

            if (! $product->hasStock($requestedByProduct[$product->id])) {
                return back()->withErrors(['cart' => $product->stock_qty > 0
                    ? "Only {$product->stock_qty} left of {$product->name}."
                    : "{$product->name} is out of stock."])->withInput();
            }
        }

        $subtotal = collect($cart)->sum(fn ($item) => $item['price'] * $item['quantity']);
        $shipping = BangladeshDistricts::shippingFee($validated['district'], (int) $subtotal);
        $discount = 0;
        $coupon = null;
        $promoInput = isset($validated['promo_code']) ? strtoupper(trim((string) $validated['promo_code'])) : '';

        if ($promoInput !== '') {
            $coupon = Coupon::query()->where('code', $promoInput)->first();

            if ($coupon && $coupon->isValidForSubtotal($subtotal)) {
                $discount = $coupon->discountFor($subtotal);
            } else {
                throw ValidationException::withMessages([
                    'promo_code' => 'This promo code is invalid or not applicable.',
                ]);
            }
        }

        $deliveryNote = $validated['delivery_note'] ?? null;
        $hasStitched = collect($cart)->contains(fn ($item) => ($item['stitching'] ?? '') === 'stitched');

        if ($hasStitched && $user) {
            $measurements = $user->measurement;
            if ($measurements) {
                $measurementNote = $this->formatMeasurementsNote($measurements);
                $deliveryNote = trim(implode("\n", array_filter([(string) $deliveryNote, $measurementNote])));
            }
        }

        $threshold = (int) ($checkoutSettings['cod_threshold'] ?? 10000);
        $orderTotal = max(0, $subtotal + $shipping - $discount);
        $status = ($paymentMethod === 'cod' && $orderTotal >= $threshold)
            ? 'pending_confirmation'
            : 'processing';

        try {
            $order = $this->placeOrder($validated, $cart, (int) $subtotal, (int) $shipping, (int) $discount, $coupon, $status, $promoInput, $paymentMethod, $deliveryNote ?: null);
        } catch (InsufficientStockException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()])->withInput();
        }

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

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<int, array<string, mixed>>  $cart
     *
     * @throws InsufficientStockException
     * @throws ValidationException
     */
    private function placeOrder(array $validated, array $cart, int $subtotal, int $shipping, int $discount, ?Coupon $coupon, string $status, string $promoInput, string $paymentMethod, ?string $deliveryNote): Order
    {
        return DB::transaction(function () use ($validated, $cart, $subtotal, $shipping, $discount, $coupon, $status, $promoInput, $paymentMethod, $deliveryNote) {
            if ($coupon) {
                $lockedCoupon = Coupon::query()->lockForUpdate()->find($coupon->id);
                if (! $lockedCoupon || ! $lockedCoupon->isValidForSubtotal($subtotal)) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'This promo code is invalid or not applicable.',
                    ]);
                }
                $lockedCoupon->increment('used_count');
            }

            $order = Order::query()->create([
                'user_id' => Auth::id(),
                'number' => Order::generateNumber(),
                'customer_name' => $validated['customer_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'district' => $validated['district'],
                'is_dhaka_metro' => BangladeshDistricts::isDhakaMetro($validated['district']),
                'address' => $validated['address'],
                'delivery_note' => $deliveryNote,
                'payment_method' => $paymentMethod,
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
            }

            app(InventoryService::class)->deductForOrder($order);

            return $order;
        });
    }

    private function formatMeasurementsNote(Measurement $measurements): string
    {
        $parts = [];
        foreach ([
            'chest' => 'Chest',
            'waist' => 'Waist',
            'hip' => 'Hip',
            'shoulder' => 'Shoulder',
            'sleeve_length' => 'Sleeve',
            'kameez_length' => 'Kameez length',
            'armhole' => 'Armhole',
            'trouser_length' => 'Trouser length',
        ] as $key => $label) {
            $value = $measurements->{$key} ?? null;
            if ($value !== null && $value !== '') {
                $parts[] = $label.': '.$value;
            }
        }

        if ($parts === []) {
            return '';
        }

        $unit = $measurements->unit ? ' ('.$measurements->unit.')' : '';

        return 'Measurements'.$unit.' — '.implode(', ', $parts);
    }
}
