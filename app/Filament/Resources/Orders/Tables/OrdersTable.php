<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReturnRequest;
use App\Services\Courier\CourierManager;
use App\Services\OrderNotifier;
use App\Support\BangladeshDistricts;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('Order')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->phone),
                TextColumn::make('phone')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('district')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('total_bdt')
                    ->label('Total')
                    ->money('BDT', divideBy: 1)
                    ->sortable(),
                TextColumn::make('advance_bdt')
                    ->label('Advance')
                    ->money('BDT', divideBy: 1)
                    ->sortable(),
                TextColumn::make('due_balance')
                    ->label('Due')
                    ->state(fn (Order $record): int => $record->dueBalance())
                    ->money('BDT', divideBy: 1)
                    ->color(fn (Order $record): string => $record->dueBalance() > 0 ? 'warning' : 'success'),
                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'partial' => 'warning',
                        'refunded' => 'gray',
                        default => 'danger',
                    }),
                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('courier_name')
                    ->label('Courier')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('courier_provider')
                    ->label('Gateway')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('consignment_id')
                    ->label('Consignment')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->copyable(),
                TextColumn::make('courier_status')
                    ->label('Courier status')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('courier_tracking_number')
                    ->label('Tracking #')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('d M Y')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->multiple()
                    ->options(self::statusOptions()),
                SelectFilter::make('payment_status')
                    ->label('Payment')
                    ->multiple()
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partial' => 'Partial',
                        'paid' => 'Paid',
                        'refunded' => 'Refunded',
                    ]),
                SelectFilter::make('payment_method')
                    ->label('Method')
                    ->options([
                        'cod' => 'COD',
                        'bkash' => 'bKash',
                        'nagad' => 'Nagad',
                        'card' => 'Card',
                    ]),
                SelectFilter::make('district')
                    ->options(collect(BangladeshDistricts::all())->flatMap(fn ($items) => $items)->mapWithKeys(fn ($d) => [$d => $d])->all())
                    ->searchable(),
                SelectFilter::make('balance')
                    ->label('Balance')
                    ->options([
                        'due' => 'Has due balance',
                        'cleared' => 'Fully paid / no due',
                        'has_advance' => 'Has advance',
                        'no_advance' => 'No advance',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'due' => $query->whereColumn('advance_bdt', '<', 'total_bdt'),
                            'cleared' => $query->whereColumn('advance_bdt', '>=', 'total_bdt'),
                            'has_advance' => $query->where('advance_bdt', '>', 0),
                            'no_advance' => $query->where(function (Builder $inner): void {
                                $inner->whereNull('advance_bdt')->orWhere('advance_bdt', '<=', 0);
                            }),
                            default => $query,
                        };
                    }),
                Filter::make('placed_between')
                    ->label('Placed between')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->columns(2)
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $inner, $date): Builder => $inner->whereDate('created_at', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $inner, $date): Builder => $inner->whereDate('created_at', '<=', $date)
                            );
                    }),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->persistFiltersInSession()
            ->persistColumnSearchesInSession()
            ->recordActions([
                EditAction::make(),
                Action::make('markPaid')
                    ->label('Mark paid')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->form([
                        TextInput::make('payment_reference')->label('Reference'),
                    ])
                    ->action(function (Order $record, array $data) {
                        $record->update([
                            'payment_status' => 'paid',
                            'advance_bdt' => max((int) $record->advance_bdt, (int) $record->total_bdt),
                            'payment_reference' => $data['payment_reference'] ?? $record->payment_reference,
                        ]);
                        ActivityLog::record('order.marked_paid', $record);
                    }),
                Action::make('assignCourier')
                    ->label('Assign courier')
                    ->icon('heroicon-o-truck')
                    ->color('warning')
                    ->visible(fn (Order $record): bool => $record->canAssignCourier())
                    ->form(function (Order $record): array {
                        $manager = app(CourierManager::class);
                        $options = $manager->assignableOptions();

                        return [
                            Select::make('provider')
                                ->label('Courier gateway')
                                ->options($options)
                                ->required()
                                ->default($manager->defaultProvider())
                                ->helperText($options === []
                                    ? 'Enable Pathao or Steadfast under Delivery Gateways first.'
                                    : 'COD to collect: BDT '.number_format($record->dueBalance())),
                            TextInput::make('amount_to_collect')
                                ->label('Amount to collect (COD)')
                                ->numeric()
                                ->minValue(0)
                                ->default($record->dueBalance())
                                ->required(),
                            TextInput::make('item_weight')
                                ->label('Weight (kg, Pathao)')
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
                                ->body('Configure Delivery Gateways first.')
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

                        Notification::make()
                            ->title($result->ok ? 'Assigned to courier' : 'Courier assignment failed')
                            ->body($result->message.($result->consignmentId ? ' #'.$result->consignmentId : ''))
                            ->{$result->ok ? 'success' : 'danger'}()
                            ->send();
                    }),
                Action::make('refreshCourierStatus')
                    ->label('Refresh courier')
                    ->icon('heroicon-o-arrow-path-rounded-square')
                    ->visible(fn (Order $record): bool => $record->hasCourierConsignment())
                    ->action(function (Order $record): void {
                        $result = app(CourierManager::class)->refreshStatus($record);
                        Notification::make()
                            ->title($result->ok ? 'Courier status updated' : 'Refresh failed')
                            ->body($result->ok
                                ? ('Status: '.($result->status ?? 'unknown'))
                                : $result->message)
                            ->{$result->ok ? 'success' : 'danger'}()
                            ->send();
                    }),
                Action::make('advanceStatus')
                    ->label('Status')
                    ->icon('heroicon-o-arrow-path')
                    ->form([
                        Select::make('status')->options(self::statusOptions())->required(),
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
                ActionGroup::make([
                    Action::make('recordAdvance')
                        ->label('Record advance')
                        ->icon('heroicon-o-banknotes')
                        ->form([
                            TextInput::make('advance_bdt')
                                ->label('Advance paid (BDT)')
                                ->numeric()
                                ->required()
                                ->minValue(0)
                                ->default(fn (Order $record) => $record->advance_bdt),
                            TextInput::make('payment_reference')->label('Reference'),
                        ])
                        ->action(function (Order $record, array $data) {
                            $record->advance_bdt = (int) $data['advance_bdt'];
                            if (! empty($data['payment_reference'])) {
                                $record->payment_reference = $data['payment_reference'];
                            }
                            $record->syncPaymentStatusFromAdvance();
                            $record->save();
                            ActivityLog::record('order.advance_recorded', $record, $data);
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
                    ->label('More')
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->button()
                    ->outlined(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'pending_confirmation' => 'Pending confirmation',
            'processing' => 'Processing',
            'quality_checked' => 'Quality checked',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
        ];
    }
}
