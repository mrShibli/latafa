<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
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
class ManageCheckoutSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $navigationLabel = 'Checkout & payments';

    protected static ?string $title = 'Checkout & payments';

    protected static string|\UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'settings/checkout';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $checkout = Setting::group('checkout');

        $this->form->fill([
            'cod_threshold' => $checkout['cod_threshold'] ?? 10000,
            'checkout_show_payment' => $checkout['checkout_show_payment'] ?? false,
            'pay_cod' => $checkout['pay_cod'] ?? true,
            'pay_bkash' => $checkout['pay_bkash'] ?? true,
            'pay_nagad' => $checkout['pay_nagad'] ?? true,
            'pay_card' => $checkout['pay_card'] ?? true,
            'instruction_cod' => $checkout['instruction_cod'] ?? 'Pay when your parcel arrives.',
            'instruction_bkash' => $checkout['instruction_bkash'] ?? 'Pay via bKash before dispatch. Instructions sent by SMS.',
            'instruction_nagad' => $checkout['instruction_nagad'] ?? 'Pay via Nagad before dispatch. Instructions sent by SMS.',
            'instruction_card' => $checkout['instruction_card'] ?? 'Visa / Mastercard. Confirmation required before packing.',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Checkout')
                ->schema([
                    Placeholder::make('delivery_charges_moved')
                        ->label('Delivery charges')
                        ->content('Delivery charges and delivery times are set under Delivery → Couriers.')
                        ->columnSpanFull(),
                    TextInput::make('cod_threshold')
                        ->label('Cash on delivery limit')
                        ->numeric()
                        ->prefix('BDT')
                        ->helperText('Orders above this need an advance payment.'),
                    Toggle::make('checkout_show_payment')
                        ->label('Show payment methods on checkout')
                        ->helperText('When off, checkout hides payment options and places unpaid COD orders for phone confirmation.'),
                ])
                ->columns(2),
            Section::make('Payment methods')
                ->schema([
                    Toggle::make('pay_cod')->label('Enable COD'),
                    Textarea::make('instruction_cod')->rows(2),
                    Toggle::make('pay_bkash')->label('Enable bKash'),
                    Textarea::make('instruction_bkash')->rows(2),
                    Toggle::make('pay_nagad')->label('Enable Nagad'),
                    Textarea::make('instruction_nagad')->rows(2),
                    Toggle::make('pay_card')->label('Enable Card'),
                    Textarea::make('instruction_card')->rows(2),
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

        Setting::setMany('checkout', [
            'cod_threshold' => (int) ($data['cod_threshold'] ?? 10000),
            'checkout_show_payment' => (bool) ($data['checkout_show_payment'] ?? false),
            'pay_cod' => (bool) ($data['pay_cod'] ?? true),
            'pay_bkash' => (bool) ($data['pay_bkash'] ?? true),
            'pay_nagad' => (bool) ($data['pay_nagad'] ?? true),
            'pay_card' => (bool) ($data['pay_card'] ?? true),
            'instruction_cod' => $data['instruction_cod'] ?? '',
            'instruction_bkash' => $data['instruction_bkash'] ?? '',
            'instruction_nagad' => $data['instruction_nagad'] ?? '',
            'instruction_card' => $data['instruction_card'] ?? '',
        ]);

        Notification::make()->title('Checkout settings saved')->success()->send();
    }
}
