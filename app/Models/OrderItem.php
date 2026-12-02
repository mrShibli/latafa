<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $product_name
 * @property string|null $product_slug
 * @property string|null $image
 * @property string|null $stitching
 * @property string|null $size
 * @property int $unit_price_bdt
 * @property int $quantity
 * @property int $restocked_qty
 * @property int $damaged_qty
 */
class OrderItem extends Model
{
    use LogsActivity;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'product_slug',
        'image',
        'stitching',
        'size',
        'unit_price_bdt',
        'quantity',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lineTotal(): int
    {
        return $this->unit_price_bdt * $this->quantity;
    }

    public function activityModule(): string
    {
        return 'orders';
    }

    public function activityContext(): array
    {
        return ['order_id' => $this->order_id];
    }

    public function activityLabel(): string
    {
        return $this->product_name.' × '.$this->quantity;
    }
}
