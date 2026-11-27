<?php

namespace App\Filament\Resources\StockAlerts;

use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Models\StockAlert;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StockAlertResource extends Resource
{
    public static function canAccess(): bool
    {
        return StaffAccess::canManageCatalog();
    }

    protected static ?string $model = StockAlert::class;

    protected static ?string $navigationLabel = 'Stock alerts';

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('product.name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone'),
                IconColumn::make('notified')->boolean(),
                TextColumn::make('notified_at')->dateTime()->toggleable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('notified'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockAlerts::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
