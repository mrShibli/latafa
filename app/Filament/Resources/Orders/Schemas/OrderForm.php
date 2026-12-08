<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\Courier\CourierManager;
use App\Support\BangladeshDistricts;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                            if (! filled($state)) {
                                return;
                            }
                            $district = (string) $state;
                            $set('is_dhaka_metro', BangladeshDistricts::isDhakaMetro($district));
                            $set('shipping_bdt', BangladeshDistricts::shippingFee($district, (int) $get('subtotal_bdt')));
                            self::recalcTotal($get, $set);
                        }),
                    Hidden::make('is_dhaka_metro')->dehydrated(),
                    Textarea::make('address')->rows(3)->required()->columnSpanFull(),
                    Textarea::make('delivery_note')->rows(2)->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Products')
                ->description('Select products for this order. Subtotal updates from the lines below.')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->hiddenLabel()
                        ->defaultItems(1)
                        ->minItems(1)
                        ->addActionLabel('Add product')
                        ->reorderable(false)
                        ->columns(2)
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcSubtotalFromItems($get, $set))
                        ->schema([
                            Select::make('product_id')
                                ->label('Product')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->options(fn (): array => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, Get $get): void {
                                    $product = Product::query()->find($state);
                                    if (! $product) {
                                        return;
                                    }
                                    $set('product_name', $product->name);
                                    $set('product_slug', $product->slug);
                                    $set('image', $product->coverUrl() ?: $product->primary_image);
                                    $set('unit_price_bdt', $product->price_bdt);
                                    self::recalcSubtotalFromItems($get, $set);
                                })
                                ->columnSpanFull(),
                            TextInput::make('product_name')->required(),
                            Select::make('stitching')
                                ->options([
                                    'unstitched' => 'Unstitched',
                                    'stitched' => 'Stitched',
                                ])
                                ->default('unstitched')
                                ->required(),
                            TextInput::make('size'),
                            TextInput::make('unit_price_bdt')
                                ->label('Unit price')
                                ->numeric()
                                ->prefix('BDT')
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcSubtotalFromItems($get, $set)),
                            TextInput::make('quantity')
                                ->numeric()
                                ->minValue(1)
                                ->default(1)
                                ->required()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::recalcSubtotalFromItems($get, $set)),
                            Hidden::make('product_slug'),
                            Hidden::make('image'),
                        ]),
                ])
                ->visibleOn('create'),

            Section::make('Payment & advance')
                ->description('Record method after the confirmation call. Apply a coupon or set a manual discount. Advance paid updates due balance.')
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
                    TextInput::make('payment_reference')
                        ->label('Payment reference')
                        ->helperText('bKash/Nagad TrxID or card note from the call.'),
                    Select::make('promo_code')
                        ->label('Apply coupon')
                        ->searchable()
                        ->options(fn (): array => Coupon::query()
                            ->where('is_active', true)
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(fn (Coupon $c) => [$c->code => $c->code.' ('.$c->type.' '.$c->value.')'])
                            ->all())
                        ->placeholder('Select coupon')
                        ->live()
                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                            if (! filled($state)) {
                                return;
                            }
                            $coupon = Coupon::query()->where('code', $state)->first();
                            $subtotal = (int) $get('subtotal_bdt');
                            if (! $coupon || ! $coupon->isValidForSubtotal($subtotal)) {
                                return;
                            }
                            $set('discount_bdt', $coupon->discountFor($subtotal));
                            self::recalcTotal($get, $set);
                        })
                        ->helperText('Choosing a coupon recalculates discount from the current subtotal.'),
                    TextInput::make('subtotal_bdt')
                        ->label('Subtotal')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::recalcTotal($get, $set))
                        ->helperText('Filled automatically from products when creating an order.'),
                    TextInput::make('shipping_bdt')
                        ->label('Shipping')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::recalcTotal($get, $set)),
                    TextInput::make('discount_bdt')
                        ->label('Discount')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) => self::recalcTotal($get, $set))
                        ->helperText('Manual override, or filled by coupon above.'),
                    TextInput::make('total_bdt')
                        ->label('Total')
                        ->numeric()
                        ->prefix('BDT')
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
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
                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                            self::recalcDue($get, $set);
                            self::syncPaymentStatus($get, $set);
                        })
                        ->helperText('Amount collected on the confirmation call (e.g. 800 of 14,800).'),
                    TextInput::make('due_preview')
                        ->label('Due balance')
                        ->prefix('BDT')
                        ->disabled()
                        ->dehydrated(false)
                        ->afterStateHydrated(function (TextInput $component, Get $get): void {
                            $component->state(max(0, (int) $get('total_bdt') - (int) $get('advance_bdt')));
                        })
                        ->helperText('Remaining to collect (COD or later payment).'),
                ])
                ->columns(2),

            Section::make('Fulfilment')
                ->schema([
                    Select::make('status')
                        ->options(OrdersTable::statusOptions())
                        ->required()
                        ->default('pending_confirmation')
                        ->helperText('Prefer header actions for Confirm → QC → Assign courier. Manual changes are forward-only when saving.'),
                    Textarea::make('staff_notes')->rows(3)->columnSpanFull(),
                ])
                ->columns(2),

            Section::make('Courier / delivery')
                ->description('Choose Pathao, Steadfast, or Carrybee, then use Confirm order or Assign courier in the page header. Tracking fields fill from the API.')
                ->schema([
                    Select::make('courier_assign_provider')
                        ->label('Courier gateway')
                        ->options(fn (): array => app(CourierManager::class)->assignableOptions())
                        ->placeholder('Select Pathao, Steadfast, or Carrybee')
                        ->helperText('Couriers enabled under Delivery → Couriers & charges. Then click Assign courier in the header.')
                        ->dehydrated(false)
                        ->visible(fn (Get $get): bool => blank($get('consignment_id'))),
                    TextInput::make('courier_provider')->label('Assigned provider')->disabled()->dehydrated(false),
                    TextInput::make('consignment_id')->label('Consignment ID')->disabled()->dehydrated(false),
                    TextInput::make('courier_status')->label('Courier status')->disabled()->dehydrated(false),
                    TextInput::make('delivery_fee_bdt')->label('Delivery fee')->prefix('BDT')->disabled()->dehydrated(false),
                    TextInput::make('courier_name')->label('Courier name')->disabled()->dehydrated(false),
                    TextInput::make('courier_tracking_number')->label('Tracking number')->disabled()->dehydrated(false),
                    TextInput::make('courier_tracking_url')->label('Tracking URL')->disabled()->dehydrated(false)->columnSpanFull(),
                ])
                ->columns(2)
                ->visibleOn('edit'),
        ]);
    }

    public static function recalcSubtotalFromItems(Get $get, Set $set): void
    {
        $atRoot = is_array($get('items'));
        $items = $atRoot ? $get('items') : ($get('../../items') ?? []);

        $subtotal = collect($items ?? [])->sum(
            fn ($row): int => is_array($row)
                ? (int) ($row['unit_price_bdt'] ?? 0) * (int) ($row['quantity'] ?? 0)
                : 0
        );

        if (! $atRoot) {
            $set('../../subtotal_bdt', $subtotal);
            $district = (string) ($get('../../district') ?? '');
            if ($district !== '') {
                $set('../../shipping_bdt', BangladeshDistricts::shippingFee($district, $subtotal));
            }
            $total = max(0, $subtotal + (int) $get('../../shipping_bdt') - (int) $get('../../discount_bdt'));
            $set('../../total_bdt', $total);
            $set('../../due_preview', max(0, $total - (int) $get('../../advance_bdt')));

            return;
        }

        $set('subtotal_bdt', $subtotal);
        $district = (string) ($get('district') ?? '');
        if ($district !== '') {
            $set('shipping_bdt', BangladeshDistricts::shippingFee($district, $subtotal));
        }
        self::recalcTotal($get, $set);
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
