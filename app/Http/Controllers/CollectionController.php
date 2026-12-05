<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function show(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        $query = $category->products()->visibleOnStorefront()->with('category');

        if ($request->filled('price')) {
            match ($request->string('price')->toString()) {
                '1500-3000' => $query->whereBetween('price_bdt', [1500, 3000]),
                '3000-6000' => $query->whereBetween('price_bdt', [3000, 6000]),
                '6000+' => $query->where('price_bdt', '>=', 6000),
                default => null,
            };
        }

        if ($request->filled('fabric')) {
            $query->where('fabric', $request->string('fabric')->toString());
        }

        if ($request->filled('stitching')) {
            if ($request->string('stitching')->toString() === 'stitched') {
                $query->where('is_stitched_available', true);
            }

            if ($request->string('stitching')->toString() === 'unstitched') {
                $query->where('is_stitched_available', false);
            }
        }

        $products = $query->latest()->get();
        $fabrics = Product::query()
            ->where('category_id', $category->id)
            ->distinct()
            ->orderBy('fabric')
            ->pluck('fabric');

        return view('pages.collection', [
            'category' => $category,
            'products' => $products,
            'fabrics' => $fabrics,
            'filters' => [
                'price' => $request->string('price')->toString(),
                'fabric' => $request->string('fabric')->toString(),
                'stitching' => $request->string('stitching')->toString(),
            ],
        ]);
    }
}
