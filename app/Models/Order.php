<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $number
 * @property string $customer_name
 * @property string $phone
 * @property string|null $email
 * @property string $district
 * @property bool $is_dhaka_metro
 * @property string $address
 * @property string|null $delivery_note
 * @property string $payment_method
 * @property string $payment_status
 * @property string|null $payment_reference
 * @property string|null $promo_code
 * @property int $subtotal_bdt
 * @property int $shipping_bdt
 * @property int $discount_bdt
 * @property int $total_bdt
 * @property int $advance_bdt
 * @property string $status
 * @property Carbon|null $quality_checked_at
 * @property Carbon|null $handed_to_courier_at
 * @property Carbon|null $delivered_at
 * @property string|null $courier_tracking_url
 * @property string|null $courier_name
 * @property string|null $courier_tracking_number
 * @property string|null $courier_provider
 * @property string|null $consignment_id
 * @property string|null $courier_status
 * @property int|null $delivery_fee_bdt
 * @property array<string, mixed>|null $courier_raw
 * @property string|null $staff_notes
 * @property-read Collection<int, OrderItem> $items
 */
class Order extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id',
        'number',
        'customer_name',
        'phone',
        'email',
        'district',
        'is_dhaka_metro',
        'address',
        'delivery_note',
        'payment_method',
        'payment_status',
        'payment_reference',
        'promo_code',
        'subtotal_bdt',
        'shipping_bdt',
        'discount_bdt',
        'total_bdt',
        'advance_bdt',
        'status',
        'quality_checked_at',
        'handed_to_courier_at',
        'delivered_at',
        'courier_tracking_url',
        'courier_name',
        'courier_tracking_number',
        'courier_provider',
        'consignment_id',
        'courier_status',
        'delivery_fee_bdt',
        'courier_raw',
        'courier_synced_at',
        'cod_settled_at',
        'cod_settled_amount_bdt',
        'cod_settlement_reference',
        'cod_settled_by',
        'staff_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_dhaka_metro' => 'boolean',
            'quality_checked_at' => 'datetime',
            'handed_to_courier_at' => 'datetime',
            'delivered_at' => 'datetime',
            'stock_deducted_at' => 'datetime',
            'stock_released_at' => 'datetime',
            'coupon_released_at' => 'datetime',
            'courier_raw' => 'array',
            'courier_synced_at' => 'datetime',
            'cod_settled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn (Order $order): bool => ! $order->holdsStock());
    }

    public function hasCourierConsignment(): bool
    {
        return filled($this->consignment_id) && filled($this->courier_provider);
    }

    public function canAssignCourier(): bool
    {
        return ! $this->hasCourierConsignment()
            && in_array($this->status, ['processing', 'quality_checked'], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }

    public function formattedTotal(): string
    {
        return 'BDT '.number_format($this->total_bdt);
    }

    /**
     * Cash the courier should hand back after delivery: collected COD minus their delivery fee.
     */
    public function expectedCourierPayout(): int
    {
        return max(0, $this->dueBalance() - (int) $this->delivery_fee_bdt);
    }

    public function isCodSettled(): bool
    {
        return $this->cod_settled_at !== null;
    }

    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'subject')->latest();
    }

    public function dueBalance(): int
    {
        return max(0, (int) $this->total_bdt - (int) $this->advance_bdt);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending_confirmation' => 'Pending confirmation',
            'processing' => 'Processing',
            'quality_checked' => 'Quality checked',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            'returned' => 'Returned',
            default => str_replace('_', ' ', ucfirst($this->status)),
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'unpaid' => 'Unpaid',
            'partial' => 'Partial',
            'paid' => 'Paid',
            'refunded' => 'Refunded',
            default => ucfirst((string) $this->payment_status),
        };
    }

    public function syncPaymentStatusFromAdvance(): void
    {
        if ($this->payment_status === 'refunded') {
            return;
        }

        $advance = (int) $this->advance_bdt;
        $total = (int) $this->total_bdt;

        if ($total > 0 && $advance >= $total) {
            $this->payment_status = 'paid';
        } elseif ($advance > 0) {
            $this->payment_status = 'partial';
        } else {
            $this->payment_status = 'unpaid';
        }
    }

    public static function generateNumber(): string
    {
        $floor = (int) (static::query()->max('id') ?? 0) + 1047;

        return 'LTF-'.Sequence::next('order_number', $floor);
    }

    public function recalculateTotals(): void
    {
        $this->subtotal_bdt = (int) $this->items()->get()->sum(fn (OrderItem $item): int => $item->lineTotal());
        $this->total_bdt = max(0, $this->subtotal_bdt + (int) $this->shipping_bdt - (int) $this->discount_bdt);
        $this->syncPaymentStatusFromAdvance();
        $this->save();
    }

    /**
     * True while the order's items are counted out of stock (deducted and not yet returned).
     */
    public function holdsStock(): bool
    {
        return $this->stock_deducted_at !== null && $this->stock_released_at === null;
    }

    public function activityIgnoredAttributes(): array
    {
        return ['courier_synced_at', 'courier_raw'];
    }
}
