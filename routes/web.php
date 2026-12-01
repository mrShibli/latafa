<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\EditController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\Webhooks\PathaoWebhookController;
use App\Http\Controllers\Webhooks\SteadfastWebhookController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/collections/{category:slug}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/edits/{collection:slug}', [EditController::class, 'show'])->name('edits.show');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{productId}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{productId}', [CartController::class, 'destroy'])->name('cart.destroy');

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('/order/success/{order:number}', [OrderController::class, 'success'])->name('orders.success');

Route::get('/track-order', [OrderController::class, 'trackForm'])->name('orders.track');
Route::post('/track-order', [OrderController::class, 'track'])->name('orders.track.submit');

Route::get('/size-guide', [PageController::class, 'sizeGuide'])->name('size-guide');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'contactSubmit'])->name('contact.submit');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/wholesale', [PageController::class, 'wholesale'])->name('wholesale');
Route::post('/wholesale', [PageController::class, 'wholesaleSubmit'])->name('wholesale.submit');
Route::get('/policies/{slug}', [PageController::class, 'policy'])->name('policies.show');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemaps/{file}', [SeoController::class, 'sitemapChunk'])
    ->where('file', 'sitemap-[a-z0-9]+-[0-9]+\.xml')
    ->name('sitemap.chunk');
Route::get('/feeds/facebook-catalog.csv', [SeoController::class, 'facebookCatalog'])->name('feeds.facebook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::post('/account/measurements', [AccountController::class, 'storeMeasurements'])->name('account.measurements.store');
    Route::post('/wishlist/{product:slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

Route::post('/stock-alerts/{product:slug}', [StockAlertController::class, 'store'])->name('stock-alerts.store');

Route::post('/webhooks/pathao', PathaoWebhookController::class)->name('webhooks.pathao');
Route::post('/webhooks/steadfast', SteadfastWebhookController::class)->name('webhooks.steadfast');
