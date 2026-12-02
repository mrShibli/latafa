<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    /**
     * Work queues: each tab is the list of orders waiting for one step.
     *
     * @var array<string, array{label: string, statuses: list<string>}>
     */
    public const QUEUES = [
        'to_confirm' => ['label' => 'To confirm', 'statuses' => ['pending_confirmation']],
        'to_pack' => ['label' => 'To pack', 'statuses' => ['processing']],
        'to_ship' => ['label' => 'To ship', 'statuses' => ['quality_checked']],
        'shipped' => ['label' => 'On the way', 'statuses' => ['shipped']],
    ];

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('All')];

        foreach (self::QUEUES as $key => $queue) {
            $tabs[$key] = Tab::make($queue['label'])
                ->badge(fn (): int => Order::query()->whereIn('status', $queue['statuses'])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', $queue['statuses']));
        }

        return $tabs;
    }
}
