<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Filament\Resources\Customers\Tables\CustomersTable;
use App\Filament\Resources\Orders\Support\OrderWorkflowActions;
use App\Models\Order;
use App\Support\BangladeshDistricts;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
                Filter::make('has_waiting_stock_alert')
                    ->label('Customer has a waiting stock alert')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereExists(CustomersTable::openAlertsFor('orders')->toBase())),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->persistFiltersInSession()
            ->persistColumnSearchesInSession()
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Edit order'),
                ...OrderWorkflowActions::nextStepActions(),
                OrderWorkflowActions::moreActionGroup(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    OrderWorkflowActions::bulkAssignCourierAction(),
                    OrderWorkflowActions::bulkPackingSlipsAction(),
                    OrderWorkflowActions::bulkSettleCodAction(),
                ]),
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
