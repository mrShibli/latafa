<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\CourierStatusCards;
use App\Models\Setting;
use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use App\Services\DeliveryReport;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class ManageDeliveryGateways extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Couriers & charges';

    protected static ?string $title = 'Delivery';

    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'delivery-gateways';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public ?string $pathaoStatus = null;

    public ?string $steadfastStatus = null;

    public ?string $carrybeeStatus = null;

    /** @var list<array{id: string, label: string}> */
    public array $pathaoStores = [];

    /** @var list<array{id: string, label: string}> */
    public array $carrybeeStores = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $this->form->fill([...CourierCredentials::formState(), ...self::chargeState()]);
    }

    /**
     * @return array<string, int|string>
     */
    protected static function chargeState(): array
    {
        $checkout = Setting::group('checkout');

        return [
            'dhaka_fee' => (int) ($checkout['dhaka_fee'] ?? 80),
            'outside_fee' => (int) ($checkout['outside_fee'] ?? 150),
            'free_delivery_over' => (int) ($checkout['free_delivery_over'] ?? 0),
            'sla_dhaka' => (string) ($checkout['sla_dhaka'] ?? '2–3 days within Dhaka Metro'),
            'sla_outside' => (string) ($checkout['sla_outside'] ?? '3–5 days nationwide'),
            'low_wallet_bdt' => DeliveryReport::lowWalletThreshold(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [CourierStatusCards::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('deliveryReport')
                ->label('Delivery & COD report')
                ->icon('heroicon-o-banknotes')
                ->color('gray')
                ->url(DeliveryCostReport::getUrl()),
            ActionGroup::make([
                Action::make('testPathao')
                    ->label('Test Pathao')
                    ->icon('heroicon-o-signal')
                    ->action('testPathao'),
                Action::make('testSteadfast')
                    ->label('Test Steadfast')
                    ->icon('heroicon-o-signal')
                    ->action('testSteadfast'),
                Action::make('testCarrybee')
                    ->label('Test Carrybee')
                    ->icon('heroicon-o-signal')
                    ->action('testCarrybee'),
                Action::make('refreshBalances')
                    ->label('Refresh wallet balances')
                    ->icon('heroicon-o-arrow-path')
                    ->action('refreshBalances'),
                Action::make('syncParcels')
                    ->label('Update parcel statuses now')
                    ->icon('heroicon-o-truck')
                    ->requiresConfirmation()
                    ->modalDescription('Asks each courier for the latest status of every parcel still on the way. This also runs by itself every 30 minutes.')
                    ->action('syncParcels'),
            ])
                ->label('Check couriers')
                ->icon('heroicon-m-chevron-down')
                ->button()
                ->color('gray'),
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer delivery charges')
                ->description('What customers pay at checkout. Changes apply to new orders only.')
                ->schema([
                    TextInput::make('dhaka_fee')
                        ->label('Inside Dhaka Metro')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('BDT')
                        ->required(),
                    TextInput::make('outside_fee')
                        ->label('Outside Dhaka')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('BDT')
                        ->required(),
                    TextInput::make('free_delivery_over')
                        ->label('Free delivery from')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('BDT')
                        ->helperText('Order subtotal that makes delivery free. 0 turns this off.'),
                    TextInput::make('sla_dhaka')->label('Delivery time inside Dhaka'),
                    TextInput::make('sla_outside')->label('Delivery time outside Dhaka'),
                ])
                ->columns(3),

            Section::make('Courier defaults')
                ->schema([
                    Select::make('default_provider')
                        ->label('Default courier')
                        ->options([
                            'pathao' => 'Pathao',
                            'steadfast' => 'Steadfast',
                            'carrybee' => 'Carrybee',
                        ])
                        ->helperText('Pre-selected when confirming or assigning an order. All enabled couriers can be used at the same time.')
                        ->required(),
                    TextInput::make('low_wallet_bdt')
                        ->label('Warn when wallet is below')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('BDT'),
                    Placeholder::make('webhook_hint')
                        ->label('Webhook endpoints')
                        ->content(new HtmlString(
                            '<code>'.e(url('/webhooks/pathao')).'</code><br>'
                            .'<code>'.e(url('/webhooks/steadfast')).'</code><br>'
                            .'<code>'.e(url('/webhooks/carrybee')).'</code>'
                        ))
                        ->helperText('Webhooks are rejected until a webhook secret is saved for that courier.')
                        ->columnSpanFull(),
                ])
                ->columns(2),

            Tabs::make('Gateways')->tabs([
                Tab::make('Pathao')->schema([
                    Toggle::make('pathao_enabled')->label('Use Pathao'),
                    Select::make('pathao_environment')
                        ->label('Environment')
                        ->options([
                            'sandbox' => 'Sandbox',
                            'live' => 'Live',
                        ])
                        ->required(),
                    TextInput::make('pathao_client_id')->label('Client ID'),
                    TextInput::make('pathao_client_secret')
                        ->label('Client Secret')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['pathao_client_secret_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    TextInput::make('pathao_username')->label('Merchant email')->email(),
                    TextInput::make('pathao_password')
                        ->label('Password')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['pathao_password_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    TextInput::make('pathao_store_id')
                        ->label('Store ID')
                        ->helperText('Use Test connection to load stores, then paste the store_id.'),
                    TextInput::make('pathao_default_weight')
                        ->label('Default weight (kg)')
                        ->numeric()
                        ->minValue(0.5)
                        ->maxValue(10)
                        ->step(0.1),
                    Select::make('pathao_delivery_type')
                        ->label('Delivery type')
                        ->options([
                            48 => 'Normal (48)',
                            12 => 'On-demand (12)',
                        ]),
                    TextInput::make('pathao_balance_path')
                        ->label('Balance API path (optional)')
                        ->helperText('Only if Pathao gave you a wallet endpoint, e.g. /aladdin/api/v1/...'),
                    TextInput::make('pathao_webhook_secret')
                        ->label('Webhook secret')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['pathao_webhook_secret_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Optional shared secret for /webhooks/pathao'),
                    Placeholder::make('pathao_live_status')
                        ->label('Status')
                        ->content(fn (): string => $this->pathaoStatus ?? 'Save credentials, then press Test Pathao.'),
                ])->columns(2),

                Tab::make('Steadfast')->schema([
                    Toggle::make('steadfast_enabled')->label('Use Steadfast'),
                    TextInput::make('steadfast_api_key')
                        ->label('API Key')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['steadfast_api_key_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    TextInput::make('steadfast_secret_key')
                        ->label('Secret Key')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['steadfast_secret_key_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    Select::make('steadfast_delivery_type')
                        ->label('Delivery type')
                        ->options([
                            0 => 'Home delivery',
                            1 => 'Point / hub',
                        ]),
                    TextInput::make('steadfast_webhook_secret')
                        ->label('Webhook secret')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['steadfast_webhook_secret_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Optional shared secret for /webhooks/steadfast'),
                    Placeholder::make('steadfast_live_status')
                        ->label('Status')
                        ->content(fn (): string => $this->steadfastStatus ?? 'Save credentials, then press Test Steadfast.'),
                ])->columns(2),

                Tab::make('Carrybee')->schema([
                    Toggle::make('carrybee_enabled')->label('Use Carrybee'),
                    Select::make('carrybee_environment')
                        ->label('Environment')
                        ->options([
                            'sandbox' => 'Sandbox (sandbox.carrybee.com)',
                            'live' => 'Live (developers.carrybee.com)',
                        ])
                        ->required(),
                    TextInput::make('carrybee_client_id')->label('Client ID'),
                    TextInput::make('carrybee_client_secret')
                        ->label('Client Secret')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['carrybee_client_secret_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    TextInput::make('carrybee_client_context')
                        ->label('Client Context')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['carrybee_client_context_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Not set yet.'),
                    TextInput::make('carrybee_store_id')
                        ->label('Store ID')
                        ->helperText('Required when dispatching orders. Use Test Carrybee to list stores, or paste your store_id.'),
                    TextInput::make('carrybee_default_weight_grams')
                        ->label('Default weight (grams)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(25000)
                        ->helperText('Carrybee expects 1–25000 grams (500 = 0.5 kg).'),
                    Select::make('carrybee_delivery_type')
                        ->label('Delivery type')
                        ->options([
                            1 => 'Normal (1)',
                            2 => 'Express (2)',
                        ]),
                    Select::make('carrybee_product_type')
                        ->label('Product type')
                        ->options([
                            1 => 'Parcel (1)',
                            2 => 'Book (2)',
                            3 => 'Document (3)',
                        ]),
                    TextInput::make('carrybee_webhook_secret')
                        ->label('Webhook secret')
                        ->password()
                        ->revealable()
                        ->helperText(fn (): string => ($this->data['carrybee_webhook_secret_set'] ?? false)
                            ? 'Saved (leave blank to keep).'
                            : 'Optional shared secret for /webhooks/carrybee'),
                    Placeholder::make('carrybee_live_status')
                        ->label('Status')
                        ->content(fn (): string => $this->carrybeeStatus ?? 'Save credentials, then press Test Carrybee.'),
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
                            ->label('Save delivery settings')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $this->persist();

        Notification::make()->title('Delivery settings saved')->success()->send();
        $this->dispatch('courier-cards-refresh');
    }

    public function testPathao(): void
    {
        $this->persist();
        $result = app(CourierManager::class)->gateway('pathao')->testConnection();
        $this->pathaoStatus = ($result->ok ? 'OK: ' : 'Error: ').$result->message;

        if ($result->ok && isset($result->meta['stores']) && is_array($result->meta['stores'])) {
            $this->pathaoStores = collect($result->meta['stores'])->map(function ($store) {
                $id = (string) (data_get($store, 'store_id') ?? data_get($store, 'id') ?? '');
                $name = (string) (data_get($store, 'store_name') ?? data_get($store, 'name') ?? $id);

                return ['id' => $id, 'label' => $name.' ('.$id.')'];
            })->filter(fn ($row) => $row['id'] !== '')->values()->all();

            if ($this->pathaoStores !== []) {
                $this->pathaoStatus .= ' Stores: '.collect($this->pathaoStores)->pluck('label')->join(', ');
            }
        }

        $this->notifyConnection('Pathao', $result->ok, $result->message);
    }

    public function testSteadfast(): void
    {
        $this->persist();
        $result = app(CourierManager::class)->gateway('steadfast')->testConnection();
        $this->steadfastStatus = ($result->ok ? 'OK: ' : 'Error: ').$result->message;

        $this->notifyConnection('Steadfast', $result->ok, $result->message);
    }

    public function testCarrybee(): void
    {
        $this->persist();
        $result = app(CourierManager::class)->gateway('carrybee')->testConnection();
        $this->carrybeeStatus = ($result->ok ? 'OK: ' : 'Error: ').$result->message;

        if ($result->ok && isset($result->meta['stores']) && is_array($result->meta['stores'])) {
            $this->carrybeeStores = collect($result->meta['stores'])->map(function ($store) {
                $id = (string) (data_get($store, 'store_id') ?? data_get($store, 'id') ?? '');
                $name = (string) (data_get($store, 'store_name') ?? data_get($store, 'name') ?? $id);

                return ['id' => $id, 'label' => $name.' ('.$id.')'];
            })->filter(fn ($row) => $row['id'] !== '')->values()->all();

            if ($this->carrybeeStores !== []) {
                $this->carrybeeStatus .= ' Stores: '.collect($this->carrybeeStores)->pluck('label')->join(', ');
            }
        }

        $this->notifyConnection('Carrybee', $result->ok, $result->message);
    }

    public function refreshBalances(): void
    {
        $this->dispatch('courier-cards-refresh');
        Notification::make()->title('Wallet balances refreshed')->success()->send();
    }

    public function syncParcels(): void
    {
        $stats = app(DeliveryReport::class)->syncOpenParcels();
        $this->dispatch('courier-cards-refresh');

        Notification::make()
            ->title('Parcel statuses updated')
            ->body(sprintf('Checked %d parcels: %d changed status, %d could not be checked.', $stats['checked'], $stats['updated'], $stats['failed']))
            ->{$stats['failed'] > 0 ? 'warning' : 'success'}()
            ->send();
    }

    protected function persist(): void
    {
        $data = $this->form->getState();
        CourierCredentials::save($data);
        Setting::setMany('checkout', [
            'dhaka_fee' => (int) $data['dhaka_fee'],
            'outside_fee' => (int) $data['outside_fee'],
            'free_delivery_over' => (int) ($data['free_delivery_over'] ?? 0),
            'sla_dhaka' => (string) ($data['sla_dhaka'] ?? ''),
            'sla_outside' => (string) ($data['sla_outside'] ?? ''),
        ]);
        Setting::setValue('delivery', 'low_wallet_bdt', (int) ($data['low_wallet_bdt'] ?? DeliveryReport::DEFAULT_LOW_WALLET_BDT));
        Cache::forget('courier.wallet.pathao');
        Cache::forget('courier.wallet.steadfast');
        Cache::forget('courier.wallet.carrybee');

        $this->form->fill([...CourierCredentials::formState(), ...self::chargeState()]);
    }

    protected function notifyConnection(string $courier, bool $ok, string $message): void
    {
        Notification::make()
            ->title($ok ? "{$courier} connected" : "{$courier} connection failed")
            ->body($message)
            ->{$ok ? 'success' : 'danger'}()
            ->send();
    }
}
