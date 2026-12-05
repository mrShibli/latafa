<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Enums\StockMovementType;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\StockMovement;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockMovementsTable
{
    public static function configure(Table $table, bool $showProduct = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product', 'order', 'user']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, h:i A')->sortable(),
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable()
                    ->wrap()
                    ->visible($showProduct)
                    ->url(fn (StockMovement $record): ?string => $record->product ? ProductResource::getUrl('view', ['record' => $record->product]) : null),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (StockMovement $record): string => $record->typeLabel())
                    ->color(fn (string $state): string => StockMovementType::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('before')
                    ->label('Before')
                    ->getStateUsing(fn (StockMovement $record): ?int => $record->balance_after === null ? null : $record->balance_after - $record->delta)
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('delta')
                    ->label('Change')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? '+'.$state : (string) $state)
                    ->color(fn (int $state): string => $state > 0 ? 'success' : ($state < 0 ? 'danger' : 'gray'))
                    ->alignEnd(),
                TextColumn::make('balance_after')->label('After')->placeholder('—')->alignEnd(),
                TextColumn::make('unit_cost_bdt')->label('Unit cost')->money('BDT', divideBy: 1)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('reason')->wrap()->limit(60)->tooltip(fn (StockMovement $record): ?string => $record->reason)->searchable(),
                TextColumn::make('order.number')
                    ->label('Order')
                    ->searchable()
                    ->url(fn (StockMovement $record): ?string => $record->order ? OrderResource::getUrl('edit', ['record' => $record->order]) : null)
                    ->placeholder('—'),
                TextColumn::make('user.name')->label('Staff')->placeholder('System / customer'),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $inner, string $date) => $inner->where('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $inner, string $date) => $inner->where('created_at', '<', now()->parse($date)->addDay())))
                    ->indicateUsing(fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? 'From '.$data['from'] : null,
                        filled($data['until'] ?? null) ? 'Until '.$data['until'] : null,
                    ]))),
                SelectFilter::make('type')->options(StockMovementType::options())->multiple(),
                SelectFilter::make('product')->relationship('product', 'name')->searchable()->preload()->visible($showProduct),
                SelectFilter::make('user')->label('Staff')->relationship('user', 'name', fn (Builder $query) => $query->whereNotNull('role'))->searchable()->preload(),
                Filter::make('order')
                    ->schema([TextInput::make('number')->label('Order number')])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['number'] ?? null)
                        ? $query->whereHas('order', fn (Builder $order) => $order->where('number', 'like', '%'.addcslashes((string) $data['number'], '%_\\').'%'))
                        : $query)
                    ->indicateUsing(fn (array $data): ?string => filled($data['number'] ?? null) ? 'Order '.$data['number'] : null),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->headerActions([
                Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (HasTable $livewire): StreamedResponse => self::export($livewire->getFilteredSortedTableQuery())),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    /**
     * @param  Builder<StockMovement>  $query
     */
    public static function export(Builder $query): StreamedResponse
    {
        return CsvExport::fromQuery(
            'stock-movements-'.now()->format('Y-m-d').'.csv',
            $query->with(['product', 'order', 'user'])->orderBy('stock_movements.id'),
            ['Date', 'SKU', 'Product', 'Type', 'Before', 'Change', 'After', 'Unit cost', 'Reason', 'Order', 'Staff'],
            fn (StockMovement $movement): array => [
                $movement->created_at?->format('Y-m-d H:i'),
                $movement->product?->sku,
                $movement->product?->name,
                $movement->typeLabel(),
                $movement->balance_after === null ? null : $movement->balance_after - $movement->delta,
                $movement->delta,
                $movement->balance_after,
                $movement->unit_cost_bdt,
                $movement->reason,
                $movement->order?->number,
                $movement->user?->name,
            ],
        );
    }
}
