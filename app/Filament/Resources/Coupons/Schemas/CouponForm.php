<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->required()->unique(ignoreRecord: true)->extraInputAttributes(['class' => 'uppercase']),
            Select::make('type')->options([
                'percent' => 'Percent',
                'fixed' => 'Fixed BDT',
            ])->required()->default('percent'),
            TextInput::make('value')->required()->numeric(),
            TextInput::make('min_subtotal')->numeric()->default(0)->prefix('BDT'),
            TextInput::make('max_uses')->numeric()->nullable(),
            TextInput::make('used_count')->numeric()->default(0)->disabled()->dehydrated(),
            DateTimePicker::make('starts_at'),
            DateTimePicker::make('ends_at'),
            Toggle::make('is_active')->default(true),
            Toggle::make('show_on_checkout')
                ->label('Show on checkout')
                ->default(false)
                ->helperText('When on, this code is suggested to every shopper on the checkout page. Leave off for private codes (influencers, VIP, staff).'),
        ]);
    }
}
