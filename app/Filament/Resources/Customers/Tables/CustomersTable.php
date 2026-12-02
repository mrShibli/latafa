<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Models\StockAlert;
use App\Models\User;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->addSelect([
                'waiting_alerts_count' => self::openAlertsFor('users')->selectRaw('COUNT(*)'),
            ]))
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->searchable(),
                IconColumn::make('cod_blocked')->boolean()->label('COD blocked'),
                TextColumn::make('orders_count')->counts('orders')->label('Orders'),
                TextColumn::make('waiting_alerts_count')
                    ->label('Restock alerts')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray')
                    ->url(fn (User $record): ?string => $record->waiting_alerts_count > 0
                        ? StockAlertResource::getUrl('index', ['search' => $record->phone ?: $record->email])
                        : null),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Filter::make('waiting_for_restock')
                    ->label('Waiting for restock')
                    ->query(fn (Builder $query): Builder => $query->whereExists(self::openAlertsFor('users')->toBase())),
                TernaryFilter::make('has_email')
                    ->label('Has email')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('email')->where('email', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->whereNull('email')->orWhere('email', '')),
                    ),
                TernaryFilter::make('has_phone')
                    ->label('Has phone / WhatsApp')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('phone')->where('phone', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->whereNull('phone')->orWhere('phone', '')),
                    ),
            ])
            ->headerActions([
                Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn (HasTable $livewire): StreamedResponse => self::export($livewire->getFilteredSortedTableQuery())),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * @param  Builder<User>  $query
     */
    public static function export(Builder $query): StreamedResponse
    {
        return CsvExport::fromQuery(
            'customers-'.now()->format('Y-m-d').'.csv',
            $query->withCount('orders')->withSum('orders', 'total_bdt')->orderBy('users.id'),
            ['Name', 'Email', 'Phone', 'Orders', 'Total spent (BDT)', 'COD blocked', 'Joined'],
            fn (User $customer): array => [
                $customer->name,
                $customer->email,
                $customer->phone,
                $customer->orders_count,
                (int) $customer->orders_sum_total_bdt,
                $customer->cod_blocked ? 'Yes' : 'No',
                $customer->created_at?->format('Y-m-d'),
            ],
        );
    }

    /**
     * Open stock alerts belonging to the outer row, matched by account, email or phone.
     *
     * @return Builder<StockAlert>
     */
    public static function openAlertsFor(string $table): Builder
    {
        return StockAlert::query()
            ->open()
            ->where(function (Builder $match) use ($table): void {
                if ($table === 'users') {
                    $match->whereColumn('stock_alerts.user_id', 'users.id');
                }

                $match->orWhere(fn (Builder $email) => $email->whereNotNull("{$table}.email")->whereColumn('stock_alerts.email', "{$table}.email"))
                    ->orWhere(fn (Builder $phone) => $phone->whereNotNull("{$table}.phone")->whereColumn('stock_alerts.phone', "{$table}.phone"));
            });
    }
}
