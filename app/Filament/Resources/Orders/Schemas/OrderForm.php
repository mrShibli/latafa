<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->disabled(),
            TextInput::make('customer_name')->required(),
            TextInput::make('phone')->required(),
            TextInput::make('email'),
            TextInput::make('district'),
            Textarea::make('address')->columnSpanFull(),
            Textarea::make('delivery_note')->columnSpanFull(),
            Select::make('status')->options([
                'pending_confirmation' => 'Pending confirmation',
                'processing' => 'Processing',
                'quality_checked' => 'Quality checked',
                'shipped' => 'Shipped',
                'delivered' => 'Delivered',
                'cancelled' => 'Cancelled',
                'returned' => 'Returned',
            ])->required(),
            Select::make('payment_method')->options([
                'cod' => 'COD',
                'bkash' => 'bKash',
                'nagad' => 'Nagad',
                'card' => 'Card',
            ]),
            Select::make('payment_status')->options([
                'unpaid' => 'Unpaid',
                'paid' => 'Paid',
                'refunded' => 'Refunded',
            ]),
            TextInput::make('payment_reference'),
            TextInput::make('courier_name'),
            TextInput::make('courier_tracking_number'),
            TextInput::make('courier_tracking_url')->url(),
            Textarea::make('staff_notes')->columnSpanFull(),
            TextInput::make('total_bdt')->numeric()->disabled(),
        ])->columns(2);
    }
}
