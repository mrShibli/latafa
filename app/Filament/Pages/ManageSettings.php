<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\ImageUploadHints;
use App\Support\ImageUploadPresets;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class ManageSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'General settings';

    protected static ?string $title = 'General settings';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 9;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $general = Setting::group('general');
        $auth = Setting::group('auth');

        $this->form->fill([
            'brand_name' => $general['brand_name'] ?? 'Latafa',
            'announcement' => $general['announcement'] ?? 'Complimentary atelier consultation on festive orders',
            'announcement_enabled' => $general['announcement_enabled'] ?? true,
            'whatsapp' => $general['whatsapp'] ?? '8801700000000',
            'phone' => $general['phone'] ?? '+880 9611-900000',
            'email' => $general['email'] ?? 'hello@latafa.com',
            'hours' => $general['hours'] ?? 'Sat–Thu · 11:00 AM – 7:00 PM',
            'logo' => $general['logo'] ?? null,
            'favicon' => $general['favicon'] ?? null,
            'instagram' => $general['instagram'] ?? '',
            'facebook' => $general['facebook'] ?? '',
            'maintenance' => $general['maintenance'] ?? false,
            'google_login' => $auth['google_login'] ?? false,
            'facebook_login' => $auth['facebook_login'] ?? false,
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
                    ImageUploadPresets::logo(
                        FileUpload::make('logo')
                            ->directory('brand')
                            ->maxSize(2048),
                    ),
                    ImageUploadPresets::square(
                        FileUpload::make('favicon')
                            ->directory('brand')
                            ->maxSize(1024),
                        ImageUploadHints::favicon(),
                    ),
                    Toggle::make('announcement_enabled'),
                    TextInput::make('announcement')->columnSpanFull(),
                    TextInput::make('whatsapp'),
                    TextInput::make('phone'),
                    TextInput::make('email')->email(),
                    TextInput::make('hours'),
                    TextInput::make('instagram')->url()->nullable(),
                    TextInput::make('facebook')->url()->nullable(),
                    Toggle::make('maintenance'),
                    Placeholder::make('menus_moved')
                        ->hiddenLabel()
                        ->content('Header links, footer columns and the copyright line are edited under Content → Footer and menus.')
                        ->columnSpanFull(),
                ])->columns(2),
                Tab::make('Order messages')->schema([
                    Placeholder::make('email_templates_moved')
                        ->hiddenLabel()
                        ->content(fn (): HtmlString => new HtmlString(
                            'Order email templates and SMTP are managed under '
                            .'<a class="underline" href="'.e(ManageEmailSettings::getUrl()).'">System → Email</a>.'
                        )),
                ]),
                Tab::make('Customer sign-in')->schema([
                    Toggle::make('google_login')->helperText('Requires GOOGLE_CLIENT_ID / SECRET in .env'),
                    Toggle::make('facebook_login')->helperText('Requires FACEBOOK_CLIENT_ID / SECRET in .env'),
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
                    Actions::make([
                        Action::make('save')
                            ->label('Save settings')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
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
            'logo' => media_setting_path($data['logo'] ?? null),
            'favicon' => media_setting_path($data['favicon'] ?? null),
            'instagram' => $data['instagram'] ?? '',
            'facebook' => $data['facebook'] ?? '',
            'maintenance' => (bool) ($data['maintenance'] ?? false),
        ]);

        Setting::setMany('auth', [
            'google_login' => (bool) ($data['google_login'] ?? false),
            'facebook_login' => (bool) ($data['facebook_login'] ?? false),
        ]);

        Notification::make()->title('Settings saved')->success()->send();
    }
}
