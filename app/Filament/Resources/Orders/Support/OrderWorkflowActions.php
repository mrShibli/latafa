<?php

namespace App\Filament\Resources\Orders\Support;

use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\Courier\CourierManager;
use App\Services\DeliveryReport;
use App\Services\InventoryService;
use App\Services\OrderNotifier;
use App\Services\OrderStatusService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderWorkflowActions
{
    /**
     * @return array<string, int>
     */
    public static function statusRank(): array
    {
        return OrderStatusService::STATUS_RANK;
    }

    public static function canTransitionTo(Order $order, string $next): bool
    {
        return OrderStatusService::canTransition($order, $next);
    }

    /**
     * The one workflow step that moves this order forward, shown as the main button.
     */
    public static function nextStep(Order $order): ?string
    {
        return match (true) {
            $order->status === 'pending_confirmation' => 'confirmOrder',
            $order->status === 'processing' => 'markQualityChecked',
            $order->status === 'quality_checked' && $order->canAssignCourier() => 'assignCourier',
            default => null,
        };
    }

    /**
     * @return list<Action>
     */
    public static function nextStepActions(): array
    {
        return collect([self::confirmAction(), self::markQualityCheckedAction(), self::assignCourierAction()])
            ->map(fn (Action $action): Action => $action
                ->visible(fn (Order $record): bool => self::nextStep($record) === $action->getName())
                ->button())
            ->all();
    }

    /**
     * Everything else for an order, grouped by job. Sections render with dividers.
     *
     * @param  list<Action>  $extraDanger
     */
    public static function moreActionGroup(array $extraDanger = []): ActionGroup
    {
        return ActionGroup::make([
            ActionGroup::make([
                self::markPaidAction(),
                self::recordAdvanceAction(),
            ])->dropdown(false),
            ActionGroup::make([
                self::assignCourierAction('assignCourierNow')
                    ->label('Assign courier (skip QC)')
                    ->visible(fn (Order $record): bool => $record->canAssignCourier() && self::nextStep($record) !== 'assignCourier'),
                self::refreshCourierAction(),
                self::updateStatusAction(),
            ])->dropdown(false),
            ActionGroup::make([
                self::invoiceAction(),
                self::packingSlipAction(),
            ])->dropdown(false),
            ActionGroup::make([
                self::resendNotificationAction(),
            ])->dropdown(false),
            ActionGroup::make([
                self::createReturnAction(),
                self::receiveReturnAction(),
            ])->dropdown(false),
            ...($extraDanger === [] ? [] : [ActionGroup::make($extraDanger)->dropdown(false)]),
        ])
            ->label('More')
            ->icon('heroicon-m-ellipsis-vertical')
            ->button()
            ->outlined()
            ->color('gray')
            ->tooltip('Payment, fulfilment, documents, notifications, returns');
    }

    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Order $record): bool => ! $record->holdsStock())
            ->modalDescription('Only orders whose stock has been returned can be deleted.');
    }

    public static function updateStatusAction(): Action
    {
        return Action::make('advanceStatus')
            ->label('Update status')
            ->icon('heroicon-o-arrow-path')
            ->schema([
                Select::make('status')->options(OrdersTable::statusOptions())->required(),
            ])
            ->fillForm(fn (Order $record): array => ['status' => $record->status])
            ->action(fn (Order $record, array $data) => self::applyStatusUpdate($record, $data));
    }

    public static function markPaidAction(): Action
    {
        return Action::make('markPaid')
            ->label('Mark paid')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Order $record): bool => $record->payment_status !== 'paid')
            ->schema([
                TextInput::make('payment_reference')->label('Reference'),
            ])
            ->action(function (Order $record, array $data): void {
                $record->update([
                    'payment_status' => 'paid',
                    'advance_bdt' => max((int) $record->advance_bdt, (int) $record->total_bdt),
                    'payment_reference' => $data['payment_reference'] ?? $record->payment_reference,
                ]);
                ActivityLog::record('order.marked_paid', $record);
            });
    }

    public static function recordAdvanceAction(): Action
    {
        return Action::make('recordAdvance')
            ->label('Record advance')
            ->icon('heroicon-o-banknotes')
            ->schema([
                TextInput::make('advance_bdt')
                    ->label('Advance paid (BDT)')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->default(fn (Order $record) => $record->advance_bdt),
                TextInput::make('payment_reference')->label('Reference'),
            ])
            ->action(function (Order $record, array $data): void {
                $record->advance_bdt = (int) $data['advance_bdt'];
                if (! empty($data['payment_reference'])) {
                    $record->payment_reference = $data['payment_reference'];
                }
                $record->syncPaymentStatusFromAdvance();
                $record->save();
                ActivityLog::record('order.advance_recorded', $record, $data);
            });
    }

    public static function createReturnAction(): Action
    {
        return Action::make('createReturn')
            ->label('Open return / exchange')
            ->icon('heroicon-o-arrows-right-left')
            ->schema([
                Select::make('type')->options(['return' => 'Return', 'exchange' => 'Exchange'])->default('return'),
                Textarea::make('reason'),
            ])
            ->action(function (Order $record, array $data): void {
                ReturnRequest::query()->create([
                    'order_id' => $record->id,
                    'type' => $data['type'],
                    'reason' => $data['reason'] ?? null,
                    'status' => 'pending',
                ]);
            });
    }

    public static function invoiceAction(): Action
    {
        return Action::make('invoice')
            ->label('Invoice PDF')
            ->icon('heroicon-o-document-text')
            ->action(function (Order $record): StreamedResponse {
                $record->load('items');
                $pdf = Pdf::loadView('admin.orders.invoice', ['order' => $record])
                    ->setPaper('a4', 'portrait');

                return response()->streamDownload(fn () => print $pdf->output(), $record->number.'-invoice.pdf');
            });
    }

    public static function packingSlipAction(): Action
    {
        return Action::make('packingSlip')
            ->label('Packing slip PDF')
            ->icon('heroicon-o-clipboard-document-list')
            ->action(function (Order $record): StreamedResponse {
                $record->load('items');
                // Compact A6 so the slip fits inside a parcel sleeve.
                $pdf = Pdf::loadView('admin.orders.packing-slip', ['order' => $record])
                    ->setPaper('a6', 'portrait');

                return response()->streamDownload(fn () => print $pdf->output(), $record->number.'-packing-slip.pdf');
            });
    }

    public static function resendNotificationAction(): Action
    {
        return Action::make('resendNotification')
            ->label('Resend notification')
            ->icon('heroicon-o-bell')
            ->schema([
                Select::make('template')->options([
                    'notify_order_placed' => 'Order placed',
                    'notify_shipped' => 'Shipped',
                    'notify_delivered' => 'Delivered',
                    'notify_cancelled' => 'Cancelled',
                ])->default('notify_order_placed')->required(),
            ])
            ->action(function (Order $record, array $data): void {
                OrderNotifier::send($record, $data['template']);
                ActivityLog::record('order.notification_resent', $record, $data);
            });
    }

    public static function confirmAction(): Action
    {
        return Action::make('confirmOrder')
            ->label('Confirm order')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Order $record): bool => $record->status === 'pending_confirmation')
            ->modalHeading('Confirm order')
            ->modalDescription('Moves the order to Processing and optionally selects the courier carrier.')
            ->form(function (Order $record): array {
                $manager = app(CourierManager::class);
                $options = self::courierOptionsWithWallet();

                if ($options === []) {
                    return [];
                }

                return [
                    Select::make('courier_provider')
                        ->label('Preferred courier carrier')
                        ->options($options)
                        ->default($record->courier_provider ?: $manager->defaultProvider())
                        ->placeholder('Choose later')
                        ->helperText('Pre-selects this carrier on the order. You can dispatch after QC or immediately below.'),
                    Toggle::make('assign_courier_now')
                        ->label('Dispatch to selected courier immediately (skip QC)')
                        ->default(false)
                        ->helperText('Turn on to create the courier consignment right away.'),
                ];
            })
            ->action(function (Order $record, array $data): void {
                app(OrderStatusService::class)->transition($record, 'processing');

                $provider = filled($data['courier_provider'] ?? null) ? (string) $data['courier_provider'] : null;
                $manager = app(CourierManager::class);

                if ($provider !== null && array_key_exists($provider, $manager->all())) {
                    $record->update([
                        'courier_provider' => $provider,
                        'courier_name' => $manager->gateway($provider)->label(),
                    ]);
                }

                ActivityLog::record('order.confirmed', $record, array_filter([
                    'courier_provider' => $provider,
                ]));
                OrderNotifier::send($record, 'notify_order_placed');

                if (! empty($data['assign_courier_now']) && $provider !== null) {
                    $result = $manager->assign($record->fresh(), $provider, [
                        'amount_to_collect' => $record->dueBalance(),
                        'cod_amount' => $record->dueBalance(),
                        'note' => $record->delivery_note,
                    ]);

                    if ($result->ok) {
                        OrderNotifier::send($record->fresh(), 'notify_shipped');
                        Notification::make()
                            ->title('Order confirmed & assigned to courier')
                            ->body($result->message.($result->consignmentId ? ' #'.$result->consignmentId : ''))
                            ->success()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title('Order confirmed, courier dispatch failed')
                        ->body($result->message)
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Order confirmed')
                    ->body($provider !== null ? 'Preferred carrier set to '.$manager->gateway($provider)->label().'.' : null)
                    ->success()
                    ->send();
            });
    }

    public static function markQualityCheckedAction(): Action
    {
        return Action::make('markQualityChecked')
            ->label('Mark QC')
            ->icon('heroicon-o-shield-check')
            ->visible(fn (Order $record): bool => $record->status === 'processing')
            ->requiresConfirmation()
            ->action(function (Order $record): void {
                app(OrderStatusService::class)->transition($record, 'quality_checked');
                ActivityLog::record('order.quality_checked', $record);
                Notification::make()->title('Marked quality checked')->success()->send();
            });
    }

    public static function assignCourierAction(string $name = 'assignCourier'): Action
    {
        return Action::make($name)
            ->label('Assign courier')
            ->icon('heroicon-o-truck')
            ->color('warning')
            ->visible(fn (Order $record): bool => $record->canAssignCourier())
            ->form(function (Order $record): array {
                $manager = app(CourierManager::class);
                $options = self::courierOptionsWithWallet();

                return [
                    Select::make('provider')
                        ->label('Courier gateway')
                        ->options($options)
                        ->required()
                        ->default($record->courier_provider ?: $manager->defaultProvider())
                        ->helperText($options === []
                            ? 'Enable a courier under Delivery → Couriers & charges first.'
                            : 'COD to collect: BDT '.number_format($record->dueBalance())),
                    TextInput::make('amount_to_collect')
                        ->label('Amount to collect (COD)')
                        ->numeric()
                        ->minValue(0)
                        ->default($record->dueBalance())
                        ->required(),
                    TextInput::make('item_weight')
                        ->label('Weight (kg, Pathao / Carrybee)')
                        ->numeric()
                        ->minValue(0.5)
                        ->maxValue(10)
                        ->step(0.1)
                        ->default(0.5),
                    Textarea::make('note')
                        ->label('Rider note')
                        ->rows(2)
                        ->default($record->delivery_note),
                ];
            })
            ->action(function (Order $record, array $data): void {
                $options = app(CourierManager::class)->assignableOptions();
                if ($options === []) {
                    Notification::make()
                        ->title('No courier enabled')
                        ->body('Set up a courier under Delivery → Couriers & charges first.')
                        ->danger()
                        ->send();

                    return;
                }

                $result = app(CourierManager::class)->assign($record, (string) $data['provider'], [
                    'amount_to_collect' => (int) $data['amount_to_collect'],
                    'cod_amount' => (int) $data['amount_to_collect'],
                    'item_weight' => (float) ($data['item_weight'] ?? 0.5),
                    'note' => $data['note'] ?? null,
                ]);

                if ($result->ok) {
                    OrderNotifier::send($record->fresh(), 'notify_shipped');
                }

                Notification::make()
                    ->title($result->ok ? 'Assigned to courier' : 'Courier assignment failed')
                    ->body($result->message.($result->consignmentId ? ' #'.$result->consignmentId : ''))
                    ->{$result->ok ? 'success' : 'danger'}()
                    ->send();
            });
    }

    public static function refreshCourierAction(): Action
    {
        return Action::make('refreshCourierStatus')
            ->label('Refresh courier')
            ->icon('heroicon-o-arrow-path-rounded-square')
            ->visible(fn (Order $record): bool => $record->hasCourierConsignment())
            ->action(function (Order $record): void {
                $result = app(CourierManager::class)->refreshStatus($record);
                $fresh = $record->fresh();

                if ($result->ok && $fresh && $fresh->status === 'delivered') {
                    OrderNotifier::send($fresh, 'notify_delivered');
                }

                Notification::make()
                    ->title($result->ok ? 'Courier status updated' : 'Refresh failed')
                    ->body($result->ok
                        ? ('Status: '.($result->status ?? 'unknown'))
                        : $result->message)
                    ->{$result->ok ? 'success' : 'danger'}()
                    ->send();
            });
    }

    public static function receiveReturnAction(): Action
    {
        return Action::make('receiveReturn')
            ->label('Receive return')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->modalDescription('Count what physically came back. Sellable units go back into stock; damaged units are logged only.')
            ->visible(fn (Order $record): bool => $record->holdsStock()
                && in_array($record->status, ['shipped', 'delivered', 'returned'], true))
            ->schema(function (Order $record): array {
                $fields = [];
                foreach ($record->items as $item) {
                    $remaining = max(0, $item->quantity - $item->restocked_qty - $item->damaged_qty);
                    if ($remaining === 0) {
                        continue;
                    }
                    $fields[] = Fieldset::make('item_'.$item->id)
                        ->label($item->product_name.' · '.$remaining.' to receive')
                        ->schema([
                            TextInput::make("lines.{$item->id}.sellable")
                                ->label('Sellable')
                                ->numeric()->minValue(0)->maxValue($remaining)
                                ->default($remaining)->required(),
                            TextInput::make("lines.{$item->id}.damaged")
                                ->label('Damaged')
                                ->numeric()->minValue(0)->maxValue($remaining)
                                ->default(0)->required(),
                        ])->columns(2);
                }

                return [
                    ...$fields,
                    Textarea::make('note')->label('Note')->rows(2),
                    Toggle::make('mark_refunded')
                        ->label('Mark payment as refunded')
                        ->default(false),
                ];
            })
            ->action(function (Order $record, array $data): void {
                try {
                    app(InventoryService::class)->receiveReturn($record, $data['lines'] ?? [], $data['note'] ?? null);
                } catch (\InvalidArgumentException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                app(OrderStatusService::class)->transition($record, 'returned');
                if ($data['mark_refunded'] ?? false) {
                    $record->update(['payment_status' => 'refunded']);
                }
                $record->returnRequests()->where('status', 'pending')->update([
                    'status' => 'approved',
                    'admin_notes' => 'Received via admin',
                ]);
                ActivityLog::record('order.return_received', $record, ['lines' => $data['lines'] ?? []]);
                Notification::make()->title('Return received')->success()->send();
            });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function applyStatusUpdate(Order $record, array $data): void
    {
        $next = (string) $data['status'];
        $previous = $record->status;

        if (! app(OrderStatusService::class)->transition($record, $next)) {
            Notification::make()
                ->title('Invalid status change')
                ->body('Status can only move forward. Delivered or returned orders cannot be cancelled.')
                ->danger()
                ->send();

            return;
        }

        if ($previous === $next) {
            return;
        }

        $template = match ($next) {
            'shipped' => 'notify_shipped',
            'delivered' => 'notify_delivered',
            'cancelled' => 'notify_cancelled',
            default => null,
        };

        if ($template) {
            OrderNotifier::send($record->fresh(), $template);
        }
    }

    /**
     * Courier choices with their cached wallet balance, so staff see it before assigning.
     *
     * @return array<string, string>
     */
    public static function courierOptionsWithWallet(): array
    {
        $report = app(DeliveryReport::class);
        $threshold = DeliveryReport::lowWalletThreshold();

        return collect(app(CourierManager::class)->assignableOptions())
            ->map(function (string $label, string $name) use ($report, $threshold): string {
                $wallet = $report->walletBalance($name);
                if (! $wallet->ok || $wallet->balance === null) {
                    return $label;
                }

                return $label.' · wallet BDT '.number_format($wallet->balance).($wallet->balance < $threshold ? ' (low)' : '');
            })
            ->all();
    }

    public static function bulkAssignCourierAction(): BulkAction
    {
        return BulkAction::make('bulkAssignCourier')
            ->label('Assign courier')
            ->icon('heroicon-o-truck')
            ->color('warning')
            ->schema(fn (): array => [
                Select::make('provider')
                    ->label('Courier')
                    ->options(self::courierOptionsWithWallet())
                    ->default(app(CourierManager::class)->defaultProvider())
                    ->helperText('Each order is sent with its own amount to collect and rider note. Orders that are not processing or quality checked, or already have a courier, are skipped.')
                    ->required(),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                $assignable = $records->filter(fn (Order $order): bool => $order->canAssignCourier());
                $result = app(DeliveryReport::class)->bulkAssign($assignable, (string) $data['provider']);
                $skipped = $records->count() - $assignable->count();

                $lines = collect($result['failed'])->map(fn (string $message, string $number): string => "{$number}: {$message}")->values();
                if ($skipped > 0) {
                    $lines->prepend("{$skipped} order(s) skipped (wrong status or already assigned).");
                }

                Notification::make()
                    ->title(count($result['assigned']).' order(s) sent to the courier')
                    ->body($lines->isEmpty() ? null : $lines->join("\n"))
                    ->{$result['failed'] === [] ? 'success' : 'warning'}()
                    ->persistent($result['failed'] !== [])
                    ->send();
            });
    }

    public static function bulkPackingSlipsAction(): BulkAction
    {
        return BulkAction::make('bulkPackingSlips')
            ->label('Print packing slips')
            ->icon('heroicon-o-printer')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): StreamedResponse {
                $records->load('items');
                $pdf = Pdf::loadView('admin.orders.packing-slips', ['orders' => $records])
                    ->setPaper('a6', 'portrait');

                return response()->streamDownload(
                    fn () => print $pdf->output(),
                    'packing-slips-'.now()->format('Y-m-d-His').'.pdf'
                );
            });
    }

    public static function bulkSettleCodAction(): BulkAction
    {
        return BulkAction::make('settleCod')
            ->label('Mark money received')
            ->icon('heroicon-o-banknotes')
            ->schema([
                TextInput::make('reference')->label('Payment reference')->placeholder('Courier invoice or transfer ID'),
            ])
            ->modalDescription('Each delivered order is marked with the amount the courier owes for it. Orders that are not delivered or already settled are skipped.')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                $count = app(DeliveryReport::class)->settle($records, $data['reference'] ?? null);

                Notification::make()
                    ->title($count.' order(s) marked as money received')
                    ->body($count < $records->count() ? ($records->count() - $count).' skipped (not delivered or already settled).' : null)
                    ->success()
                    ->send();
            });
    }
}
