<?php

namespace App\Filament\Pages;

use App\Services\Courier\CourierCredentials;
use App\Services\Courier\CourierManager;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class ManageDeliveryGateways extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Delivery Gateways';

    protected static ?string $title = 'Delivery Gateways';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 85;

    protected static ?string $slug = 'delivery-gateways';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public ?string $pathaoStatus = null;

    public ?string $steadfastStatus = null;

    public ?string $pathaoBalanceText = null;

    public ?string $steadfastBalanceText = null;

    /** @var list<array{id: string, label: string}> */
    public array $pathaoStores = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $this->form->fill(CourierCredentials::formState());
        $this->refreshLiveStats();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Defaults')
                ->schema([
                    Select::make('default_provider')
                        ->label('Default courier')
                        ->options([
                            'pathao' => 'Pathao',
                            'steadfast' => 'Steadfast',
                        ])
                        ->required(),
                    Placeholder::make('webhook_hint')
                        ->label('Webhook endpoints')
                        ->content(new HtmlString(
                            '<code>'.e(url('/webhooks/pathao')).'</code><br><code>'.e(url('/webhooks/steadfast')).'</code>'
                        )),
                ])
                ->columns(2),

            Tabs::make('Gateways')->tabs([
                Tab::make('Pathao')->schema([
                    Toggle::make('pathao_enabled')->label('Enable Pathao'),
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
                        ->content(fn (): string => $this->pathaoStatus ?? 'Save credentials, then Test connection.'),
                    Placeholder::make('pathao_live_balance')
                        ->label('Balance / COD summary')
                        ->content(fn (): string => $this->pathaoBalanceText ?? '—')
                        ->columnSpanFull(),
                ])->columns(2),

                Tab::make('Steadfast')->schema([
                    Toggle::make('steadfast_enabled')->label('Enable Steadfast'),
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
                        ->content(fn (): string => $this->steadfastStatus ?? 'Save credentials, then Test connection.'),
                    Placeholder::make('steadfast_live_balance')
                        ->label('Balance / COD summary')
                        ->content(fn (): string => $this->steadfastBalanceText ?? '—')
                        ->columnSpanFull(),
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
                        ->label('Save gateways')
                        ->submit('save'),
                    Action::make('testPathao')
                        ->label('Test Pathao')
                        ->color('gray')
                        ->action('testPathao'),
                    Action::make('testSteadfast')
                        ->label('Test Steadfast')
                        ->color('gray')
                        ->action('testSteadfast'),
                    Action::make('refreshBalances')
                        ->label('Refresh balances')
                        ->color('gray')
                        ->action('refreshLiveStats'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        CourierCredentials::save($data);
        $this->form->fill(CourierCredentials::formState());

        Notification::make()->title('Delivery gateways saved')->success()->send();
        $this->refreshLiveStats();
    }

    public function testPathao(): void
    {
        // Persist current form first so test uses latest values (except blank secrets)
        $this->saveQuietly();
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

        Notification::make()
            ->title($result->ok ? 'Pathao connected' : 'Pathao connection failed')
            ->body($result->message)
            ->{$result->ok ? 'success' : 'danger'}()
            ->send();

        $this->refreshPathaoBalance();
    }

    public function testSteadfast(): void
    {
        $this->saveQuietly();
        $result = app(CourierManager::class)->gateway('steadfast')->testConnection();
        $this->steadfastStatus = ($result->ok ? 'OK: ' : 'Error: ').$result->message;

        Notification::make()
            ->title($result->ok ? 'Steadfast connected' : 'Steadfast connection failed')
            ->body($result->message)
            ->{$result->ok ? 'success' : 'danger'}()
            ->send();

        $this->refreshSteadfastBalance();
    }

    public function refreshLiveStats(): void
    {
        $this->refreshPathaoBalance();
        $this->refreshSteadfastBalance();
    }

    protected function saveQuietly(): void
    {
        $data = $this->form->getState();
        CourierCredentials::save($data);
        $this->form->fill(CourierCredentials::formState());
    }

    protected function refreshPathaoBalance(): void
    {
        $gateway = app(CourierManager::class)->gateway('pathao');
        if (! $gateway->isConfigured()) {
            $this->pathaoBalanceText = 'Not configured.';
            $this->pathaoStatus ??= 'Disabled or incomplete credentials.';

            return;
        }

        $balance = $gateway->getBalance();
        $meta = $gateway->listMeta();
        $local = $meta['local_cod'] ?? [];

        $parts = [];
        if ($balance->supported && $balance->ok && $balance->balance !== null) {
            $parts[] = 'Wallet: BDT '.number_format($balance->balance, 2);
        } else {
            $parts[] = $balance->message;
        }
        if (is_array($local)) {
            $parts[] = sprintf(
                'Local Pathao COD — assigned: %d, in transit: %d, delivered: %d, open COD: BDT %s',
                (int) ($local['assigned'] ?? 0),
                (int) ($local['in_transit'] ?? 0),
                (int) ($local['delivered'] ?? 0),
                number_format((int) ($local['open_cod_bdt'] ?? 0))
            );
        }

        $this->pathaoBalanceText = implode(' | ', $parts);
        if ($gateway->isEnabled()) {
            $this->pathaoStatus ??= $gateway->isConfigured() ? 'Configured' : 'Incomplete';
        } else {
            $this->pathaoStatus ??= 'Disabled';
        }
    }

    protected function refreshSteadfastBalance(): void
    {
        $gateway = app(CourierManager::class)->gateway('steadfast');
        if (! $gateway->isConfigured()) {
            $this->steadfastBalanceText = 'Not configured.';
            $this->steadfastStatus ??= 'Disabled or incomplete credentials.';

            return;
        }

        $balance = $gateway->getBalance();
        $meta = $gateway->listMeta();
        $local = $meta['local_cod'] ?? [];

        $parts = [];
        if ($balance->ok && $balance->balance !== null) {
            $parts[] = 'Wallet: BDT '.number_format($balance->balance, 2);
        } else {
            $parts[] = $balance->message;
        }
        if (is_array($local)) {
            $parts[] = sprintf(
                'Local Steadfast COD — assigned: %d, in transit: %d, delivered: %d, open COD: BDT %s',
                (int) ($local['assigned'] ?? 0),
                (int) ($local['in_transit'] ?? 0),
                (int) ($local['delivered'] ?? 0),
                number_format((int) ($local['open_cod_bdt'] ?? 0))
            );
        }

        $this->steadfastBalanceText = implode(' | ', $parts);
        if ($gateway->isEnabled()) {
            $this->steadfastStatus ??= $gateway->isConfigured() ? 'Configured' : 'Incomplete';
        } else {
            $this->steadfastStatus ??= 'Disabled';
        }
    }
}
