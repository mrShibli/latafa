<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Support\OrderWorkflowActions;
use App\Models\Order;
use App\Support\BangladeshDistricts;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected ?string $requestedStatus = null;

    protected function getHeaderActions(): array
    {
        return [
            ...OrderWorkflowActions::nextStepActions(),
            OrderWorkflowActions::moreActionGroup([OrderWorkflowActions::deleteAction()]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Order $record */
        $record = $this->getRecord();

        $data['advance_bdt'] = (int) ($data['advance_bdt'] ?? 0);
        $data['subtotal_bdt'] = (int) ($data['subtotal_bdt'] ?? 0);
        $data['shipping_bdt'] = (int) ($data['shipping_bdt'] ?? 0);
        $data['discount_bdt'] = (int) ($data['discount_bdt'] ?? 0);
        $data['total_bdt'] = (int) ($data['total_bdt'] ?? max(
            0,
            $data['subtotal_bdt'] + $data['shipping_bdt'] - $data['discount_bdt']
        ));

        $district = (string) ($data['district'] ?? $record->district);
        $data['is_dhaka_metro'] = $district !== '' && BangladeshDistricts::isDhakaMetro($district);

        $this->requestedStatus = null;
        if (isset($data['status']) && $data['status'] !== $record->status) {
            if (OrderWorkflowActions::canTransitionTo($record, (string) $data['status'])) {
                $this->requestedStatus = (string) $data['status'];
            } else {
                Notification::make()
                    ->title('Invalid status change')
                    ->body('Status can only move forward. Delivered or returned orders cannot be cancelled.')
                    ->danger()
                    ->send();
            }
        }
        unset($data['status']);

        if (($data['payment_status'] ?? null) !== 'refunded') {
            $order = new Order($data);
            $order->syncPaymentStatusFromAdvance();
            $data['payment_status'] = $order->payment_status;
        }

        // Courier fields are API-owned; never overwrite from the form.
        unset(
            $data['courier_provider'],
            $data['consignment_id'],
            $data['courier_status'],
            $data['delivery_fee_bdt'],
            $data['courier_name'],
            $data['courier_tracking_number'],
            $data['courier_tracking_url'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->requestedStatus === null) {
            return;
        }

        /** @var Order $record */
        $record = $this->getRecord();
        OrderWorkflowActions::applyStatusUpdate($record, ['status' => $this->requestedStatus]);
        $this->refreshFormData(['status']);
    }
}
