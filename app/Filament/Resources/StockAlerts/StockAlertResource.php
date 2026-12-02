<?php

namespace App\Filament\Resources\StockAlerts;

use App\Filament\Resources\StockAlerts\Pages\ListStockAlerts;
use App\Filament\Resources\StockAlerts\Tables\StockAlertsTable;
use App\Models\Product;
use App\Models\StockAlert;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StockAlertResource extends Resource
{
    protected static ?string $model = StockAlert::class;

    protected static ?string $navigationLabel = 'Stock alerts';

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    public static function canAccess(): bool
    {
        return StaffAccess::canHandleInbox() || StaffAccess::canManageCatalog();
    }

    public static function getNavigationBadge(): ?string
    {
        $ready = StockAlert::query()->where('status', StockAlert::STATUS_READY)->count();

        return $ready > 0 ? (string) $ready : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Ready to notify';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')
                ->label('Product')
                ->options(fn (): array => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required(),
            TextInput::make('name')->label('Customer name')->maxLength(120),
            TextInput::make('phone')->tel()->regex('/^01[3-9]\d{8}$/')->requiredWithout('email')
                ->helperText('01XXXXXXXXX')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, callable $get) => $rule->where('product_id', $get('product_id'))),
            TextInput::make('email')->email()->requiredWithout('phone')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, callable $get) => $rule->where('product_id', $get('product_id'))),
            Radio::make('locale')->label('Message language')->options(['bn' => 'বাংলা', 'en' => 'English'])->default('bn')->inline(),
            TextInput::make('note')->label('Staff note')->maxLength(190)->placeholder('e.g. asked by phone call'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return StockAlertsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockAlerts::route('/'),
        ];
    }
}
