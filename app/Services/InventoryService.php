<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Events\ProductBackInStock;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Every stock change goes through here: rows are locked, stock never goes below zero,
 * and each change writes one movement with the resulting balance.
 */
class InventoryService
{
    /**
     * Deducts stock for all lines of an order exactly once.
     *
     * @throws InsufficientStockException
     */
    public function deductForOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->stock_deducted_at) {
                return;
            }

            $quantities = $this->quantitiesByProduct($locked->items()->get());
            $products = $this->lockProducts($quantities->keys());

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                if ($product && $product->track_inventory && $product->stock_qty < $quantity) {
                    throw new InsufficientStockException($product->name, $product->stock_qty, $quantity);
                }
            }

            foreach ($quantities as $productId => $quantity) {
                if ($product = $products->get($productId)) {
                    $this->move($product, -$quantity, StockMovementType::Sale, 'Order '.$locked->number, $locked->id);
                }
            }

            $locked->forceFill(['stock_deducted_at' => now(), 'stock_released_at' => null])->save();
            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * Puts back everything an order still holds. Safe to call more than once.
     */
    public function releaseForOrder(Order $order, string $reason = 'Order cancelled'): bool
    {
        return DB::transaction(function () use ($order, $reason): bool {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $locked->stock_deducted_at || $locked->stock_released_at) {
                return false;
            }

            $items = $locked->items()->get();
            $outstanding = $items->mapWithKeys(fn (OrderItem $item): array => [
                $item->id => max(0, $item->quantity - $item->restocked_qty - $item->damaged_qty),
            ]);
            $quantities = $this->quantitiesByProduct($items, $outstanding->all());
            $products = $this->lockProducts($quantities->keys());

            foreach ($quantities as $productId => $quantity) {
                if ($quantity > 0 && ($product = $products->get($productId))) {
                    $this->move($product, $quantity, StockMovementType::CancelRestore, $reason.' · '.$locked->number, $locked->id);
                }
            }

            foreach ($items as $item) {
                $item->forceFill(['restocked_qty' => $item->restocked_qty + $outstanding[$item->id]])->save();
            }

            $locked->forceFill(['stock_released_at' => now()])->save();
            $order->setRawAttributes($locked->getAttributes(), true);

            return true;
        });
    }

    /**
     * Staff confirm what physically came back: sellable units return to stock, damaged ones are only logged.
     *
     * @param  array<int, array{sellable?: int, damaged?: int}>  $lines  keyed by order item id
     */
    public function receiveReturn(Order $order, array $lines, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $lines, $note): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $locked->stock_deducted_at || $locked->stock_released_at) {
                throw new InvalidArgumentException('Stock for this order has already been returned.');
            }

            $items = $locked->items()->get()->keyBy('id');
            $products = $this->lockProducts($items->pluck('product_id')->filter()->unique()->values());

            foreach ($lines as $itemId => $line) {
                /** @var OrderItem|null $item */
                $item = $items->get($itemId);
                if (! $item) {
                    continue;
                }

                $remaining = max(0, $item->quantity - $item->restocked_qty - $item->damaged_qty);
                $sellable = min($remaining, max(0, (int) ($line['sellable'] ?? 0)));
                $damaged = min($remaining - $sellable, max(0, (int) ($line['damaged'] ?? 0)));
                $product = $item->product_id ? $products->get($item->product_id) : null;
                $reason = trim('Return · '.$locked->number.($note ? ' · '.$note : ''));

                if ($sellable > 0 && $product) {
                    $this->move($product, $sellable, StockMovementType::ReturnRestore, $reason, $locked->id);
                }
                if ($damaged > 0 && $product) {
                    $this->move($product, 0, StockMovementType::ReturnDamaged, $reason.' · '.$damaged.' damaged', $locked->id, reference: 'damaged:'.$damaged);
                }

                $item->forceFill([
                    'restocked_qty' => $item->restocked_qty + $sellable,
                    'damaged_qty' => $item->damaged_qty + $damaged,
                ])->save();
            }

            $fullyHandled = $items->every(fn (OrderItem $item): bool => $item->restocked_qty + $item->damaged_qty >= $item->quantity);
            if ($fullyHandled) {
                $locked->forceFill(['stock_released_at' => now()])->save();
            }

            $order->setRawAttributes($locked->getAttributes(), true);
        });
    }

    /**
     * Keeps stock in line when staff add, change or remove a line on an order that holds stock.
     *
     * @throws InsufficientStockException
     */
    public function syncOrderItemChange(Order $order, ?int $oldProductId, int $oldQuantity, ?int $newProductId, int $newQuantity): void
    {
        if (! $order->stock_deducted_at || $order->stock_released_at) {
            return;
        }

        DB::transaction(function () use ($order, $oldProductId, $oldQuantity, $newProductId, $newQuantity): void {
            $deltas = [];
            if ($oldProductId) {
                $deltas[$oldProductId] = ($deltas[$oldProductId] ?? 0) + $oldQuantity;
            }
            if ($newProductId) {
                $deltas[$newProductId] = ($deltas[$newProductId] ?? 0) - $newQuantity;
            }

            $products = $this->lockProducts(collect(array_keys($deltas)));

            foreach ($deltas as $productId => $delta) {
                if ($delta !== 0 && ($product = $products->get($productId))) {
                    $this->move($product, $delta, StockMovementType::OrderEdit, 'Order edited · '.$order->number, $order->id);
                }
            }
        });
    }

    public function stockIn(Product $product, int $quantity, ?int $unitCost = null, ?string $note = null): StockMovement
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Stock in quantity must be positive.');
        }

        return $this->locked($product, fn (Product $locked) => $this->move($locked, $quantity, StockMovementType::StockIn, $note, unitCost: $unitCost));
    }

    /**
     * @throws InsufficientStockException
     */
    public function adjust(Product $product, int $delta, ?string $reason = null, StockMovementType $type = StockMovementType::Adjustment): ?StockMovement
    {
        if ($delta === 0) {
            return null;
        }

        return $this->locked($product, fn (Product $locked) => $this->move($locked, $delta, $type, $reason));
    }

    /**
     * @throws InsufficientStockException
     */
    public function markDamaged(Product $product, int $quantity, ?string $reason = null): StockMovement
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Damaged quantity must be positive.');
        }

        return $this->locked($product, fn (Product $locked) => $this->move($locked, -$quantity, StockMovementType::Damaged, $reason));
    }

    /**
     * Stock take: records the difference between the counted and the recorded quantity.
     */
    public function setCountedQuantity(Product $product, int $counted, ?string $reason = null): StockMovement
    {
        if ($counted < 0) {
            throw new InvalidArgumentException('Counted quantity cannot be negative.');
        }

        return $this->locked($product, fn (Product $locked) => $this->move(
            $locked,
            $counted - $locked->stock_qty,
            StockMovementType::StockCount,
            $reason ?: 'Stock count: '.$counted,
        ));
    }

    /**
     * @template TReturn
     *
     * @param  callable(Product): TReturn  $callback
     * @return TReturn
     */
    protected function locked(Product $product, callable $callback): mixed
    {
        return DB::transaction(function () use ($product, $callback) {
            $locked = Product::withTrashed()->lockForUpdate()->findOrFail($product->id);
            $result = $callback($locked);
            $product->setRawAttributes($locked->getAttributes(), true);

            return $result;
        });
    }

    /**
     * @throws InsufficientStockException
     */
    protected function move(
        Product $product,
        int $delta,
        StockMovementType $type,
        ?string $reason = null,
        ?int $orderId = null,
        ?int $unitCost = null,
        ?string $reference = null,
    ): StockMovement {
        $before = (int) $product->stock_qty;
        $after = $before + $delta;

        if ($product->track_inventory && $after < 0) {
            throw new InsufficientStockException($product->name, $before, -$delta);
        }

        if ($product->track_inventory) {
            $product->stock_qty = $after;
            $product->in_stock = $after > 0;
            $product->saveQuietly();
        }

        $movement = StockMovement::query()->create([
            'product_id' => $product->id,
            'delta' => $product->track_inventory ? $delta : 0,
            'balance_after' => $product->track_inventory ? $after : null,
            'unit_cost_bdt' => $unitCost,
            'type' => $type->value,
            'reason' => $reason,
            'reference' => $reference,
            'order_id' => $orderId,
            'user_id' => Auth::id(),
        ]);

        if ($product->track_inventory && $before <= 0 && $after > 0) {
            $restocked = $product;
            DB::afterCommit(fn () => ProductBackInStock::dispatch($restocked->fresh() ?? $restocked));
        }

        if ($product->track_inventory && $before > 0 && $after <= 0) {
            app(StockAlertNotifier::class)->productSoldOut($product);
        }

        return $movement;
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     * @param  array<int, int>|null  $quantityOverrides  keyed by order item id
     * @return Collection<int, int> keyed by product id
     */
    protected function quantitiesByProduct(Collection $items, ?array $quantityOverrides = null): Collection
    {
        return $items
            ->filter(fn (OrderItem $item): bool => (bool) $item->product_id)
            ->groupBy('product_id')
            ->map(fn (Collection $lines): int => (int) $lines->sum(
                fn (OrderItem $item): int => $quantityOverrides[$item->id] ?? (int) $item->quantity
            ));
    }

    /**
     * Locks in id order so two orders sharing products cannot deadlock.
     *
     * @param  Collection<int, int|string>  $productIds
     * @return Collection<int, Product>
     */
    protected function lockProducts(Collection $productIds): Collection
    {
        if ($productIds->isEmpty()) {
            return collect();
        }

        return Product::withTrashed()
            ->whereIn('id', $productIds->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }
}
