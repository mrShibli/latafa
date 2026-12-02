<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\InventoryService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Line items';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')
                ->label('Product')
                ->searchable()
                ->preload()
                ->options(fn (): array => Product::query()->orderBy('name')->pluck('name', 'id')->all())
                ->live()
                ->afterStateUpdated(function ($state, callable $set): void {
                    $product = Product::query()->find($state);
                    if (! $product) {
                        return;
                    }
                    $set('product_name', $product->name);
                    $set('product_slug', $product->slug);
                    $set('image', $product->coverUrl() ?: $product->primary_image);
                    $set('unit_price_bdt', $product->price_bdt);
                }),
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
                ->required(),
            TextInput::make('quantity')
                ->numeric()
                ->minValue(1)
                ->default(1)
                ->required(),
            TextInput::make('product_slug')->hidden(),
            TextInput::make('image')->hidden(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_name')->label('Product')->searchable(),
                TextColumn::make('stitching')->badge(),
                TextColumn::make('size'),
                TextColumn::make('quantity'),
                TextColumn::make('unit_price_bdt')
                    ->label('Unit')
                    ->money('BDT', divideBy: 1),
                TextColumn::make('line_total')
                    ->label('Line total')
                    ->state(fn ($record): int => $record->lineTotal())
                    ->money('BDT', divideBy: 1),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => $this->lineItemsEditable())
                    ->using(fn (array $data, Action $action): ?Model => $this->applyLineChange($action, function () use ($data): OrderItem {
                        $item = $this->getOwnerRecord()->items()->create($data);
                        app(InventoryService::class)->syncOrderItemChange($this->order(), null, 0, $item->product_id, (int) $item->quantity);

                        return $item;
                    })),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => $this->lineItemsEditable())
                    ->using(fn (OrderItem $record, array $data, Action $action): ?Model => $this->applyLineChange($action, function () use ($record, $data): OrderItem {
                        $oldProductId = $record->product_id;
                        $oldQuantity = (int) $record->quantity;
                        $record->update($data);
                        app(InventoryService::class)->syncOrderItemChange($this->order(), $oldProductId, $oldQuantity, $record->product_id, (int) $record->quantity);

                        return $record;
                    })),
                DeleteAction::make()
                    ->visible(fn (): bool => $this->lineItemsEditable())
                    ->using(fn (OrderItem $record, Action $action): bool => (bool) $this->applyLineChange($action, function () use ($record): OrderItem {
                        app(InventoryService::class)->syncOrderItemChange($this->order(), $record->product_id, (int) $record->quantity, null, 0);
                        $record->delete();

                        return $record;
                    })),
            ]);
    }

    protected function order(): Order
    {
        /** @var Order $order */
        $order = $this->getOwnerRecord();

        return $order->refresh();
    }

    /**
     * Lines are frozen once the parcel has left or stock was given back, so stock history stays truthful.
     */
    protected function lineItemsEditable(): bool
    {
        $order = $this->getOwnerRecord();

        return $order instanceof Order
            && in_array($order->status, ['pending_confirmation', 'processing', 'quality_checked'], true)
            && $order->stock_released_at === null;
    }

    /**
     * @param  callable(): OrderItem  $change
     */
    protected function applyLineChange(Action $action, callable $change): ?OrderItem
    {
        try {
            $item = DB::transaction($change);
        } catch (InsufficientStockException $exception) {
            Notification::make()->title('Not enough stock')->body($exception->getMessage())->danger()->send();
            $action->halt();

            return null;
        }

        $this->order()->recalculateTotals();

        return $item;
    }
}
