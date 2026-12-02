<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\StaffAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class StatsOverview extends StatsOverviewWidget
{
    /** @var list<string> */
    public const NON_REVENUE_STATUSES = ['cancelled', 'returned'];

    protected static ?int $sort = 1;

    protected ?string $heading = 'Today';

    protected ?string $description = 'Revenue excludes cancelled and returned orders.';

    public static function canView(): bool
    {
        return StaffAccess::canManageOrders();
    }

    protected function getStats(): array
    {
        $today = $this->revenueOrders()->where('created_at', '>=', today())->sum('total_bdt');
        $todayOrders = $this->revenueOrders()->where('created_at', '>=', today())->count();
        $week = $this->revenueOrders()->where('created_at', '>=', now()->subDays(7))->sum('total_bdt');
        $month = $this->revenueOrders()->where('created_at', '>=', now()->subDays(30))->sum('total_bdt');
        $orderCount7 = $this->revenueOrders()->where('created_at', '>=', now()->subDays(7))->count();
        $aov = $orderCount7 > 0 ? (int) round($week / $orderCount7) : 0;
        $top = OrderItem::query()
            ->whereHas('order', fn (Builder $query) => $query->whereNotIn('status', self::NON_REVENUE_STATUSES))
            ->select('product_name', DB::raw('sum(quantity) as qty'))
            ->groupBy('product_name')
            ->orderByDesc('qty')
            ->value('product_name');
        $ordersUrl = OrderResource::getUrl('index', ['tab' => 'all']);

        return [
            Stat::make('Revenue today', 'BDT '.number_format($today))->url($ordersUrl),
            Stat::make('Orders today', (string) $todayOrders)->url($ordersUrl),
            Stat::make('Last 7 days', 'BDT '.number_format($week))
                ->description('Average order BDT '.number_format($aov))
                ->url($ordersUrl),
            Stat::make('Last 30 days', 'BDT '.number_format($month))->url($ordersUrl),
            Stat::make('Best seller', $top ?: '—')
                ->url($top && StaffAccess::canManageCatalog() ? ProductResource::getUrl('index', ['search' => $top]) : null),
        ];
    }

    /**
     * @return Builder<Order>
     */
    protected function revenueOrders(): Builder
    {
        return Order::query()->whereNotIn('status', self::NON_REVENUE_STATUSES);
    }
}
