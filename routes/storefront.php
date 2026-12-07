<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\EditController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductCatalogPdfController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Storefront GET pages registered for English (no prefix) and Bangla (/bn).
| $storefrontNamePrefix is '' or 'bn.' — set by routes/web.php before require.
*/

$name = static function (string $route) use ($storefrontNamePrefix): string {
    return $storefrontNamePrefix.$route;
};

Route::get('/', [HomeController::class, 'index'])->name($name('home'));
Route::get('/collections/{category:slug}', [CollectionController::class, 'show'])->name($name('collections.show'));
Route::get('/edits/{collection:slug}', [EditController::class, 'show'])->name($name('edits.show'));
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name($name('products.show'));
Route::get('/products/{product:slug}/catalog', [ProductController::class, 'catalog'])->name($name('products.catalog'));
Route::get('/products/{product:slug}/catalog.pdf', ProductCatalogPdfController::class)->name($name('products.catalog-pdf'));
Route::get('/search', [SearchController::class, 'index'])->name($name('search'));
Route::get('/size-guide', [PageController::class, 'sizeGuide'])->name($name('size-guide'));
Route::get('/about', [PageController::class, 'about'])->name($name('about'));
Route::get('/contact', [PageController::class, 'contact'])->name($name('contact'));
Route::get('/faq', [PageController::class, 'faq'])->name($name('faq'));
Route::get('/wholesale', [PageController::class, 'wholesale'])->name($name('wholesale'));
Route::get('/policies/{slug}', [PageController::class, 'policy'])->name($name('policies.show'));
Route::get('/pages/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name($name('pages.show'));
