<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\InventoryOverview;
use App\Filament\Pages\InventoryReports;
use App\Services\InventoryReport;
use App\Support\StaffAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStock extends StatsOverviewWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Stock';

    public static function canView(): bool
    {
        return StaffAccess::canViewInventory();
    }

    protected function getStats(): array
    {
        $summary = app(InventoryReport::class)->summary();
        $filtered = fn (string $status): string => InventoryOverview::getUrl(['filters' => ['stock_status' => ['value' => $status]]]);

        return [
            Stat::make('Low stock', (string) $summary['low_stock'])
                ->color($summary['low_stock'] > 0 ? 'warning' : 'gray')
                ->url($filtered('low_stock')),
            Stat::make('Out of stock', (string) $summary['out_of_stock'])
                ->color($summary['out_of_stock'] > 0 ? 'danger' : 'gray')
                ->url($filtered('out_of_stock')),
            Stat::make('Stock value at cost', 'BDT '.number_format($summary['value_at_cost']))
                ->description(number_format($summary['units']).' units on hand')
                ->url(InventoryReports::getUrl()),
        ];
    }
}
