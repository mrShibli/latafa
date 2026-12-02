<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\InventoryService;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['number'] ?? null)) {
            $data['number'] = Order::generateNumber();
        }

        $data['advance_bdt'] = (int) ($data['advance_bdt'] ?? 0);
        $data['subtotal_bdt'] = (int) ($data['subtotal_bdt'] ?? 0);
        $data['shipping_bdt'] = (int) ($data['shipping_bdt'] ?? 0);
        $data['discount_bdt'] = (int) ($data['discount_bdt'] ?? 0);
        $data['total_bdt'] = (int) ($data['total_bdt'] ?? max(
            0,
            $data['subtotal_bdt'] + $data['shipping_bdt'] - $data['discount_bdt']
        ));

        $order = new Order($data);
        $order->syncPaymentStatusFromAdvance();
        $data['payment_status'] = $order->payment_status;

        return $data;
    }

    /**
     * Starts the stock hold so line items added afterwards deduct stock as they are added.
     */
    protected function afterCreate(): void
    {
        app(InventoryService::class)->deductForOrder($this->getRecord());
    }
}
