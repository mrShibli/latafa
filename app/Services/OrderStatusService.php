<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Single path for order status changes so stock and coupon side effects happen exactly once.
 *
 * Stock rules: placing an order deducts stock; confirm, QC, shipped and delivered never touch it;
 * cancelling before courier handover releases it automatically; anything that comes back after
 * handover is restocked only through "Receive return".
 */
class OrderStatusService
{
    /** @var array<string, int> */
    public const STATUS_RANK = [
        'pending_confirmation' => 0,
        'processing' => 1,
        'quality_checked' => 2,
        'shipped' => 3,
        'delivered' => 4,
        'cancelled' => 99,
        'returned' => 99,
    ];

    public function __construct(protected InventoryService $inventory) {}

    public static function canTransition(Order $order, string $next): bool
    {
        if ($order->status === $next) {
            return true;
        }

        if ($next === 'cancelled') {
            return ! in_array($order->status, ['delivered', 'returned'], true);
        }

        if ($next === 'returned') {
            return $order->status !== 'pending_confirmation';
        }

        $from = self::STATUS_RANK[$order->status] ?? -1;
        $to = self::STATUS_RANK[$next] ?? -1;

        return $to >= $from && $from < 99;
    }

    /**
     * @param  array<string, mixed>  $extra  Extra columns to save with the status (courier fields etc.)
     * @return bool False when the transition is not allowed.
     */
    public function transition(Order $order, string $next, array $extra = [], string $source = 'admin'): bool
    {
        if (! self::canTransition($order, $next)) {
            return false;
        }

        $previous = $order->status;

        DB::transaction(function () use ($order, $next, $extra, $previous): void {
            $updates = $extra + ['status' => $next];

            if ($next === 'quality_checked' && ! $order->quality_checked_at) {
                $updates['quality_checked_at'] = now();
            }
            if ($next === 'shipped') {
                $updates['handed_to_courier_at'] = $order->handed_to_courier_at ?? now();
            }
            if ($next === 'delivered') {
                $updates['delivered_at'] = $order->delivered_at ?? now();
                $updates['handed_to_courier_at'] = $order->handed_to_courier_at ?? now();
            }

            $order->update($updates);

            if ($next === 'cancelled' && $previous !== 'cancelled') {
                if (! $this->wasHandedToCourier($order, $previous)) {
                    $this->inventory->releaseForOrder($order, 'Order cancelled');
                }
                $this->releaseCoupon($order);
            }
        });

        if ($previous !== $next) {
            ActivityLog::record('order.status', $order, [
                'from' => $previous,
                'to' => $next,
                'source' => $source,
            ]);
        }

        return true;
    }

    public function releaseCoupon(Order $order): void
    {
        if (! $order->promo_code || $order->coupon_released_at) {
            return;
        }

        DB::transaction(function () use ($order): void {
            $coupon = Coupon::query()->where('code', $order->promo_code)->lockForUpdate()->first();
            if ($coupon && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
            $order->forceFill(['coupon_released_at' => now()])->save();
        });
    }

    protected function wasHandedToCourier(Order $order, string $previousStatus): bool
    {
        return in_array($previousStatus, ['shipped', 'delivered', 'returned'], true)
            || $order->hasCourierConsignment();
    }
}
