<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\HomeSectionResolver;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $page = Page::findBySlug('home');

        $categories = Category::query()
            ->active()
            ->where('show_on_home', true)
            ->orderBy('sort_order')
            ->get();

        $products = Product::query()
            ->visibleOnStorefront()
            ->with('category')
            ->latest()
            ->take(8)
            ->get();

        return view('pages.home', [
            'categories' => $categories,
            'products' => $products,
            'page' => $page,
            'showcaseProducts' => HomeSectionResolver::showcasesForPage($page),
        ]);
    }
}
