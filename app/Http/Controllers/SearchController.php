<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\MetaPixel;
use App\Services\ProductSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request, ProductSearch $search): View
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $filters = [
            'price' => $request->string('price')->toString(),
            'fabric' => $request->string('fabric')->toString(),
            'stitching' => $request->string('stitching')->toString(),
        ];
        $isSearching = $q !== '' || ProductSearch::hasFilters($filters);
        $products = $isSearching ? $search->paginate($q, $filters) : null;

        if ($q !== '' && $products) {
            $eventId = MetaPixel::eventId();
            MetaPixel::sendCapi('Search', [
                'search_string' => $q,
                'content_ids' => $products->getCollection()->pluck('sku')->take(10)->values()->all(),
            ], [], $eventId);
        }

        $bestSellers = Product::query()->visibleOnStorefront()->with('category')->latest()->take(4)->get();
        $fabrics = Product::query()->visibleOnStorefront()->whereNotNull('fabric')->distinct()->orderBy('fabric')->pluck('fabric');

        return view('pages.search', [
            'q' => $q,
            'isSearching' => $isSearching,
            'products' => $products,
            'bestSellers' => $bestSellers,
            'fabrics' => $fabrics,
            'filters' => $filters,
            'searchEventId' => $eventId ?? null,
        ]);
    }
}
