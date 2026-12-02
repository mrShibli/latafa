<?php

namespace App\Listeners;

use App\Events\ProductBackInStock;
use App\Models\ActivityLog;
use App\Services\StockAlertNotifier;

class SendBackInStockAlerts
{
    public function __construct(protected StockAlertNotifier $notifier) {}

    public function handle(ProductBackInStock $event): void
    {
        $result = $this->notifier->productBackInStock($event->product);

        if ($result['ready'] + $result['emailed'] > 0) {
            ActivityLog::record('stock_alerts.back_in_stock', $event->product, $result);
        }
    }
}
