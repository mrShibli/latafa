<?php

namespace App\Filament\Widgets;

use App\Services\DeliveryReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class CourierStatusCards extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    public bool $freshWallet = false;

    #[On('courier-cards-refresh')]
    public function refreshCards(): void
    {
        $this->freshWallet = true;
    }

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $stats = [];
        $threshold = DeliveryReport::lowWalletThreshold();

        foreach (app(DeliveryReport::class)->cards($this->freshWallet) as $card) {
            $connection = match (true) {
                ! $card['enabled'] => ['Off', 'gray', 'Turned off below'],
                ! $card['configured'] => ['Needs setup', 'warning', 'Credentials are incomplete'],
                default => ['Connected', 'success', $card['wallet'] !== null
                    ? 'Wallet BDT '.number_format($card['wallet'], 2).($card['low_wallet'] ? ' (below BDT '.number_format($threshold).')' : '')
                    : $card['wallet_message']],
            };

            $stats[] = Stat::make($card['label'], $connection[0])
                ->description($connection[2])
                ->descriptionColor($card['low_wallet'] ? 'danger' : null)
                ->color($card['low_wallet'] ? 'danger' : $connection[1]);

            $stats[] = Stat::make($card['label'].' parcels on the way', (string) $card['in_transit'])
                ->description($card['last_sync_at']
                    ? 'Last status update '.$card['last_sync_at']->diffForHumans()
                    : 'No status update yet');

            $stats[] = Stat::make($card['label'].' COD to receive', 'BDT '.number_format($card['cod_pending_bdt']))
                ->description($card['cod_pending_orders'].' delivered order(s) not settled yet')
                ->color($card['cod_pending_orders'] > 0 ? 'warning' : 'success');
        }

        return $stats;
    }
}
