<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Support\OrderWorkflowActions;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Models\Order;
use App\Services\Courier\CourierManager;
use App\Services\DeliveryReport;
use App\Support\CsvExport;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliveryCostReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Delivery & COD';

    protected static ?string $title = 'Delivery cost & COD settlement';

    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'delivery/report';

    public static function canAccess(): bool
    {
        return StaffAccess::canManageOrders();
    }

    public static function getNavigationBadge(): ?string
    {
        $count = app(DeliveryReport::class)->unsettledCodQuery()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Delivered orders waiting for courier money';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->exportCsv()),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Monthly delivery cost')
                ->description('What customers paid for delivery compared with what the courier charged, by month the parcel was handed over.')
                ->collapsible()
                ->schema([
                    View::make('filament.pages.delivery-monthly-costs')
                        ->viewData(fn (): array => [
                            'rows' => app(DeliveryReport::class)->monthlyCosts(),
                            'labels' => $this->courierLabels(),
                        ]),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()->whereNotNull('courier_provider'))
            ->defaultSort('handed_to_courier_at', 'desc')
            ->searchPlaceholder('Search order number or consignment')
            ->columns([
                TextColumn::make('number')
                    ->label('Order')
                    ->searchable()
                    ->url(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record])),
                TextColumn::make('handed_to_courier_at')->label('Handed over')->date('d M Y')->sortable(),
                TextColumn::make('courier_provider')
                    ->label('Courier')
                    ->formatStateUsing(fn (string $state): string => $this->courierLabels()[$state] ?? $state),
                TextColumn::make('consignment_id')->label('Consignment')->searchable()->toggleable()->copyable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => OrdersTable::statusOptions()[$state] ?? $state),
                TextColumn::make('shipping_bdt')->label('Customer paid')->money('BDT', divideBy: 1)->alignEnd()->sortable(),
                TextColumn::make('delivery_fee_bdt')->label('Courier cost')->money('BDT', divideBy: 1)->placeholder('Unknown')->alignEnd()->sortable(),
                TextColumn::make('delivery_difference')
                    ->label('Difference')
                    ->getStateUsing(fn (Order $record): ?int => $record->delivery_fee_bdt === null ? null : (int) $record->shipping_bdt - (int) $record->delivery_fee_bdt)
                    ->money('BDT', divideBy: 1)
                    ->color(fn (?int $state): ?string => $state === null ? null : ($state < 0 ? 'danger' : 'success'))
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('expected_payout')
                    ->label('Courier owes')
                    ->getStateUsing(fn (Order $record): int => $record->expectedCourierPayout())
                    ->money('BDT', divideBy: 1)
                    ->alignEnd(),
                TextColumn::make('cod_settled_at')
                    ->label('Money received')
                    ->date('d M Y')
                    ->sortable()
                    ->placeholder(fn (Order $record): string => $record->status === 'delivered' ? 'Waiting' : 'Not delivered')
                    ->description(fn (Order $record): ?string => $record->isCodSettled()
                        ? 'BDT '.number_format((int) $record->cod_settled_amount_bdt).($record->cod_settlement_reference ? ' · '.$record->cod_settlement_reference : '')
                        : null),
            ])
            ->filters([
                SelectFilter::make('settlement')
                    ->label('Money')
                    ->options([
                        'waiting' => 'Delivered, money not received',
                        'received' => 'Money received',
                        'on_the_way' => 'Not delivered yet',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'waiting' => $query->where('status', 'delivered')->whereNull('cod_settled_at'),
                        'received' => $query->whereNotNull('cod_settled_at'),
                        'on_the_way' => $query->whereNotIn('status', ['delivered', 'returned', 'cancelled']),
                        default => $query,
                    }),
                SelectFilter::make('courier_provider')->label('Courier')->options($this->courierLabels()),
                SelectFilter::make('month')
                    ->label('Month handed over')
                    ->options(collect(range(0, 11))
                        ->mapWithKeys(fn (int $back): array => [now()->startOfMonth()->subMonths($back)->format('Y-m') => now()->startOfMonth()->subMonths($back)->format('F Y')])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereBetween('handed_to_courier_at', [
                            now()->createFromFormat('Y-m', $data['value'])->startOfMonth(),
                            now()->createFromFormat('Y-m', $data['value'])->endOfMonth(),
                        ])
                        : $query),
                SelectFilter::make('status')->options(OrdersTable::statusOptions()),
            ])
            ->recordActions([
                Action::make('settleCod')
                    ->label('Money received')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->button()
                    ->visible(fn (Order $record): bool => $record->status === 'delivered' && ! $record->isCodSettled())
                    ->schema(fn (Order $record): array => [
                        TextInput::make('amount')
                            ->label('Amount received')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('BDT')
                            ->default($record->expectedCourierPayout())
                            ->required(),
                        TextInput::make('reference')->label('Payment reference')->placeholder('Courier invoice or transfer ID'),
                    ])
                    ->action(function (Order $record, array $data): void {
                        app(DeliveryReport::class)->settle([$record], $data['reference'] ?? null, (int) $data['amount']);
                        Notification::make()->title('Marked as money received')->success()->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    OrderWorkflowActions::bulkSettleCodAction(),
                    OrderWorkflowActions::bulkPackingSlipsAction(),
                ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    protected function courierLabels(): array
    {
        return collect(app(CourierManager::class)->all())->map(fn ($gateway): string => $gateway->label())->all();
    }

    public function exportCsv(): StreamedResponse
    {
        return CsvExport::fromQuery(
            'delivery-cod-'.now()->format('Y-m-d').'.csv',
            $this->getFilteredSortedTableQuery()->orderBy('orders.id'),
            ['Order', 'Handed over', 'Courier', 'Consignment', 'Status', 'Customer paid', 'Courier cost', 'Courier owes', 'Money received on', 'Amount received', 'Reference'],
            fn (Order $order): array => [
                $order->number,
                $order->handed_to_courier_at?->format('Y-m-d'),
                $order->courier_provider,
                $order->consignment_id,
                $order->status,
                $order->shipping_bdt,
                $order->delivery_fee_bdt,
                $order->expectedCourierPayout(),
                $order->cod_settled_at?->format('Y-m-d'),
                $order->cod_settled_amount_bdt,
                $order->cod_settlement_reference,
            ],
        );
    }
}
