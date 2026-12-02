<?php

namespace App\Filament\Resources\StockAlerts\Pages;

use App\Filament\Pages\ManageStockAlertSettings;
use App\Filament\Resources\StockAlerts\StockAlertResource;
use App\Models\StockAlert;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListStockAlerts extends ListRecords
{
    protected static string $resource = StockAlertResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label('Mode & templates')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(ManageStockAlertSettings::getUrl()),
            CreateAction::make()
                ->label('Add alert for a customer')
                ->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'source' => 'staff',
                ])
                ->after(function (StockAlert $record): void {
                    $record->forceFill(['status' => $record->product?->in_stock ? StockAlert::STATUS_READY : StockAlert::STATUS_WAITING])->save();
                }),
        ];
    }

    public function getTabs(): array
    {
        return collect(StockAlert::STATUS_LABELS)
            ->map(fn (string $label, string $status): Tab => Tab::make($label)
                ->badge(fn (): int => StockAlert::query()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status)))
            ->all();
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return StockAlert::query()->where('status', StockAlert::STATUS_READY)->exists()
            ? StockAlert::STATUS_READY
            : StockAlert::STATUS_WAITING;
    }
}
