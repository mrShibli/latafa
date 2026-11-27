<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Services\OrderNotifier;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('district')->toggleable(),
                TextColumn::make('total_bdt')->label('Total')->money('BDT', divideBy: 1)->sortable(),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('payment_status')->badge(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending_confirmation' => 'Pending confirmation',
                    'processing' => 'Processing',
                    'quality_checked' => 'Quality checked',
                    'shipped' => 'Shipped',
                    'delivered' => 'Delivered',
                    'cancelled' => 'Cancelled',
                    'returned' => 'Returned',
                ]),
                SelectFilter::make('payment_status')->options([
                    'unpaid' => 'Unpaid',
                    'paid' => 'Paid',
                    'refunded' => 'Refunded',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('markPaid')
                    ->label('Mark paid')
                    ->form([TextInput::make('payment_reference')])
                    ->action(function (Order $record, array $data) {
                        $record->update([
                            'payment_status' => 'paid',
                            'payment_reference' => $data['payment_reference'] ?? null,
                        ]);
                        ActivityLog::record('order.marked_paid', $record);
                    }),
                Action::make('advanceStatus')
                    ->label('Advance status')
                    ->form([
                        Select::make('status')->options([
                            'pending_confirmation' => 'Pending confirmation',
                            'processing' => 'Processing',
                            'quality_checked' => 'Quality checked',
                            'shipped' => 'Shipped',
                            'delivered' => 'Delivered',
                            'cancelled' => 'Cancelled',
                        ])->required(),
                        TextInput::make('courier_name'),
                        TextInput::make('courier_tracking_number'),
                        TextInput::make('courier_tracking_url')->url(),
                    ])
                    ->fillForm(fn (Order $record) => [
                        'status' => $record->status,
                        'courier_name' => $record->courier_name,
                        'courier_tracking_number' => $record->courier_tracking_number,
                        'courier_tracking_url' => $record->courier_tracking_url,
                    ])
                    ->action(function (Order $record, array $data) {
                        $updates = [
                            'status' => $data['status'],
                            'courier_name' => $data['courier_name'] ?? $record->courier_name,
                            'courier_tracking_number' => $data['courier_tracking_number'] ?? $record->courier_tracking_number,
                            'courier_tracking_url' => $data['courier_tracking_url'] ?? $record->courier_tracking_url,
                        ];

                        if ($data['status'] === 'quality_checked' && ! $record->quality_checked_at) {
                            $updates['quality_checked_at'] = now();
                        }
                        if ($data['status'] === 'shipped') {
                            $updates['handed_to_courier_at'] = $record->handed_to_courier_at ?? now();
                        }
                        if ($data['status'] === 'delivered') {
                            $updates['delivered_at'] = $record->delivered_at ?? now();
                        }
                        if ($data['status'] === 'cancelled' && $record->status !== 'cancelled') {
                            foreach ($record->items as $item) {
                                if ($item->product_id) {
                                    Product::query()->find($item->product_id)?->adjustStock(
                                        $item->quantity,
                                        'cancel_restore',
                                        'Order cancelled',
                                        $record->id
                                    );
                                }
                            }
                        }

                        $record->update($updates);
                        ActivityLog::record('order.status', $record, $updates);
                    }),
                Action::make('createReturn')
                    ->label('Return')
                    ->form([
                        Select::make('type')->options(['return' => 'Return', 'exchange' => 'Exchange'])->default('return'),
                        Textarea::make('reason'),
                    ])
                    ->action(function (Order $record, array $data) {
                        ReturnRequest::query()->create([
                            'order_id' => $record->id,
                            'type' => $data['type'],
                            'reason' => $data['reason'] ?? null,
                            'status' => 'pending',
                        ]);
                    }),
                Action::make('approveReturn')
                    ->label('Approve return')
                    ->visible(fn (Order $record) => $record->returnRequests()->where('status', 'pending')->exists())
                    ->requiresConfirmation()
                    ->action(function (Order $record) {
                        $pending = $record->returnRequests()->where('status', 'pending')->get();
                        foreach ($pending as $ret) {
                            $ret->update(['status' => 'approved', 'admin_notes' => 'Approved via admin']);
                        }
                        foreach ($record->items as $item) {
                            if ($item->product_id) {
                                Product::query()->find($item->product_id)?->adjustStock(
                                    $item->quantity,
                                    'return_restore',
                                    'Return approved',
                                    $record->id
                                );
                            }
                        }
                        $record->update(['status' => 'returned', 'payment_status' => 'refunded']);
                        ActivityLog::record('order.return_approved', $record);
                    }),
                Action::make('invoice')
                    ->label('Invoice')
                    ->action(function (Order $record) {
                        $record->load('items');

                        return response()->streamDownload(
                            fn () => print view('admin.orders.invoice', ['order' => $record])->render(),
                            $record->number.'-invoice.html'
                        );
                    }),
                Action::make('packingSlip')
                    ->label('Packing slip')
                    ->action(function (Order $record) {
                        $record->load('items');

                        return response()->streamDownload(
                            fn () => print view('admin.orders.packing-slip', ['order' => $record])->render(),
                            $record->number.'-packing-slip.html'
                        );
                    }),
                Action::make('resendNotification')
                    ->label('Resend notification')
                    ->form([
                        Select::make('template')->options([
                            'notify_order_placed' => 'Order placed',
                            'notify_shipped' => 'Shipped',
                            'notify_delivered' => 'Delivered',
                            'notify_cancelled' => 'Cancelled',
                        ])->default('notify_order_placed')->required(),
                    ])
                    ->action(function (Order $record, array $data) {
                        OrderNotifier::send($record, $data['template']);
                        ActivityLog::record('order.notification_resent', $record, $data);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }
}
