<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class ManageMetaPixel extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Meta Pixel';

    protected static ?string $title = 'Meta Pixel & catalog';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing & SEO';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'marketing/meta-pixel';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $seo = Setting::group('seo');

        $this->form->fill([
            'pixel_id' => $seo['pixel_id'] ?? '',
            'capi_token' => '',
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
            Section::make('Pixel and Conversions API')
                ->schema([
                    TextInput::make('pixel_id')->label('Meta Pixel ID'),
                    TextInput::make('capi_token')
                        ->label('CAPI access token')
                        ->password()
                        ->revealable(false)
                        ->placeholder(fn (): string => Setting::hasSecret('seo', 'capi_token') ? 'Saved — leave blank to keep' : 'Not set')
                        ->helperText('Stored encrypted. Leave blank to keep the saved token.'),
                    TextInput::make('capi_test_code')->label('CAPI test event code'),
                ])
                ->columns(3),
            Section::make('Catalog feed')
                ->schema([
                    Toggle::make('catalog_feed_enabled')
                        ->label('Enable Facebook catalog feed')
                        ->helperText('Feed URL: '.url('/feeds/facebook-catalog.csv')),
                ]),
            Section::make('Meta boost checklist')
                ->schema([
                    Toggle::make('boost_domain_verified')->label('Domain verified in Meta'),
                    Toggle::make('boost_pixel_installed')->label('Pixel installed & firing'),
                    Toggle::make('boost_catalog_connected')->label('Catalog feed connected'),
                    Toggle::make('boost_capi_tested')->label('CAPI test event received'),
                ])
                ->columns(2),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::setMany('seo', [
            'pixel_id' => $data['pixel_id'] ?? '',
            'capi_test_code' => $data['capi_test_code'] ?? '',
            'catalog_feed_enabled' => (bool) ($data['catalog_feed_enabled'] ?? true),
            'boost_domain_verified' => (bool) ($data['boost_domain_verified'] ?? false),
            'boost_pixel_installed' => (bool) ($data['boost_pixel_installed'] ?? false),
            'boost_catalog_connected' => (bool) ($data['boost_catalog_connected'] ?? false),
            'boost_capi_tested' => (bool) ($data['boost_capi_tested'] ?? false),
        ]);

        Setting::setSecret('seo', 'capi_token', $data['capi_token'] ?? null);

        $this->form->fill([...$data, 'capi_token' => '']);

        Notification::make()->title('Meta settings saved')->success()->send();
    }
}
