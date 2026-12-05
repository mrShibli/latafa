<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use App\Support\MediaDisk;
use App\Support\MediaStorage;
use Filament\Forms\Components\FileUpload;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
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
        // Shared hosting rewrites into /public, which makes SCRIPT_NAME
        // `/public/index.php` and Laravel generate `/public/...` URLs.
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '') {
            URL::forceRootUrl($appUrl);
        }
        if (str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
        $this->applyMailSettings();
        $this->configureMediaStorage();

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

    /**
     * Sender name and address are editable in admin; SMTP credentials stay in .env.
     */
    protected function applyMailSettings(): void
    {
        try {
            $mail = Setting::group('mail');
        } catch (QueryException) {
            return;
        }

        if (filled($mail['from_address'] ?? null)) {
            config(['mail.from.address' => $mail['from_address']]);
        }
        if (filled($mail['from_name'] ?? null)) {
            config(['mail.from.name' => $mail['from_name']]);
        }
    }

    protected function configureMediaStorage(): void
    {
        Storage::extend('media', fn (Application $app, array $config): MediaDisk => MediaDisk::make($config));

        Storage::extend('r2', fn (Application $app, array $config): FilesystemAdapter => $app->make('filesystem')->createS3Driver(
            MediaStorage::r2DiskConfig(MediaStorage::r2Settings()),
        ));

        FileUpload::configureUsing(fn (FileUpload $upload) => $upload->disk('media')->visibility('public'));
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('storefront-auth', fn (Request $request) => [
            Limit::perMinute(10)->by('auth-ip:'.$request->ip()),
            Limit::perMinute(5)->by('auth-login:'.mb_strtolower((string) ($request->input('login') ?? $request->input('email')))),
        ]);
        RateLimiter::for('storefront-forms', fn (Request $request) => Limit::perMinute(5)->by('forms:'.$request->ip()));
        RateLimiter::for('order-tracking', fn (Request $request) => Limit::perMinute(10)->by('track:'.$request->ip()));
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(60)->by('cart:'.$request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by('checkout:'.$request->ip()));
    }
}
