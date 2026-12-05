<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

        if ($product->isUpcoming()) {
            throw ValidationException::withMessages([
                'product_id' => 'This piece is coming soon and cannot be purchased yet.',
            ]);
        }

        if (! $product->isLivePublished()) {
            throw ValidationException::withMessages([
                'product_id' => 'This piece is not available.',
            ]);
        }

        $quantity = (int) ($validated['quantity'] ?? 1);
        $stitching = $validated['stitching'] ?? 'unstitched';
        $size = $validated['size'] ?? null;

        if ($stitching === 'unstitched' && $product->is_stitched_available && $product->is_unstitched_available === false) {
            throw ValidationException::withMessages([
                'stitching' => 'Unstitched is not available for this piece. Choose custom stitched.',
            ]);
        }

        if ($stitching === 'stitched') {
            if (! $product->is_stitched_available) {
                throw ValidationException::withMessages([
                    'stitching' => 'Custom stitching is not available for this piece.',
                ]);
            }

            $allowedSizes = $product->enabled_sizes ?: ['XS', 'S', 'M', 'L', 'XL'];
            if (! filled($size)) {
                throw ValidationException::withMessages([
                    'size' => 'Please select a size for custom stitched pieces.',
                ]);
            }
            if (! in_array($size, $allowedSizes, true)) {
                throw ValidationException::withMessages([
                    'size' => 'Selected size is not available.',
                ]);
            }
        }

        $cart = collect(session('cart', []));
        $key = $product->id.'-'.$stitching.'-'.($size ?? 'os');
        $existingQty = (int) ($cart->get($key)['quantity'] ?? 0);
        $newQty = $existingQty + $quantity;

        if ($newQty > 10) {
            throw ValidationException::withMessages([
                'quantity' => 'You can add at most 10 of this item.',
            ]);
        }

        if (! $product->hasStock($newQty)) {
            throw ValidationException::withMessages([
                'quantity' => 'Not enough stock for this piece.',
            ]);
        }

        $price = $stitching === 'stitched' && $product->stitched_price_bdt
            ? $product->stitched_price_bdt
            : $product->price_bdt;

        $image = $product->coverUrl() ?: $product->mediaUrl($product->primary_image) ?: $product->primary_image;

        $cart->put($key, [
            'key' => $key,
            'product_id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'image' => $image,
            'price' => $price,
            'quantity' => $newQty,
            'size' => $size,
            'stitching' => $stitching,
        ]);

        session(['cart' => $cart->all()]);

        return response()->json([
            'items' => array_values($cart->values()->all()),
            'message' => 'Added to bag.',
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
            $found = $cart->search(fn ($item) => ($item['product_id'] ?? null) === $productId);
            $key = $found !== false ? (string) $found : null;
        }

        if (! $key || ! $cart->has($key)) {
            return response()->json(['items' => array_values($cart->values()->all())]);
        }

        if ($validated['quantity'] <= 0) {
            $cart->forget($key);
            session(['cart' => $cart->all()]);

            return response()->json([
                'items' => array_values($cart->values()->all()),
            ]);
        }

        $item = $cart->get($key);
        $product = Product::query()->find($item['product_id'] ?? $productId);

        if ($product && ! $product->hasStock((int) $validated['quantity'])) {
            throw ValidationException::withMessages([
                'quantity' => 'Not enough stock for this piece.',
            ]);
        }

        $item['quantity'] = (int) $validated['quantity'];
        $cart->put($key, $item);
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
            $cart = $cart->reject(fn ($item) => ($item['product_id'] ?? null) === $productId);
        }

        session(['cart' => $cart->all()]);

        return response()->json([
            'items' => array_values($cart->values()->all()),
        ]);
    }
}
