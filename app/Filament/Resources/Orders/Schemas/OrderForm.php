<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Support\BangladeshDistricts;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Customer')
                ->schema([
                    TextInput::make('number')
                        ->label('Order #')
                        ->disabled()
                        ->dehydrated()
                        ->helperText('Auto-generated on create if left empty.'),
                    TextInput::make('customer_name')->required(),
                    TextInput::make('phone')->required(),
                    TextInput::make('email')->email(),
                    Select::make('district')
                        ->options(collect(BangladeshDistricts::all())->flatMap(fn ($items) => $items)->mapWithKeys(fn ($d) => [$d => $d])->all())
                        ->searchable()
                        ->required(),
                    Textarea::make('address')->rows(3)->required()->columnSpanFull(),
                    Textarea::make('delivery_note')->rows(2)->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Fulfilment')
                ->schema([
                    Select::make('status')
                        ->options(OrdersTable::statusOptions())
                        ->required()
                        ->default('pending_confirmation'),
                    TextInput::make('courier_name'),
                    TextInput::make('courier_tracking_number'),
                    TextInput::make('courier_tracking_url')->url(),
                    Textarea::make('staff_notes')->rows(3)->columnSpanFull(),
                ])
                ->columns(2)
                ->collapsed(),

            Section::make('Courier gateway')
                ->description('Filled automatically when you assign Pathao or Steadfast from the orders table.')
                ->schema([
                    TextInput::make('courier_provider')->label('Provider')->disabled()->dehydrated(false),
                    TextInput::make('consignment_id')->label('Consignment ID')->disabled()->dehydrated(false),
                    TextInput::make('courier_status')->label('Courier status')->disabled()->dehydrated(false),
                    TextInput::make('delivery_fee_bdt')->label('Delivery fee')->prefix('BDT')->disabled()->dehydrated(false),
                ])
                ->columns(2)
                ->collapsed()
                ->visibleOn('edit'),

            Section::make('Payment & advance')
                ->description('Track how much the client paid upfront and what remains due.')
                ->schema([
                    Select::make('payment_method')->options([
                        'cod' => 'COD',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'card' => 'Card',
                    ])->default('cod')->required(),
                    Select::make('payment_status')->options([
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partial',
                        'paid' => 'Paid',
                        'refunded' => 'Refunded',
                    ])->default('unpaid')->required(),
                    TextInput::make('payment_reference'),
                    TextInput::make('subtotal_bdt')
                        ->label('Subtotal')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $get, callable $set) => self::recalcTotal($get, $set)),
                    TextInput::make('shipping_bdt')
                        ->label('Shipping')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $get, callable $set) => self::recalcTotal($get, $set)),
                    TextInput::make('discount_bdt')
                        ->label('Discount')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $get, callable $set) => self::recalcTotal($get, $set)),
                    TextInput::make('total_bdt')
                        ->label('Total')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, callable $get, callable $set): void {
                            self::recalcDue($get, $set);
                            self::syncPaymentStatus($get, $set);
                        }),
                    TextInput::make('advance_bdt')
                        ->label('Advance paid')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->minValue(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, callable $get, callable $set): void {
                            self::recalcDue($get, $set);
                            self::syncPaymentStatus($get, $set);
                        })
                        ->helperText('How much the client has already paid against the total.'),
                    TextInput::make('due_preview')
                        ->label('Due balance')
                        ->prefix('BDT')
                        ->disabled()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (TextInput $component, callable $get): void {
                            $component->state(max(0, (int) $get('total_bdt') - (int) $get('advance_bdt')));
                        }),
                ])
                ->columns(2),
        ]);
    }

    protected static function recalcTotal(callable $get, callable $set): void
    {
        $total = max(
            0,
            (int) $get('subtotal_bdt') + (int) $get('shipping_bdt') - (int) $get('discount_bdt')
        );
        $set('total_bdt', $total);
        self::recalcDue($get, $set);
        self::syncPaymentStatus($get, $set);
    }

    protected static function recalcDue(callable $get, callable $set): void
    {
        $set('due_preview', max(0, (int) $get('total_bdt') - (int) $get('advance_bdt')));
    }

    protected static function syncPaymentStatus(callable $get, callable $set): void
    {
        if ($get('payment_status') === 'refunded') {
            return;
        }

        $advance = (int) $get('advance_bdt');
        $total = (int) $get('total_bdt');

        if ($total > 0 && $advance >= $total) {
            $set('payment_status', 'paid');
        } elseif ($advance > 0) {
            $set('payment_status', 'partial');
        } else {
            $set('payment_status', 'unpaid');
        }
    }
}
