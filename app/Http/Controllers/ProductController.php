<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        abort_unless(in_array($product->status, ['published', 'upcoming'], true), 404);
        if ($product->status === 'published' && $product->published_at !== null && $product->published_at->isFuture()) {
            abort(404);
        }

        $product->load(['category', 'sizeChart', 'tags']);

        $related = $product->relatedProducts()->visibleOnStorefront()->take(4)->get();
        if ($related->isEmpty()) {
            $related = Product::query()
                ->visibleOnStorefront()
                ->where('category_id', $product->category_id)
                ->where('id', '!=', $product->getKey())
                ->take(4)
                ->get();
        }

        $inWishlist = Auth::check()
            && $product->wishlists()->where('user_id', Auth::id())->exists();

        return view('pages.product-detail', [
            'product' => $product,
            'related' => $related,
            'inWishlist' => $inWishlist,
        ]);
    }
}
