<?php

namespace App\Support;

use App\Filament\Pages\Dashboard;
use App\Filament\Pages\InventoryOverview;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Order;
use Filament\Support\Icons\Heroicon;

/**
 * The phone and tablet tab bar in the admin: Home, Orders, Stock, Inbox, then "More" for the full menu.
 */
class AdminBottomTabs
{
    /**
     * @return list<array{label: string, icon: Heroicon, url: string, active: bool, badge: ?string}>
     */
    public static function items(): array
    {
        $current = request()->url();
        $tabs = [];

        $tabs[] = ['label' => 'Home', 'icon' => Heroicon::OutlinedHome, 'url' => Dashboard::getUrl(), 'active' => request()->routeIs('filament.admin.pages.dashboard'), 'badge' => null];

        if (OrderResource::canAccess()) {
            $url = OrderResource::getUrl('index');
            $toConfirm = Order::query()->whereIn('status', ListOrders::QUEUES['to_confirm']['statuses'])->count();
            $tabs[] = [
                'label' => 'Orders',
                'icon' => Heroicon::OutlinedShoppingBag,
                'url' => $toConfirm > 0 ? $url.'?tab=to_confirm' : $url,
                'active' => str_starts_with($current, $url),
                'badge' => $toConfirm > 0 ? (string) $toConfirm : null,
            ];
        }

        if (InventoryOverview::canAccess()) {
            $url = InventoryOverview::getUrl();
            $tabs[] = ['label' => 'Stock', 'icon' => Heroicon::OutlinedCube, 'url' => $url, 'active' => str_starts_with($current, $url), 'badge' => null];
        }

        if (ContactMessageResource::canAccess()) {
            $url = ContactMessageResource::getUrl('index');
            $tabs[] = ['label' => 'Inbox', 'icon' => Heroicon::OutlinedInbox, 'url' => $url, 'active' => str_starts_with($current, $url), 'badge' => ContactMessageResource::getNavigationBadge()];
        }

        return $tabs;
    }
}
