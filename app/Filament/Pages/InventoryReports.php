<?php

namespace App\Filament\Pages;

use App\Services\InventoryReport;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class InventoryReports extends Page
{
    /** @var array<int, string> */
    public const PERIODS = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    public const SLOW_MOVER_DAYS = 60;

    protected string $view = 'filament.pages.inventory-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Stock reports';

    protected static ?string $title = 'Stock reports';

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'inventory/reports';

    #[Url]
    public int $days = 30;

    public static function canAccess(): bool
    {
        return StaffAccess::canViewInventory();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $days = array_key_exists($this->days, self::PERIODS) ? $this->days : 30;
        $from = now()->subDays($days)->startOfDay();
        $report = app(InventoryReport::class);

        return [
            'periods' => self::PERIODS,
            'totals' => $report->periodTotals($from),
            'bestSellers' => $report->bestSellers($from),
            'slowMovers' => $report->slowMovers(self::SLOW_MOVER_DAYS),
            'outOfStock' => $report->productsWithStatus('out_of_stock'),
            'lowStock' => $report->productsWithStatus('low_stock'),
            'slowMoverDays' => self::SLOW_MOVER_DAYS,
        ];
    }
}
