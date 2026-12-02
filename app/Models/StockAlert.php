<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $user_id
 * @property string|null $name
 * @property string|null $email
 * @property string|null $phone
 * @property string $locale
 * @property string $status
 * @property string $source
 * @property string|null $note
 * @property bool $notified
 * @property Carbon|null $email_sent_at
 * @property Carbon|null $whatsapp_done_at
 * @property Carbon|null $done_at
 * @property int|null $handled_by
 * @property Carbon|null $unsubscribed_at
 * @property string $token
 */
class StockAlert extends Model
{
    public const STATUS_WAITING = 'waiting';

    public const STATUS_READY = 'ready';

    public const STATUS_DONE = 'done';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_WAITING => 'Waiting',
        self::STATUS_READY => 'Ready to notify',
        self::STATUS_DONE => 'Done',
    ];

    protected $fillable = [
        'product_id', 'user_id', 'name', 'email', 'phone', 'locale', 'status', 'source', 'note',
        'notified', 'notified_at', 'email_sent_at', 'whatsapp_done_at', 'done_at', 'handled_by', 'unsubscribed_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_WAITING,
        'locale' => 'bn',
        'source' => 'storefront',
    ];

    protected static function booted(): void
    {
        static::creating(function (StockAlert $alert): void {
            $alert->token ??= Str::random(48);
        });
    }

    protected function casts(): array
    {
        return [
            'notified' => 'boolean',
            'notified_at' => 'datetime',
            'email_sent_at' => 'datetime',
            'whatsapp_done_at' => 'datetime',
            'done_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @param  Builder<StockAlert>  $query
     * @return Builder<StockAlert>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DONE);
    }

    public function canEmail(): bool
    {
        return filled($this->email) && $this->unsubscribed_at === null;
    }

    /**
     * Bangladesh number in international form for wa.me links, e.g. 8801712345678.
     */
    public function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '880') => $digits,
            str_starts_with($digits, '0') => '88'.$digits,
            default => '880'.$digits,
        };
    }
}
