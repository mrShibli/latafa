<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'size' => ['nullable', 'string', 'max:20'],
            'stitching' => ['nullable', 'in:unstitched,stitched'],
        ]);

        $product = Product::query()->findOrFail($validated['product_id']);
        $quantity = $validated['quantity'] ?? 1;
        $stitching = $validated['stitching'] ?? 'unstitched';
        $size = $validated['size'] ?? null;

        $price = $stitching === 'stitched' && $product->stitched_price_bdt
            ? $product->stitched_price_bdt
            : $product->price_bdt;

        $cart = collect(session('cart', []));
        $key = $product->id.'-'.$stitching.'-'.($size ?? 'os');

        $existing = $cart->get($key);

        $cart->put($key, [
            'key' => $key,
            'product_id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image' => $product->primary_image,
            'price' => $price,
            'quantity' => ($existing['quantity'] ?? 0) + $quantity,
            'size' => $size,
            'stitching' => $stitching,
        ]);

        session(['cart' => $cart->all()]);

        return response()->json([
            'items' => array_values($cart->values()->all()),
        ]);
    }

    public function update(Request $request, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:10'],
            'key' => ['nullable', 'string'],
        ]);

        $cart = collect(session('cart', []));
        $key = $validated['key'] ?? null;

        if (! $key) {
            $key = $cart->search(fn ($item) => ($item['product_id'] ?? null) === $productId) ?: null;
        }

        if (! $key || ! $cart->has($key)) {
            return response()->json(['items' => array_values($cart->values()->all())]);
        }

        if ($validated['quantity'] <= 0) {
            $cart->forget($key);
        } else {
            $item = $cart->get($key);
            $item['quantity'] = $validated['quantity'];
            $cart->put($key, $item);
        }

        session(['cart' => $cart->all()]);

        return response()->json([
            'items' => array_values($cart->values()->all()),
        ]);
    }

    public function destroy(Request $request, int $productId): JsonResponse
    {
        $key = $request->input('key');
        $cart = collect(session('cart', []));

        if (is_string($key) && $key !== '' && $cart->has($key)) {
            $cart->forget($key);
        } else {
            $cart = $cart->reject(fn ($item) => ($item['product_id'] ?? null) === $productId)->values();
            session(['cart' => $cart->all()]);

            return response()->json([
                'items' => array_values($cart->all()),
            ]);
        }

        session(['cart' => $cart->all()]);

        return response()->json([
            'items' => array_values($cart->values()->all()),
        ]);
    }
}
