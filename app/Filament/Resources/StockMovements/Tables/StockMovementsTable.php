<?php

namespace App\Filament\Resources\StockMovements\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('product.name')->searchable()->sortable(),
                TextColumn::make('delta')->badge()
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('type')->badge(),
                TextColumn::make('reason')->limit(40),
                TextColumn::make('order_id')->label('Order #'),
                TextColumn::make('user.name')->label('By'),
            ])
            ->filters([
                SelectFilter::make('product')->relationship('product', 'name')->searchable(),
                SelectFilter::make('type')->options([
                    'sale' => 'Sale',
                    'adjustment' => 'Adjustment',
                    'cancel_restore' => 'Cancel restore',
                    'return_restore' => 'Return restore',
                ]),
            ]);
    }
}
