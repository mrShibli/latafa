<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['advance_bdt'] = (int) ($data['advance_bdt'] ?? 0);
        $data['subtotal_bdt'] = (int) ($data['subtotal_bdt'] ?? 0);
        $data['shipping_bdt'] = (int) ($data['shipping_bdt'] ?? 0);
        $data['discount_bdt'] = (int) ($data['discount_bdt'] ?? 0);
        $data['total_bdt'] = (int) ($data['total_bdt'] ?? max(
            0,
            $data['subtotal_bdt'] + $data['shipping_bdt'] - $data['discount_bdt']
        ));

        if (($data['payment_status'] ?? null) !== 'refunded') {
            $order = new Order($data);
            $order->syncPaymentStatusFromAdvance();
            $data['payment_status'] = $order->payment_status;
        }

        return $data;
    }
}
