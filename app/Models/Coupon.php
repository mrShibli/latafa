<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $type
 * @property int $value
 * @property int $min_subtotal
 * @property int|null $max_uses
 * @property int $used_count
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property bool $show_on_checkout
 */
class Coupon extends Model
{
    use LogsActivity;

    protected $fillable = [
        'code', 'type', 'value', 'min_subtotal', 'max_uses', 'used_count',
        'starts_at', 'ends_at', 'is_active', 'show_on_checkout',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'show_on_checkout' => 'boolean',
        ];
    }

    /**
     * @return array{code: string, type: string, value: int, min_subtotal: int}
     */
    public function toCheckoutArray(): array
    {
        return [
            'code' => strtoupper($this->code),
            'type' => $this->type,
            'value' => (int) $this->value,
            'min_subtotal' => (int) $this->min_subtotal,
        ];
    }

    public function isValidForSubtotal(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        return $subtotal >= $this->min_subtotal;
    }

    public function discountFor(int $subtotal): int
    {
        if (! $this->isValidForSubtotal($subtotal)) {
            return 0;
        }

        return $this->type === 'fixed'
            ? min($this->value, $subtotal)
            : (int) round($subtotal * ($this->value / 100));
    }
}
