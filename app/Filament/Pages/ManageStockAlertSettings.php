<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Setting;
use App\Services\StockAlertNotifier;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class ManageStockAlertSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelopeOpen;

    protected static ?string $navigationLabel = 'Alert templates';

    protected static ?string $title = 'Stock alert settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'inventory/alert-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageCatalog();
    }

    public function mount(): void
    {
        $notifier = app(StockAlertNotifier::class);
        $state = ['mode' => $notifier->mode()];

        foreach (array_keys(StockAlertNotifier::DEFAULT_TEMPLATES) as $key) {
            foreach (['en', 'bn'] as $locale) {
                $state["{$key}_{$locale}"] = $notifier->template($key, $locale);
            }
        }

        $this->form->fill($state);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('When a product comes back in stock')
                ->schema([
                    Radio::make('mode')
                        ->hiddenLabel()
                        ->options([
                            StockAlertNotifier::MODE_AUTOMATIC => 'Automatic: email every waiting customer straight away. Phone-only customers move to "Ready to notify".',
                            StockAlertNotifier::MODE_MANUAL => 'Manual: nothing is sent. Everyone moves to "Ready to notify" for staff to send.',
                        ])
                        ->required(),
                ]),
            Section::make('Templates')
                ->description('Placeholders: '.implode('  ', StockAlertNotifier::PLACEHOLDERS).'. Customers get the language they used on the site.')
                ->schema([
                    Tabs::make('languages')->tabs([
                        $this->languageTab('bn', 'বাংলা'),
                        $this->languageTab('en', 'English'),
                    ]),
                ]),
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
                        Action::make('save')->label('Save')->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $values = ['mode' => $data['mode']];
        foreach (array_keys(StockAlertNotifier::DEFAULT_TEMPLATES) as $key) {
            foreach (['en', 'bn'] as $locale) {
                $values["{$key}_{$locale}"] = (string) ($data["{$key}_{$locale}"] ?? '');
            }
        }

        Setting::setMany('stock_alerts', $values);

        Notification::make()->title('Stock alert settings saved')->success()->send();
    }

    protected function languageTab(string $locale, string $label): Tab
    {
        $preview = fn (string $key): \Closure => fn (callable $get): string => app(StockAlertNotifier::class)->fill(
            (string) $get("{$key}_{$locale}"),
            Product::query()->published()->orderBy('id')->first(),
            $locale === 'en' ? 'Ayesha' : 'আয়েশা',
            $locale,
        );

        return Tab::make($label)->schema([
            Grid::make(2)->schema([
                TextInput::make("email_subject_{$locale}")->label('Email subject')->required()->live(debounce: 500),
                Text::make($preview('email_subject'))->extraAttributes(['class' => 'self-end text-sm']),
                Textarea::make("email_body_{$locale}")->label('Email body')->rows(7)->required()->live(debounce: 500),
                Text::make($preview('email_body'))->extraAttributes(['class' => 'whitespace-pre-line text-sm']),
                Textarea::make("whatsapp_{$locale}")->label('WhatsApp message')->rows(4)->required()->live(debounce: 500),
                Text::make($preview('whatsapp'))->extraAttributes(['class' => 'whitespace-pre-line text-sm']),
            ]),
        ]);
    }
}
