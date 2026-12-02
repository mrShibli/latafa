<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Models\StockAlert;
use App\Models\User;
use App\Models\Wishlist;
use App\Support\StaffAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class DashboardCustomers extends StatsOverviewWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Customers';

    public static function canView(): bool
    {
        return StaffAccess::canManageCustomers();
    }

    protected function getStats(): array
    {
        $customers = User::query()->where(fn (Builder $query) => $query->whereNull('role')->orWhere('role', ''));
        $customersUrl = CustomerResource::getUrl('index');

        return [
            Stat::make('Customers', number_format((clone $customers)->count()))->url($customersUrl),
            Stat::make('New this week', number_format((clone $customers)->where('created_at', '>=', now()->subDays(7))->count()))
                ->url($customersUrl),
            Stat::make('Waiting for restock', number_format(StockAlert::query()->where('status', StockAlert::STATUS_WAITING)->count()))
                ->url(StockAlertResource::getUrl('index', ['tab' => StockAlert::STATUS_WAITING])),
            Stat::make('Wishlist saves', number_format(Wishlist::query()->count())),
        ];
    }
}
