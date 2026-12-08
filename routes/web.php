<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\Webhooks\CarrybeeWebhookController;
use App\Http\Controllers\Webhooks\PathaoWebhookController;
use App\Http\Controllers\Webhooks\SteadfastWebhookController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/admin/manifest.webmanifest', function () {
    return response(file_get_contents(public_path('pwa/admin/manifest.webmanifest')), 200, [
        'Content-Type' => 'application/manifest+json',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('admin.pwa.manifest');

Route::get('/admin/sw.js', function () {
    return response(file_get_contents(public_path('pwa/admin/sw.js')), 200, [
        'Content-Type' => 'application/javascript; charset=UTF-8',
        'Service-Worker-Allowed' => '/admin',
        'Cache-Control' => 'no-cache',
    ]);
})->name('admin.pwa.sw');

Route::get('/admin/offline.html', function () {
    return response(file_get_contents(public_path('pwa/admin/offline.html')), 200, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'public, max-age=3600',
    ]);
})->name('admin.pwa.offline');

Route::get('/admin/icons/{file}', function (string $file) {
    abort_unless(preg_match('/^(icon|maskable)-\d+\.png$|^apple-touch-icon\.png$/', $file) === 1, 404);
    $path = public_path('pwa/admin/icons/'.$file);
    abort_unless(is_file($path), 404);

    return response(file_get_contents($path), 200, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->name('admin.pwa.icon');

$storefrontNamePrefix = '';
require __DIR__.'/storefront.php';

Route::prefix('bn')->group(function (): void {
    $storefrontNamePrefix = 'bn.';
    require __DIR__.'/storefront.php';
});

Route::middleware('throttle:cart')->group(function () {
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{productId}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{productId}', [CartController::class, 'destroy'])->name('cart.destroy');
});

Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('checkout.store');
Route::post('/checkout/promo', [CheckoutController::class, 'checkPromo'])->middleware('throttle:order-tracking')->name('checkout.promo');
Route::get('/order/success/{order:number}', [OrderController::class, 'success'])->name('orders.success');

Route::get('/track-order', [OrderController::class, 'trackForm'])->name('orders.track');
Route::post('/track-order', [OrderController::class, 'track'])->middleware('throttle:order-tracking')->name('orders.track.submit');

Route::post('/contact', [PageController::class, 'contactSubmit'])->middleware(['throttle:storefront-forms', 'honeypot'])->name('contact.submit');
Route::post('/wholesale', [PageController::class, 'wholesaleSubmit'])->middleware(['throttle:storefront-forms', 'honeypot'])->name('wholesale.submit');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemaps/{file}', [SeoController::class, 'sitemapChunk'])
    ->where('file', 'sitemap-[a-z0-9]+-[0-9]+\.xml')
    ->name('sitemap.chunk');
Route::get('/feeds/facebook-catalog.csv', [SeoController::class, 'facebookCatalog'])->name('feeds.facebook');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:storefront-auth')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:storefront-auth')->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:storefront-forms')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:storefront-auth')->name('password.update');
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::post('/account/addresses/{address}/default', [AccountController::class, 'setDefaultAddress'])->name('account.addresses.default');
    Route::post('/account/measurements', [AccountController::class, 'storeMeasurements'])->name('account.measurements.store');
    Route::post('/wishlist/{product:slug}', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
});

Route::post('/stock-alerts/{product:slug}', [StockAlertController::class, 'store'])->middleware(['throttle:storefront-forms', 'honeypot'])->name('stock-alerts.store');
Route::get('/stock-alerts/unsubscribe/{token}', [StockAlertController::class, 'unsubscribe'])->middleware('throttle:order-tracking')->name('stock-alerts.unsubscribe');
Route::post('/stock-alerts/unsubscribe/{token}', [StockAlertController::class, 'confirmUnsubscribe'])->middleware('throttle:order-tracking')->name('stock-alerts.unsubscribe.confirm');

Route::post('/webhooks/pathao', PathaoWebhookController::class)->name('webhooks.pathao');
Route::post('/webhooks/steadfast', SteadfastWebhookController::class)->name('webhooks.steadfast');
Route::post('/webhooks/carrybee', CarrybeeWebhookController::class)->name('webhooks.carrybee');
