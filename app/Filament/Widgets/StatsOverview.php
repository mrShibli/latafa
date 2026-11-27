<?php

namespace App\Filament\Widgets;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\Wishlist;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = Order::query()->whereDate('created_at', today())->sum('total_bdt');
        $week = Order::query()->where('created_at', '>=', now()->subDays(7))->sum('total_bdt');
        $month = Order::query()->where('created_at', '>=', now()->subDays(30))->sum('total_bdt');
        $orderCount7 = Order::query()->where('created_at', '>=', now()->subDays(7))->count();
        $aov = $orderCount7 > 0 ? (int) round($week / $orderCount7) : 0;
        $pending = Order::query()->whereIn('status', ['pending_confirmation', 'processing'])->count();
        $codPending = Order::query()
            ->where('payment_method', 'cod')
            ->where('status', 'pending_confirmation')
            ->count();
        $unfulfilled = Order::query()
            ->whereIn('status', ['processing', 'quality_checked'])
            ->count();
        $lowStock = Product::query()->where('track_inventory', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->count();
        $inbox = ContactMessage::query()->where('status', 'new')->count();
        $wishlists = Wishlist::query()->count();
        $alerts = StockAlert::query()->where('notified', false)->count();
        $top = OrderItem::query()
            ->select('product_name', DB::raw('sum(quantity) as qty'))
            ->groupBy('product_name')
            ->orderByDesc('qty')
            ->value('product_name');

        return [
            Stat::make('Today revenue', 'BDT '.number_format($today)),
            Stat::make('7-day revenue', 'BDT '.number_format($week)),
            Stat::make('30-day revenue', 'BDT '.number_format($month)),
            Stat::make('7-day AOV', 'BDT '.number_format($aov)),
            Stat::make('Open orders', (string) $pending),
            Stat::make('COD pending confirm', (string) $codPending),
            Stat::make('Unfulfilled', (string) $unfulfilled),
            Stat::make('Low stock', (string) $lowStock),
            Stat::make('New inbox', (string) $inbox),
            Stat::make('Wishlist saves', (string) $wishlists),
            Stat::make('Restock alerts', (string) $alerts),
            Stat::make('Top product', $top ?: '—'),
        ];
    }
}
