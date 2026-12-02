<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\StockAlert;
use App\Support\StaffAccess;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardToDo extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'To do';

    public static function canView(): bool
    {
        return StaffAccess::canHandleInbox();
    }

    protected function getStats(): array
    {
        $stats = [];

        if (StaffAccess::canManageOrders()) {
            foreach (['to_confirm', 'to_pack', 'to_ship'] as $queue) {
                $count = Order::query()->whereIn('status', ListOrders::QUEUES[$queue]['statuses'])->count();
                $stats[] = Stat::make(ListOrders::QUEUES[$queue]['label'], (string) $count)
                    ->color($count > 0 ? 'warning' : 'gray')
                    ->url(OrderResource::getUrl('index', ['tab' => $queue]));
            }
        }

        $messages = ContactMessage::query()->where('status', ContactMessage::STATUS_NEW)->count();
        $stats[] = Stat::make('New messages', (string) $messages)
            ->description($messages > 0 ? 'Open unread messages' : 'No unread messages')
            ->url(ContactMessageResource::getUrl('index', ['tab' => 'new']));

        $alertsReady = StockAlert::query()->where('status', StockAlert::STATUS_READY)->count();
        $stats[] = Stat::make('Alerts ready to send', (string) $alertsReady)
            ->description('Back in stock, customer not told yet')
            ->url(StockAlertResource::getUrl('index', ['tab' => StockAlert::STATUS_READY]));

        return $stats;
    }
}
