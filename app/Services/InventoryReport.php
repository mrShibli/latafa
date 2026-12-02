<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only stock figures for the Inventory overview, reports and digest.
 */
class InventoryReport
{
    /** @var list<string> */
    public const NON_SALE_ORDER_STATUSES = ['cancelled', 'returned'];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'in_stock' => 'In stock',
        'low_stock' => 'Low stock',
        'out_of_stock' => 'Out of stock',
        'untracked' => 'Not tracked',
    ];

    /** @var array<string, string> */
    public const STATUS_COLORS = [
        'in_stock' => 'success',
        'low_stock' => 'warning',
        'out_of_stock' => 'danger',
        'untracked' => 'gray',
    ];

    /**
     * @return array{in_stock: int, low_stock: int, out_of_stock: int, untracked: int, units: int, value_at_cost: int, value_at_price: int, expected_margin: int, missing_cost: int}
     */
    public function summary(): array
    {
        $counts = [];
        foreach (array_keys(self::STATUS_LABELS) as $status) {
            $counts[$status] = Product::query()->stockStatus($status)->count();
        }

        $tracked = Product::query()->where('track_inventory', true)->where('stock_qty', '>', 0);

        $totals = (clone $tracked)
            ->selectRaw('COALESCE(SUM(stock_qty), 0) as units')
            ->selectRaw('COALESCE(SUM(stock_qty * COALESCE(cost_bdt, 0)), 0) as value_at_cost')
            ->selectRaw('COALESCE(SUM(stock_qty * price_bdt), 0) as value_at_price')
            ->toBase()
            ->first();

        $valueAtPriceWithCost = (int) (clone $tracked)->whereNotNull('cost_bdt')->where('cost_bdt', '>', 0)
            ->sum(DB::raw('stock_qty * price_bdt'));

        return [
            ...$counts,
            'units' => (int) $totals->units,
            'value_at_cost' => (int) $totals->value_at_cost,
            'value_at_price' => (int) $totals->value_at_price,
            'expected_margin' => $valueAtPriceWithCost - (int) $totals->value_at_cost,
            'missing_cost' => $this->missingCostQuery()->count(),
        ];
    }

    /**
     * Tracked products holding stock but with no cost price (their value at cost is unknown).
     *
     * @return Builder<Product>
     */
    public function missingCostQuery(): Builder
    {
        return Product::query()
            ->where('track_inventory', true)
            ->where('stock_qty', '>', 0)
            ->where(fn (Builder $query) => $query->whereNull('cost_bdt')->orWhere('cost_bdt', '<=', 0));
    }

    /**
     * Adds sold_30d and last_movement_at to a product query.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function withActivity(Builder $query, int $soldDays = 30): Builder
    {
        return $query
            ->select('products.*')
            ->selectSub($this->soldUnitsSubquery(now()->subDays($soldDays)), 'sold_30d')
            ->selectSub(
                StockMovement::query()->selectRaw('MAX(created_at)')->whereColumn('stock_movements.product_id', 'products.id'),
                'last_movement_at'
            );
    }

    public static function daysOfStockLeft(int $stock, int $soldInThirtyDays): ?int
    {
        if ($stock <= 0) {
            return 0;
        }

        if ($soldInThirtyDays <= 0) {
            return null;
        }

        return (int) floor($stock / ($soldInThirtyDays / 30));
    }

    /**
     * @return array{received: int, sold: int, returned: int, damaged: int, adjusted: int}
     */
    public function periodTotals(CarbonInterface $from, ?CarbonInterface $until = null): array
    {
        $byType = StockMovement::query()
            ->where('created_at', '>=', $from)
            ->when($until, fn (Builder $query) => $query->where('created_at', '<=', $until))
            ->groupBy('type')
            ->selectRaw('type, SUM(delta) as total')
            ->pluck('total', 'type')
            ->map(fn ($total): int => (int) $total);

        $sum = fn (StockMovementType ...$types): int => (int) collect($types)->sum(fn (StockMovementType $type): int => $byType[$type->value] ?? 0);

        return [
            'received' => $sum(StockMovementType::StockIn, StockMovementType::Restock),
            'sold' => -$sum(StockMovementType::Sale, StockMovementType::OrderEdit, StockMovementType::CancelRestore),
            'returned' => $sum(StockMovementType::ReturnRestore),
            'damaged' => -$sum(StockMovementType::Damaged),
            'adjusted' => $sum(StockMovementType::Adjustment, StockMovementType::StockCount),
        ];
    }

    /**
     * @return \Illuminate\Support\Collection<int, object{product_id: int, product_name: string, units: int, revenue: int}>
     */
    public function bestSellers(CarbonInterface $from, int $limit = 10): \Illuminate\Support\Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', self::NON_SALE_ORDER_STATUSES)
            ->where('orders.created_at', '>=', $from)
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->selectRaw('order_items.product_id, order_items.product_name, SUM(order_items.quantity) as units, SUM(order_items.quantity * order_items.unit_price_bdt) as revenue')
            ->orderByDesc('units')
            ->orderBy('order_items.product_id')
            ->limit($limit)
            ->toBase()
            ->get();
    }

    /**
     * Tracked products with stock on hand and no sale in the given number of days.
     *
     * @return Collection<int, Product>
     */
    public function slowMovers(int $days = 60): Collection
    {
        $since = now()->subDays($days);

        return Product::query()
            ->where('track_inventory', true)
            ->where('stock_qty', '>', 0)
            ->whereDoesntHave('orderItems', fn (Builder $query) => $query->whereHas(
                'order',
                fn (Builder $order) => $order->whereNotIn('status', self::NON_SALE_ORDER_STATUSES)->where('created_at', '>=', $since)
            ))
            ->orderByDesc('stock_qty')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function productsWithStatus(string $status): Collection
    {
        return Product::query()->stockStatus($status)->orderBy('stock_qty')->orderBy('name')->get();
    }

    protected function soldUnitsSubquery(CarbonInterface $from): \Illuminate\Database\Query\Builder
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereColumn('order_items.product_id', 'products.id')
            ->whereNotIn('orders.status', self::NON_SALE_ORDER_STATUSES)
            ->where('orders.created_at', '>=', $from)
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0)');
    }
}
