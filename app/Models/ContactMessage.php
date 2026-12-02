<?php

namespace App\Models;

use App\Support\ContactDetails;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactMessage extends Model
{
    public const TYPE_CONTACT = 'contact';

    public const TYPE_WHOLESALE = 'wholesale';

    public const TYPE_LABELS = [
        self::TYPE_CONTACT => 'Contact',
        self::TYPE_WHOLESALE => 'Wholesale',
    ];

    public const STATUS_NEW = 'new';

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'New',
        self::STATUS_OPEN => 'Open',
        self::STATUS_CLOSED => 'Closed',
    ];

    public const STATUS_COLORS = [
        self::STATUS_NEW => 'danger',
        self::STATUS_OPEN => 'warning',
        self::STATUS_CLOSED => 'gray',
    ];

    protected $fillable = [
        'type',
        'name',
        'contact',
        'email',
        'phone',
        'user_id',
        'order_id',
        'matched_order_id',
        'message',
        'status',
        'assigned_to',
        'opened_at',
        'closed_at',
        'last_reply_at',
    ];

    protected $attributes = [
        'type' => self::TYPE_CONTACT,
        'status' => self::STATUS_NEW,
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_reply_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ContactMessage $message): void {
            $details = ContactDetails::parse((string) $message->contact);
            $message->email ??= $details['email'];
            $message->phone ??= $details['phone'];
            $message->user_id ??= $message->findSenderAccount()?->id;

            if ($message->matched_order_id === null && filled($message->order_id)) {
                $message->matched_order_id = Order::query()->where('number', strtoupper(trim((string) $message->order_id)))->value('id');
            }
        });
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ContactMessageReply::class)->oldest();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function matchedOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'matched_order_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_NEW);
    }

    public function canEmailReply(): bool
    {
        return filled($this->email);
    }

    public function whatsappNumber(): ?string
    {
        return ContactDetails::whatsappNumber($this->phone);
    }

    public function markOpened(): void
    {
        if ($this->status !== self::STATUS_NEW) {
            return;
        }

        $this->update(['status' => self::STATUS_OPEN, 'opened_at' => now()]);
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    public function earlierFromSameSender(int $limit = 5): Collection
    {
        if (! filled($this->email) && ! filled($this->phone)) {
            return new Collection;
        }

        return static::query()
            ->whereKeyNot($this->getKey())
            ->where('created_at', '<=', $this->created_at)
            ->where(fn (Builder $query) => $query
                ->when(filled($this->email), fn (Builder $inner) => $inner->orWhere('email', $this->email))
                ->when(filled($this->phone), fn (Builder $inner) => $inner->orWhere('phone', $this->phone)))
            ->latest()
            ->limit($limit)
            ->get();
    }

    protected function findSenderAccount(): ?User
    {
        if (! filled($this->email) && ! filled($this->phone)) {
            return null;
        }

        return User::query()
            ->where(fn (Builder $query) => $query
                ->when(filled($this->email), fn (Builder $inner) => $inner->orWhere('email', $this->email))
                ->when(filled($this->phone), fn (Builder $inner) => $inner->orWhere('phone', $this->phone)))
            ->first();
    }
}
