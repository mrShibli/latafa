<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Support\StockActions;
use App\Filament\Widgets\InventoryStats;
use App\Models\Product;
use App\Services\InventoryReport;
use App\Services\LowStockDigest;
use App\Support\CsvExport;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryOverview extends Page implements HasTable
{
    use InteractsWithTable;

    /** @var array<string, mixed>|null */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Stock overview';

    protected static ?string $title = 'Stock overview';

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'inventory';

    public static function canAccess(): bool
    {
        return StaffAccess::canViewInventory();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Product::query()->where('track_inventory', true)->whereColumn('stock_qty', '<=', 'low_stock_threshold')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Low or out of stock';
    }

    protected function getHeaderWidgets(): array
    {
        return [InventoryStats::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 4;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendLowStockDigest')
                ->label('Send low-stock digest')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Send low-stock digest')
                ->modalDescription('Emails the staff alert address a list of out-of-stock and low-stock products.')
                ->action(function (): void {
                    $result = app(LowStockDigest::class)->send();
                    Notification::make()
                        ->title($result['ok'] ? 'Digest' : 'Digest not sent')
                        ->body($result['message'])
                        ->{$result['ok'] ? 'success' : 'warning'}()
                        ->send();
                }),
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Stock rules')
                ->description('Which order changes move stock')
                ->collapsible()
                ->collapsed()
                ->schema([
                    Text::make('Placing an order (storefront or admin) takes the stock. The last piece cannot be sold twice.'),
                    Text::make('Cancelling before the parcel is handed to the courier puts the stock back, once.'),
                    Text::make('Cancelling after handover does not restock automatically: use Receive return when the parcel comes back.'),
                    Text::make('Receive return: you choose per item what is sellable (back in stock) and what is damaged (logged only).'),
                    Text::make('Editing order lines while the order is pending, processing or quality checked adjusts stock for the difference.'),
                    Text::make('Stock in, Adjust, Mark damaged and Set counted quantity each need a reason and appear in the movement log. Movements are never edited or deleted; fix a mistake with a correcting movement.'),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(InventoryReport::class)->withActivity(Product::query()->with('category')))
            ->defaultSort('stock_qty')
            ->searchPlaceholder('Search name or SKU')
            ->columns([
                ImageColumn::make('cover_preview')
                    ->label('')
                    ->square()
                    ->height(44)
                    ->checkFileExistence(false)
                    ->getStateUsing(fn (Product $record): ?string => ($cover = $record->coverUrl()) ? url($cover) : null),
                TextColumn::make('name')->searchable()->sortable()->wrap()
                    ->url(fn (Product $record): string => ProductResource::getUrl('view', ['record' => $record])),
                TextColumn::make('sku')->label('SKU')->searchable()->toggleable(),
                TextColumn::make('category.name')->label('Category')->toggleable(),
                TextColumn::make('stock_qty')->label('Qty')->numeric()->sortable()->alignEnd(),
                TextColumn::make('low_stock_threshold')->label('Low at')->numeric()->alignEnd()->toggleable(),
                TextColumn::make('stock_status')
                    ->label('Status')
                    ->badge()
                    ->getStateUsing(fn (Product $record): string => $record->stockStatus())
                    ->formatStateUsing(fn (string $state): string => InventoryReport::STATUS_LABELS[$state])
                    ->color(fn (string $state): string => InventoryReport::STATUS_COLORS[$state]),
                TextColumn::make('stock_value')
                    ->label('Value at cost')
                    ->getStateUsing(fn (Product $record): ?int => $record->cost_bdt ? max(0, $record->stock_qty) * $record->cost_bdt : null)
                    ->placeholder('No cost')
                    ->money('BDT', divideBy: 1)
                    ->alignEnd(),
                TextColumn::make('sold_30d')->label('Sold 30d')->numeric()->sortable()->alignEnd(),
                TextColumn::make('days_left')
                    ->label('Days left')
                    ->getStateUsing(fn (Product $record): ?int => $record->track_inventory
                        ? InventoryReport::daysOfStockLeft((int) $record->stock_qty, (int) $record->sold_30d)
                        : null)
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('last_movement_at')->label('Last movement')->since()->sortable()->placeholder('Never')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('stock_status')
                    ->label('Status')
                    ->options(InventoryReport::STATUS_LABELS)
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->stockStatus($data['value'])
                        : $query),
                SelectFilter::make('category')->relationship('category', 'name')->searchable()->preload(),
                SelectFilter::make('fabric')->label('Fabric')->relationship('fabricType', 'name')->searchable()->preload(),
                Filter::make('missing_cost')
                    ->label('No cost price')
                    ->query(fn (Builder $query): Builder => $query->where(fn (Builder $inner) => $inner->whereNull('cost_bdt')->orWhere('cost_bdt', '<=', 0))),
            ])
            ->recordActions([
                StockActions::group(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    StockActions::bulkStockIn(),
                ]),
            ]);
    }

    public function exportCsv(): StreamedResponse
    {
        return CsvExport::fromQuery(
            'stock-overview-'.now()->format('Y-m-d').'.csv',
            $this->getFilteredSortedTableQuery()->orderBy('products.id'),
            ['SKU', 'Product', 'Category', 'Quantity', 'Low stock level', 'Status', 'Cost', 'Price', 'Value at cost', 'Sold 30 days', 'Days left', 'Last movement'],
            fn (Product $product): array => [
                $product->sku,
                $product->name,
                $product->category?->name,
                $product->stock_qty,
                $product->low_stock_threshold,
                InventoryReport::STATUS_LABELS[$product->stockStatus()],
                $product->cost_bdt,
                $product->price_bdt,
                $product->cost_bdt ? max(0, $product->stock_qty) * $product->cost_bdt : null,
                (int) $product->sold_30d,
                $product->track_inventory ? InventoryReport::daysOfStockLeft((int) $product->stock_qty, (int) $product->sold_30d) : null,
                $product->last_movement_at,
            ],
        );
    }
}
