<?php

namespace App\Filament\Resources\Products\Support;

use App\Exceptions\InsufficientStockException;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Services\InventoryService;
use App\Support\StaffAccess;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stock actions shared by the Products list, product page and Inventory overview.
 * Every action writes a stock movement through InventoryService.
 */
class StockActions
{
    public static function group(): ActionGroup
    {
        return ActionGroup::make([
            self::stockIn(),
            self::adjust(),
            self::markDamaged(),
            self::setCounted(),
        ])
            ->label('Stock')
            ->icon(Heroicon::OutlinedArchiveBox)
            ->button()
            ->color('gray')
            ->visible(fn (): bool => StaffAccess::canManageCatalog());
    }

    public static function stockIn(): Action
    {
        return Action::make('stockIn')
            ->label('Stock in')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('success')
            ->visible(fn (Product $record): bool => $record->track_inventory)
            ->schema([
                TextInput::make('quantity')->label('Quantity received')->integer()->minValue(1)->required(),
                TextInput::make('unit_cost')->label('Unit cost (BDT)')->integer()->minValue(0)
                    ->default(fn (Product $record): ?int => $record->cost_bdt),
                TextInput::make('reason')->label('Supplier or note')->required()->maxLength(190),
            ])
            ->action(fn (Product $record, array $data) => self::run($record, 'stock.in', $data, fn (InventoryService $inventory) => $inventory->stockIn(
                $record,
                (int) $data['quantity'],
                filled($data['unit_cost'] ?? null) ? (int) $data['unit_cost'] : null,
                $data['reason'],
            )));
    }

    public static function adjust(): Action
    {
        return Action::make('adjustStock')
            ->label('Adjust')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->visible(fn (Product $record): bool => $record->track_inventory)
            ->schema([
                TextInput::make('delta')->label('Change')->integer()->required()
                    ->helperText('Positive adds, negative removes.')
                    ->rule('not_in:0'),
                TextInput::make('reason')->required()->maxLength(190),
            ])
            ->action(fn (Product $record, array $data) => self::run($record, 'stock.adjusted', $data, fn (InventoryService $inventory) => $inventory->adjust(
                $record,
                (int) $data['delta'],
                $data['reason'],
            )));
    }

    public static function markDamaged(): Action
    {
        return Action::make('markDamaged')
            ->label('Mark damaged or lost')
            ->icon(Heroicon::OutlinedExclamationTriangle)
            ->color('danger')
            ->visible(fn (Product $record): bool => $record->track_inventory)
            ->schema([
                TextInput::make('quantity')->integer()->minValue(1)->required()
                    ->maxValue(fn (Product $record): int => max(1, $record->stock_qty)),
                Select::make('kind')->options(['damaged' => 'Damaged', 'lost' => 'Lost / missing'])->default('damaged')->required(),
                TextInput::make('reason')->required()->maxLength(190),
            ])
            ->action(fn (Product $record, array $data) => self::run($record, 'stock.damaged', $data, fn (InventoryService $inventory) => $inventory->markDamaged(
                $record,
                (int) $data['quantity'],
                ucfirst((string) $data['kind']).': '.$data['reason'],
            )));
    }

    public static function setCounted(): Action
    {
        return Action::make('setCounted')
            ->label('Set counted quantity')
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->visible(fn (Product $record): bool => $record->track_inventory)
            ->schema([
                TextInput::make('counted')->label('Counted on shelf')->integer()->minValue(0)->required()
                    ->helperText(fn (Product $record): string => 'System shows '.$record->stock_qty.'. The difference is recorded.'),
                TextInput::make('reason')->default('Stock take')->required()->maxLength(190),
            ])
            ->action(fn (Product $record, array $data) => self::run($record, 'stock.counted', $data, fn (InventoryService $inventory) => $inventory->setCountedQuantity(
                $record,
                (int) $data['counted'],
                $data['reason'].' (counted '.$data['counted'].', system '.$record->stock_qty.')',
            )));
    }

    public static function bulkStockIn(): BulkAction
    {
        return BulkAction::make('bulkStockIn')
            ->label('Stock in')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('success')
            ->visible(fn (): bool => StaffAccess::canManageCatalog())
            ->fillForm(fn (Collection $records): array => [
                'lines' => $records->where('track_inventory', true)->map(fn (Product $product): array => [
                    'product_id' => $product->id,
                    'quantity' => null,
                    'unit_cost' => $product->cost_bdt,
                ])->values()->all(),
            ])
            ->schema([
                TextInput::make('reason')->label('Supplier or note')->required()->maxLength(190),
                Repeater::make('lines')
                    ->addable(false)
                    ->reorderable(false)
                    ->columns(3)
                    ->schema([
                        Select::make('product_id')->label('Product')
                            ->options(fn (): array => Product::query()->where('track_inventory', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('quantity')->integer()->minValue(0)->placeholder('0 = skip'),
                        TextInput::make('unit_cost')->label('Unit cost')->integer()->minValue(0),
                    ]),
            ])
            ->action(function (array $data, BulkAction $action): void {
                $received = 0;

                DB::transaction(function () use ($data, &$received): void {
                    foreach ($data['lines'] ?? [] as $line) {
                        $quantity = (int) ($line['quantity'] ?? 0);
                        if ($quantity <= 0) {
                            continue;
                        }

                        $product = Product::query()->findOrFail($line['product_id']);
                        app(InventoryService::class)->stockIn(
                            $product,
                            $quantity,
                            filled($line['unit_cost'] ?? null) ? (int) $line['unit_cost'] : null,
                            $data['reason'],
                        );
                        $received++;
                    }
                });

                ActivityLog::record('stock.bulk_in', null, ['products' => $received, 'reason' => $data['reason']]);
                Notification::make()->title("Stock received for {$received} product(s)")->success()->send();
                $action->deselectRecordsAfterCompletion();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Closure(InventoryService): mixed  $change
     */
    protected static function run(Product $record, string $activity, array $data, Closure $change): void
    {
        try {
            $change(app(InventoryService::class));
        } catch (InsufficientStockException|InvalidArgumentException $exception) {
            Notification::make()->title('Stock not changed')->body($exception->getMessage())->danger()->send();

            return;
        }

        ActivityLog::record($activity, $record, $data);
        Notification::make()->title('Stock updated')->body($record->name.': now '.$record->stock_qty)->success()->send();
    }
}
