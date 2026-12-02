<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessageReply extends Model
{
    public const CHANNEL_EMAIL = 'email';

    public const CHANNEL_WHATSAPP = 'whatsapp';

    public const CHANNEL_NOTE = 'note';

    public const CHANNEL_LABELS = [
        self::CHANNEL_EMAIL => 'Email reply',
        self::CHANNEL_WHATSAPP => 'WhatsApp reply',
        self::CHANNEL_NOTE => 'Internal note',
    ];

    protected $fillable = [
        'contact_message_id',
        'user_id',
        'channel',
        'body',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
