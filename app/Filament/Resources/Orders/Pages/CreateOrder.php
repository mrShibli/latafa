<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\InventoryService;
use App\Support\BangladeshDistricts;
use Filament\Notifications\Notification;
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
        // Line items are persisted via the repeater relationship, not mass-assignment.
        unset($data['items']);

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

        $district = (string) ($data['district'] ?? '');
        $data['is_dhaka_metro'] = $district !== '' && BangladeshDistricts::isDhakaMetro($district);

        $order = new Order($data);
        $order->syncPaymentStatusFromAdvance();
        $data['payment_status'] = $order->payment_status;

        return $data;
    }

    /**
     * Line items are saved after the order row; then hold stock and sync totals.
     * Filament already wraps create in a DB transaction — halt(true) rolls it back on stock failure.
     */
    protected function afterCreate(): void
    {
        /** @var Order $order */
        $order = $this->getRecord();

        try {
            $order->recalculateTotals();
            app(InventoryService::class)->deductForOrder($order->fresh(['items']));
        } catch (InsufficientStockException $exception) {
            Notification::make()
                ->title('Not enough stock')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            $this->halt(shouldRollbackDatabaseTransaction: true);
        }
    }
}
