<?php

namespace App\Filament\Resources\Fabrics;

use App\Filament\Resources\Fabrics\Pages\CreateFabric;
use App\Filament\Resources\Fabrics\Pages\EditFabric;
use App\Filament\Resources\Fabrics\Pages\ListFabrics;
use App\Filament\Resources\Fabrics\Schemas\FabricForm;
use App\Filament\Resources\Fabrics\Tables\FabricsTable;
use App\Models\Fabric;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Support\StaffAccess;

class FabricResource extends Resource
{
    public static function canAccess(): bool
    {
        return StaffAccess::canManageCatalog();
    }

    protected static ?string $model = Fabric::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    public static function form(Schema $schema): Schema
    {
        return FabricForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FabricsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFabrics::route('/'),
            'create' => CreateFabric::route('/create'),
            'edit' => EditFabric::route('/{record}/edit'),
        ];
    }
}
