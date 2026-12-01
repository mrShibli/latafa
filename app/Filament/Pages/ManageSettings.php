<?php

namespace App\Filament\Pages;

use App\Http\Controllers\SeoController;
use App\Models\Setting;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $general = Setting::group('general');
        $checkout = Setting::group('checkout');
        $notifications = Setting::group('notifications');
        $auth = Setting::group('auth');
        $seo = Setting::group('seo');

        $this->form->fill([
            'brand_name' => $general['brand_name'] ?? 'Latafa',
            'announcement' => $general['announcement'] ?? 'Complimentary atelier consultation on festive orders',
            'announcement_enabled' => $general['announcement_enabled'] ?? true,
            'whatsapp' => $general['whatsapp'] ?? '8801700000000',
            'phone' => $general['phone'] ?? '+880 9611-900000',
            'email' => $general['email'] ?? 'hello@latafa.com',
            'hours' => $general['hours'] ?? 'Sat–Thu · 11:00 AM – 7:00 PM',
            'copyright' => $general['copyright'] ?? ('© '.date('Y').' Latafa. All rights reserved.'),
            'logo' => $general['logo'] ?? null,
            'favicon' => $general['favicon'] ?? null,
            'instagram' => $general['instagram'] ?? '',
            'facebook' => $general['facebook'] ?? '',
            'menus' => $general['menus'] ?? [
                ['label' => 'Size Guide', 'url' => '/size-guide', 'location' => 'footer'],
                ['label' => 'Track Order', 'url' => '/track-order', 'location' => 'footer'],
                ['label' => 'About', 'url' => '/about', 'location' => 'footer'],
                ['label' => 'Contact', 'url' => '/contact', 'location' => 'footer'],
            ],
            'maintenance' => $general['maintenance'] ?? false,
            'dhaka_fee' => $checkout['dhaka_fee'] ?? 80,
            'outside_fee' => $checkout['outside_fee'] ?? 150,
            'cod_threshold' => $checkout['cod_threshold'] ?? 10000,
            'sla_dhaka' => $checkout['sla_dhaka'] ?? '2–3 days within Dhaka Metro',
            'sla_outside' => $checkout['sla_outside'] ?? '3–5 days nationwide',
            'pay_cod' => $checkout['pay_cod'] ?? true,
            'pay_bkash' => $checkout['pay_bkash'] ?? true,
            'pay_nagad' => $checkout['pay_nagad'] ?? true,
            'pay_card' => $checkout['pay_card'] ?? true,
            'instruction_cod' => $checkout['instruction_cod'] ?? 'Pay when your parcel arrives.',
            'instruction_bkash' => $checkout['instruction_bkash'] ?? 'Pay via bKash before dispatch. Instructions sent by SMS.',
            'instruction_nagad' => $checkout['instruction_nagad'] ?? 'Pay via Nagad before dispatch. Instructions sent by SMS.',
            'instruction_card' => $checkout['instruction_card'] ?? 'Visa / Mastercard. Confirmation required before packing.',
            'notify_order_placed' => $notifications['notify_order_placed'] ?? 'Your Latafa order {{order_number}} has been received.',
            'notify_shipped' => $notifications['notify_shipped'] ?? 'Your order {{order_number}} is on the way.',
            'notify_delivered' => $notifications['notify_delivered'] ?? 'Your order {{order_number}} was delivered. Thank you.',
            'notify_cancelled' => $notifications['notify_cancelled'] ?? 'Your order {{order_number}} was cancelled.',
            'google_login' => $auth['google_login'] ?? false,
            'facebook_login' => $auth['facebook_login'] ?? false,
            'default_og' => $seo['default_og'] ?? null,
            'head_scripts' => $seo['head_scripts'] ?? '',
            'body_scripts' => $seo['body_scripts'] ?? '',
            'robots' => $seo['robots'] ?? SeoController::defaultRobots(),
            'google_site_verification' => $seo['google_site_verification'] ?? '',
            'bing_site_verification' => $seo['bing_site_verification'] ?? '',
            'pixel_id' => $seo['pixel_id'] ?? '',
            'capi_token' => $seo['capi_token'] ?? '',
            'capi_test_code' => $seo['capi_test_code'] ?? '',
            'catalog_feed_enabled' => $seo['catalog_feed_enabled'] ?? true,
            'boost_domain_verified' => $seo['boost_domain_verified'] ?? false,
            'boost_pixel_installed' => $seo['boost_pixel_installed'] ?? false,
            'boost_catalog_connected' => $seo['boost_catalog_connected'] ?? false,
            'boost_capi_tested' => $seo['boost_capi_tested'] ?? false,
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Settings')->tabs([
                Tab::make('General')->schema([
                    TextInput::make('brand_name'),
                    FileUpload::make('logo')->image()->directory('brand'),
                    FileUpload::make('favicon')->image()->directory('brand'),
                    Toggle::make('announcement_enabled'),
                    TextInput::make('announcement')->columnSpanFull(),
                    TextInput::make('whatsapp'),
                    TextInput::make('phone'),
                    TextInput::make('email')->email(),
                    TextInput::make('hours'),
                    TextInput::make('instagram')->url()->nullable(),
                    TextInput::make('facebook')->url()->nullable(),
                    TextInput::make('copyright')->columnSpanFull(),
                    Toggle::make('maintenance'),
                    Repeater::make('menus')
                        ->schema([
                            TextInput::make('label')->required(),
                            TextInput::make('url')->required(),
                            Select::make('location')->options([
                                'header' => 'Header',
                                'footer' => 'Footer',
                            ])->default('footer'),
                        ])
                        ->columns(3)
                        ->columnSpanFull(),
                ])->columns(2),
                Tab::make('Checkout')->schema([
                    TextInput::make('dhaka_fee')->numeric()->prefix('BDT'),
                    TextInput::make('outside_fee')->numeric()->prefix('BDT'),
                    TextInput::make('cod_threshold')->numeric()->prefix('BDT'),
                    TextInput::make('sla_dhaka'),
                    TextInput::make('sla_outside'),
                    Toggle::make('pay_cod')->label('Enable COD'),
                    Textarea::make('instruction_cod')->rows(2),
                    Toggle::make('pay_bkash')->label('Enable bKash'),
                    Textarea::make('instruction_bkash')->rows(2),
                    Toggle::make('pay_nagad')->label('Enable Nagad'),
                    Textarea::make('instruction_nagad')->rows(2),
                    Toggle::make('pay_card')->label('Enable Card'),
                    Textarea::make('instruction_card')->rows(2),
                ])->columns(2),
                Tab::make('Notifications')->schema([
                    Textarea::make('notify_order_placed')->rows(3)->columnSpanFull(),
                    Textarea::make('notify_shipped')->rows(3)->columnSpanFull(),
                    Textarea::make('notify_delivered')->rows(3)->columnSpanFull(),
                    Textarea::make('notify_cancelled')->rows(3)->columnSpanFull(),
                ]),
                Tab::make('Auth')->schema([
                    Toggle::make('google_login')->helperText('Requires GOOGLE_CLIENT_ID / SECRET in .env'),
                    Toggle::make('facebook_login')->helperText('Requires FACEBOOK_CLIENT_ID / SECRET in .env'),
                ])->columns(2),
                Tab::make('SEO & Ads')->schema([
                    FileUpload::make('default_og')
                        ->image()
                        ->directory('seo')
                        ->helperText('Fallback Open Graph image when a page has no custom image.'),
                    TextInput::make('google_site_verification')
                        ->label('Google site verification')
                        ->helperText('Content value from Google Search Console meta tag.'),
                    TextInput::make('bing_site_verification')
                        ->label('Bing site verification')
                        ->helperText('Content value from Bing Webmaster Tools meta tag.'),
                    Textarea::make('head_scripts')
                        ->rows(4)
                        ->columnSpanFull()
                        ->helperText('Scripts injected before </head> — GTM, GA4, or other verification snippets.'),
                    Textarea::make('body_scripts')
                        ->rows(4)
                        ->columnSpanFull()
                        ->helperText('Scripts injected before </body> — GTM noscript, chat widgets, etc.'),
                    Textarea::make('robots')
                        ->rows(8)
                        ->columnSpanFull()
                        ->helperText('Served at /robots.txt. Include Disallow rules for private paths and an absolute Sitemap URL.'),
                    TextInput::make('pixel_id')->label('Meta Pixel ID'),
                    TextInput::make('capi_token')->label('CAPI access token')->password(),
                    TextInput::make('capi_test_code'),
                    Toggle::make('catalog_feed_enabled')->label('Enable Facebook catalog feed')
                        ->helperText('Feed URL: '.url('/feeds/facebook-catalog.csv')),
                    Section::make('Meta boost checklist')->schema([
                        Toggle::make('boost_domain_verified')->label('Domain verified in Meta'),
                        Toggle::make('boost_pixel_installed')->label('Pixel installed & firing'),
                        Toggle::make('boost_catalog_connected')->label('Catalog feed connected'),
                        Toggle::make('boost_capi_tested')->label('CAPI test event received'),
                    ])->columns(2)->columnSpanFull(),
                ])->columns(2),
            ])->columnSpanFull(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Action::make('save')
                        ->label('Save settings')
                        ->submit('save'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::setMany('general', [
            'brand_name' => $data['brand_name'] ?? 'Latafa',
            'announcement' => $data['announcement'] ?? '',
            'announcement_enabled' => (bool) ($data['announcement_enabled'] ?? false),
            'whatsapp' => $data['whatsapp'] ?? '',
            'phone' => $data['phone'] ?? '',
            'email' => $data['email'] ?? '',
            'hours' => $data['hours'] ?? '',
            'copyright' => $data['copyright'] ?? '',
            'logo' => $data['logo'] ?? null,
            'favicon' => $data['favicon'] ?? null,
            'instagram' => $data['instagram'] ?? '',
            'facebook' => $data['facebook'] ?? '',
            'menus' => $data['menus'] ?? [],
            'maintenance' => (bool) ($data['maintenance'] ?? false),
        ]);

        Setting::setMany('checkout', [
            'dhaka_fee' => (int) ($data['dhaka_fee'] ?? 80),
            'outside_fee' => (int) ($data['outside_fee'] ?? 150),
            'cod_threshold' => (int) ($data['cod_threshold'] ?? 10000),
            'sla_dhaka' => $data['sla_dhaka'] ?? '',
            'sla_outside' => $data['sla_outside'] ?? '',
            'pay_cod' => (bool) ($data['pay_cod'] ?? true),
            'pay_bkash' => (bool) ($data['pay_bkash'] ?? true),
            'pay_nagad' => (bool) ($data['pay_nagad'] ?? true),
            'pay_card' => (bool) ($data['pay_card'] ?? true),
            'instruction_cod' => $data['instruction_cod'] ?? '',
            'instruction_bkash' => $data['instruction_bkash'] ?? '',
            'instruction_nagad' => $data['instruction_nagad'] ?? '',
            'instruction_card' => $data['instruction_card'] ?? '',
        ]);

        Setting::setMany('notifications', [
            'notify_order_placed' => $data['notify_order_placed'] ?? '',
            'notify_shipped' => $data['notify_shipped'] ?? '',
            'notify_delivered' => $data['notify_delivered'] ?? '',
            'notify_cancelled' => $data['notify_cancelled'] ?? '',
        ]);

        Setting::setMany('auth', [
            'google_login' => (bool) ($data['google_login'] ?? false),
            'facebook_login' => (bool) ($data['facebook_login'] ?? false),
        ]);

        Setting::setMany('seo', [
            'default_og' => $data['default_og'] ?? null,
            'head_scripts' => $data['head_scripts'] ?? '',
            'body_scripts' => $data['body_scripts'] ?? '',
            'robots' => $data['robots'] ?? '',
            'google_site_verification' => $data['google_site_verification'] ?? '',
            'bing_site_verification' => $data['bing_site_verification'] ?? '',
            'pixel_id' => $data['pixel_id'] ?? '',
            'capi_token' => $data['capi_token'] ?? '',
            'capi_test_code' => $data['capi_test_code'] ?? '',
            'catalog_feed_enabled' => (bool) ($data['catalog_feed_enabled'] ?? true),
            'boost_domain_verified' => (bool) ($data['boost_domain_verified'] ?? false),
            'boost_pixel_installed' => (bool) ($data['boost_pixel_installed'] ?? false),
            'boost_catalog_connected' => (bool) ($data['boost_catalog_connected'] ?? false),
            'boost_capi_tested' => (bool) ($data['boost_capi_tested'] ?? false),
        ]);

        Notification::make()->title('Settings saved')->success()->send();
    }
}
