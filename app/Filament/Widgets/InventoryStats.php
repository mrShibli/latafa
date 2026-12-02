<?php

namespace App\Filament\Widgets;

use App\Services\InventoryReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class InventoryStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $summary = app(InventoryReport::class)->summary();
        $money = fn (int $value): string => 'BDT '.number_format($value);

        return [
            Stat::make('In stock', (string) $summary['in_stock'])->color('success'),
            Stat::make('Low stock', (string) $summary['low_stock'])->color('warning'),
            Stat::make('Out of stock', (string) $summary['out_of_stock'])->color('danger'),
            Stat::make('Not tracked', (string) $summary['untracked']),
            Stat::make('Units on hand', number_format($summary['units'])),
            Stat::make('Value at cost', $money($summary['value_at_cost']))
                ->description($summary['missing_cost'] > 0
                    ? $summary['missing_cost'].' product(s) have no cost price and are not counted'
                    : 'All stocked products have a cost price')
                ->descriptionColor($summary['missing_cost'] > 0 ? 'warning' : 'success'),
            Stat::make('Value at selling price', $money($summary['value_at_price'])),
            Stat::make('Expected margin', $money($summary['expected_margin']))
                ->description('Selling value minus cost, products with a cost price only'),
        ];
    }
}
