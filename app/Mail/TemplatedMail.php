<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One branded mail for every admin-editable template (order notices, stock alerts, inbox replies, tests).
 * Sent synchronously — no queue worker required.
 */
class TemplatedMail extends Mailable
{
    use SerializesModels;

    /**
     * @param  array{label: string, url: string}|null  $button
     */
    public function __construct(
        public string $mailSubject,
        public string $body,
        public ?array $button = null,
        public ?string $replyToAddress = null,
        public ?string $footerNote = null,
    ) {}

    public function envelope(): Envelope
    {
        $replyTo = $this->replyToAddress ?: Setting::getValue('mail', 'reply_to');

        return new Envelope(
            subject: $this->mailSubject,
            replyTo: filled($replyTo) ? [new Address((string) $replyTo)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.templated',
            text: 'emails.templated-text',
            with: [
                'brandName' => (string) (Setting::getValue('general', 'brand_name') ?: config('app.name')),
                'brandLogoUrl' => media_url(media_setting_path(Setting::getValue('general', 'logo'))),
            ],
        );
    }
}
