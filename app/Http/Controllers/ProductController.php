<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        abort_unless($product->status === 'published', 404);

        $product->load(['category', 'sizeChart', 'tags']);

        $related = $product->relatedProducts()->published()->take(4)->get();
        if ($related->isEmpty()) {
            $related = Product::query()
                ->published()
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
