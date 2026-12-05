<?php

namespace App\Services;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Mail\TemplatedMail;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InboxService
{
    /**
     * Bell notification for staff who can see the Inbox. Staff email is sent only via emailStaff().
     */
    public function received(ContactMessage $message): void
    {
        $label = ContactMessage::TYPE_LABELS[$message->type] ?? 'Contact';
        $url = ContactMessageResource::getUrl('view', ['record' => $message], panel: 'admin');

        Notification::make()
            ->title("New {$label} message from {$message->name}")
            ->body(Str::limit($message->message, 120))
            ->icon('heroicon-o-inbox')
            ->actions([Action::make('open')->label('Open message')->url($url)->markAsRead()])
            ->sendToDatabase($this->staffRecipients());
    }

    /**
     * Forward the inbox message to the store staff alert address (admin click only).
     */
    public function emailStaff(ContactMessage $message): bool
    {
        $to = Setting::staffAlertEmail();
        if (! $to) {
            return false;
        }

        $label = ContactMessage::TYPE_LABELS[$message->type] ?? 'Contact';
        $url = ContactMessageResource::getUrl('view', ['record' => $message], panel: 'admin');

        Mail::to($to)->sendNow(new TemplatedMail(
            "New {$label} message from {$message->name}",
            "From: {$message->name} ({$message->contact})\n".($message->order_id ? "Order: {$message->order_id}\n" : '')."\n{$message->message}",
            ['label' => 'Open in admin', 'url' => $url],
            $message->email,
        ));

        return true;
    }

    /**
     * @return Collection<int, User>
     */
    public function staffRecipients(): Collection
    {
        return User::query()
            ->whereNotNull('role')
            ->with('staffRole')
            ->get()
            ->filter(fn (User $user): bool => $user->role === 'super_admin' || ($user->staffRole?->allows('customers') ?? false))
            ->values();
    }

    public function replyByEmail(ContactMessage $message, string $body): ContactMessageReply
    {
        if (! $message->canEmailReply()) {
            throw new InvalidArgumentException('This sender did not leave an email address.');
        }

        Mail::to($message->email)->sendNow(new TemplatedMail(
            __('Reply to your message to :store', ['store' => config('app.name')]),
            $body."\n\n---\n".__('Your message').":\n".$message->message,
        ));

        return $this->addToThread($message, ContactMessageReply::CHANNEL_EMAIL, $body);
    }

    public function recordWhatsappReply(ContactMessage $message, string $body): ContactMessageReply
    {
        return $this->addToThread($message, ContactMessageReply::CHANNEL_WHATSAPP, $body);
    }

    public function addNote(ContactMessage $message, string $body): ContactMessageReply
    {
        return $this->addToThread($message, ContactMessageReply::CHANNEL_NOTE, $body);
    }

    public function whatsappUrl(ContactMessage $message, string $body): ?string
    {
        $number = $message->whatsappNumber();

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($body) : null;
    }

    public function assign(ContactMessage $message, ?int $userId): void
    {
        $message->update(['assigned_to' => $userId]);
        ActivityLog::record('inbox.assigned', $message, ['assigned_to' => $userId]);
    }

    public function close(ContactMessage $message): void
    {
        $message->update(['status' => ContactMessage::STATUS_CLOSED, 'closed_at' => now(), 'opened_at' => $message->opened_at ?? now()]);
        ActivityLog::record('inbox.closed', $message);
    }

    public function reopen(ContactMessage $message): void
    {
        $message->update(['status' => ContactMessage::STATUS_OPEN, 'closed_at' => null]);
        ActivityLog::record('inbox.reopened', $message);
    }

    protected function addToThread(ContactMessage $message, string $channel, string $body): ContactMessageReply
    {
        $reply = $message->replies()->create([
            'user_id' => Auth::id(),
            'channel' => $channel,
            'body' => $body,
        ]);

        $updates = $message->status === ContactMessage::STATUS_NEW
            ? ['status' => ContactMessage::STATUS_OPEN, 'opened_at' => now()]
            : [];
        if ($channel !== ContactMessageReply::CHANNEL_NOTE) {
            $updates['last_reply_at'] = now();
        }
        if ($updates !== []) {
            $message->update($updates);
        }

        ActivityLog::record('inbox.'.$channel, $message);

        return $reply;
    }
}
