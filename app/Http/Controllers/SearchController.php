<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\MetaPixel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $products = collect();

        if ($q !== '') {
            $query = Product::query()->published()->with('category');

            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', "%{$q}%")
                    ->orWhere('fabric', 'like', "%{$q}%")
                    ->orWhere('subtitle', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });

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

            $eventId = MetaPixel::eventId();
            MetaPixel::sendCapi('Search', [
                'search_string' => $q,
                'content_ids' => $products->pluck('sku')->take(10)->values()->all(),
            ], [], $eventId);
        }

        $bestSellers = Product::query()->published()->with('category')->latest()->take(4)->get();
        $fabrics = Product::query()->published()->distinct()->orderBy('fabric')->pluck('fabric');

        return view('pages.search', [
            'q' => $q,
            'products' => $products,
            'bestSellers' => $bestSellers,
            'fabrics' => $fabrics,
            'filters' => [
                'price' => $request->string('price')->toString(),
                'fabric' => $request->string('fabric')->toString(),
                'stitching' => $request->string('stitching')->toString(),
            ],
            'searchEventId' => $eventId ?? null,
        ]);
    }
}
