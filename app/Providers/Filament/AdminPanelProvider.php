<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageDeliveryGateways;
use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\ManageSitemapTools;
use App\Filament\Widgets\StatsOverview;
use App\Http\Middleware\ResetStoredTablePageSize;
use App\Models\Setting;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Forms\Components\Select;
use Filament\Pages\BasePage;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** @var list<int> */
    public const TABLE_PAGE_SIZES = [10, 20, 50, 100];

    public const DEFAULT_TABLE_PAGE_SIZE = 20;

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->profile(isSimple: false)
            ->multiFactorAuthentication([
                EmailAuthentication::make(),
            ])
            ->brandName(fn (): string => brand_name())
            ->brandLogo(function (): ?string {
                $logo = media_setting_path(Setting::getValue('general', 'logo'));

                return $logo ? media_url($logo) : null;
            })
            ->brandLogoHeight('2.25rem')
            ->favicon(function (): string {
                $favicon = media_setting_path(Setting::getValue('general', 'favicon'));

                return $favicon ? (media_url($favicon) ?: asset('favicon.ico')) : asset('favicon.ico');
            })
            ->spa()
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.admin.pwa-head'))
            ->renderHook(PanelsRenderHook::BODY_END, function (): View {
                return view('filament.admin.pwa-bundle', [
                    'authenticated' => auth()->check(),
                ]);
            })
            ->colors([
                'primary' => Color::hex('#8C6D46'),
                'gray' => Color::Zinc,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
                ManageSettings::class,
                ManageSitemapTools::class,
                ManageDeliveryGateways::class,
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverview::class,
                AccountWidget::class,
            ])
            // Item icons only — Filament forbids group + item icons together.
            ->navigationGroups([
                'Sales',
                'Catalog',
                'Inventory',
                'Customers',
                'Content',
                'Marketing & SEO',
                'Delivery',
                'System',
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                ResetStoredTablePageSize::class,
            ]);
    }

    public function boot(): void
    {
        BasePage::stickyFormActions();

        // Searchable selects load every option on open (scroll + filter), not only after typing.
        Select::configureUsing(fn (Select $select): Select => $select->preload());
        SelectFilter::configureUsing(fn (SelectFilter $filter): SelectFilter => $filter->preload());

        Table::configureUsing(fn (Table $table): Table => $table
            ->stackedOnMobile()
            ->paginated(self::TABLE_PAGE_SIZES)
            ->defaultPaginationPageOption(self::DEFAULT_TABLE_PAGE_SIZE)
            ->extremePaginationLinks());
    }
}
