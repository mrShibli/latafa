<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property int $delta
 * @property int|null $balance_after
 * @property int|null $unit_cost_bdt
 * @property string $type
 * @property string|null $reason
 * @property string|null $reference
 * @property int|null $order_id
 * @property int|null $user_id
 */
class StockMovement extends Model
{
    use LogsActivity;

    protected $fillable = [
        'product_id', 'delta', 'balance_after', 'unit_cost_bdt', 'type', 'reason', 'reference', 'order_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'delta' => 'integer',
            'balance_after' => 'integer',
            'unit_cost_bdt' => 'integer',
        ];
    }

    public function typeLabel(): string
    {
        return StockMovementType::tryFrom($this->type)?->label() ?? ucfirst(str_replace('_', ' ', $this->type));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityModule(): string
    {
        return 'stock';
    }
}
