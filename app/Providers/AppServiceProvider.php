<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');
    }

    public function boot(): void
    {
        View::composer([
            'layouts.app',
            'layouts.auth',
            'layouts.checkout',
            'partials.seo-head',
            'components.seo.meta',
            'components.announcement-bar',
            'components.footer',
            'components.navbar',
        ], function ($view) {
            $general = Setting::group('general');
            $seo = Setting::group('seo');
            $auth = Setting::group('auth');

            $view->with([
                'navCategories' => Category::query()->active()->where('show_in_nav', true)->orderBy('sort_order')->get(),
                'cartItems' => array_values(session('cart', [])),
                'siteSettings' => $general,
                'seoSettings' => $seo,
                'authSettings' => $auth,
            ]);
        });
    }
}
