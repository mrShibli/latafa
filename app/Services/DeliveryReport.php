<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Courier\CourierManager;
use App\Services\Courier\DTOs\BalanceResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DeliveryReport
{
    public const IN_TRANSIT_STATUSES = ['shipped'];

    public const DEFAULT_LOW_WALLET_BDT = 500;

    public const WALLET_CACHE_MINUTES = 10;

    public function __construct(protected CourierManager $couriers) {}

    public static function lowWalletThreshold(): int
    {
        return (int) Setting::getValue('delivery', 'low_wallet_bdt', self::DEFAULT_LOW_WALLET_BDT);
    }

    /**
     * Wallet lookups hit the courier API, so they are cached briefly; pass $fresh to force a reload.
     */
    public function walletBalance(string $provider, bool $fresh = false): BalanceResult
    {
        $gateway = $this->couriers->gateway($provider);
        if (! $gateway->isEnabled() || ! $gateway->isConfigured()) {
            return new BalanceResult(false, null, 'Not configured.', false);
        }

        $key = "courier.wallet.{$provider}";
        if ($fresh) {
            Cache::forget($key);
        }

        $cached = Cache::remember($key, now()->addMinutes(self::WALLET_CACHE_MINUTES), function () use ($gateway): array {
            $result = $gateway->getBalance();

            return [
                'ok' => $result->ok,
                'balance' => $result->balance,
                'message' => $result->message,
                'supported' => $result->supported,
            ];
        });

        return new BalanceResult($cached['ok'], $cached['balance'], $cached['message'], $cached['supported']);
    }

    /**
     * @return array<string, array{label: string, enabled: bool, configured: bool, wallet: ?float, wallet_message: string, low_wallet: bool, in_transit: int, cod_pending_bdt: int, cod_pending_orders: int, last_sync_at: ?Carbon}>
     */
    public function cards(bool $freshWallet = false): array
    {
        $cards = [];
        $threshold = self::lowWalletThreshold();

        foreach ($this->couriers->all() as $name => $gateway) {
            $wallet = $this->walletBalance($name, $freshWallet);
            $unsettled = $this->unsettledCodQuery()->where('courier_provider', $name)->get(['id', 'total_bdt', 'advance_bdt', 'delivery_fee_bdt']);
            $lastSync = Order::query()->where('courier_provider', $name)->max('courier_synced_at');
            $balance = $wallet->ok ? $wallet->balance : null;

            $cards[$name] = [
                'label' => $gateway->label(),
                'enabled' => $gateway->isEnabled(),
                'configured' => $gateway->isConfigured(),
                'wallet' => $balance,
                'wallet_message' => $wallet->message,
                'low_wallet' => $balance !== null && $balance < $threshold,
                'in_transit' => Order::query()->where('courier_provider', $name)->whereIn('status', self::IN_TRANSIT_STATUSES)->count(),
                'cod_pending_bdt' => (int) $unsettled->sum(fn (Order $order): int => $order->expectedCourierPayout()),
                'cod_pending_orders' => $unsettled->count(),
                'last_sync_at' => $lastSync ? Carbon::parse($lastSync) : null,
            ];
        }

        return $cards;
    }

    /**
     * Delivered courier orders whose cash has not been confirmed as received yet.
     *
     * @return Builder<Order>
     */
    public function unsettledCodQuery(): Builder
    {
        return Order::query()
            ->whereNotNull('courier_provider')
            ->where('status', 'delivered')
            ->whereNull('cod_settled_at');
    }

    /**
     * Customer delivery charge vs courier cost, per courier and month.
     *
     * @return Collection<int, array{month: string, provider: string, orders: int, customer_paid: int, courier_cost: int, difference: int}>
     */
    public function monthlyCosts(int $months = 6): Collection
    {
        $from = now()->startOfMonth()->subMonths($months - 1);
        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', handed_to_courier_at)"
            : "DATE_FORMAT(handed_to_courier_at, '%Y-%m')";

        return Order::query()
            ->whereNotNull('courier_provider')
            ->where('handed_to_courier_at', '>=', $from)
            ->selectRaw("{$monthExpression} as month, courier_provider as provider, count(*) as orders, coalesce(sum(shipping_bdt), 0) as customer_paid, coalesce(sum(delivery_fee_bdt), 0) as courier_cost")
            ->groupBy('month', 'provider')
            ->orderByDesc('month')
            ->orderBy('provider')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'month' => (string) $row->month,
                'provider' => (string) $row->provider,
                'orders' => (int) $row->orders,
                'customer_paid' => (int) $row->customer_paid,
                'courier_cost' => (int) $row->courier_cost,
                'difference' => (int) $row->customer_paid - (int) $row->courier_cost,
            ]);
    }

    /**
     * @param  iterable<Order>  $orders
     * @return int number of orders marked as settled
     */
    public function settle(iterable $orders, ?string $reference = null, ?int $amountReceived = null): int
    {
        $settled = 0;

        foreach ($orders as $order) {
            if ($order->isCodSettled() || $order->status !== 'delivered') {
                continue;
            }

            $order->update([
                'cod_settled_at' => now(),
                'cod_settled_amount_bdt' => $amountReceived ?? $order->expectedCourierPayout(),
                'cod_settlement_reference' => $reference,
                'cod_settled_by' => Auth::id(),
            ]);
            ActivityLog::record('order.cod_settled', $order, [
                'amount_bdt' => $order->cod_settled_amount_bdt,
                'reference' => $reference,
            ]);
            $settled++;
        }

        return $settled;
    }

    /**
     * @param  iterable<Order>  $orders
     * @return array{assigned: list<string>, failed: array<string, string>}
     */
    public function bulkAssign(iterable $orders, string $provider): array
    {
        $assigned = [];
        $failed = [];

        foreach ($orders as $order) {
            $result = $this->couriers->assign($order, $provider, [
                'amount_to_collect' => $order->dueBalance(),
                'cod_amount' => $order->dueBalance(),
                'note' => $order->delivery_note,
            ]);

            if ($result->ok) {
                $assigned[] = $order->number;
                OrderNotifier::send($order->fresh(), 'notify_shipped');
            } else {
                $failed[$order->number] = $result->message;
            }
        }

        return ['assigned' => $assigned, 'failed' => $failed];
    }

    /**
     * Pulls the latest status for every parcel still with a courier.
     *
     * @return array{checked: int, updated: int, failed: int}
     */
    public function syncOpenParcels(int $limit = 200): array
    {
        $stats = ['checked' => 0, 'updated' => 0, 'failed' => 0];

        Order::query()
            ->whereNotNull('courier_provider')
            ->whereNotNull('consignment_id')
            ->whereIn('status', self::IN_TRANSIT_STATUSES)
            ->orderByRaw('courier_synced_at is not null')
            ->orderBy('courier_synced_at')
            ->limit($limit)
            ->get()
            ->each(function (Order $order) use (&$stats): void {
                $stats['checked']++;
                $before = $order->status;
                $result = $this->couriers->refreshStatus($order);

                if (! $result->ok) {
                    $stats['failed']++;

                    return;
                }

                $fresh = $order->fresh();
                if ($fresh && $fresh->status !== $before) {
                    $stats['updated']++;
                    if ($fresh->status === 'delivered') {
                        OrderNotifier::send($fresh, 'notify_delivered');
                    }
                }
            });

        return $stats;
    }
}
