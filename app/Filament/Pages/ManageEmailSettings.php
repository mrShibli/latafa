<?php

namespace App\Filament\Pages;

use App\Mail\TemplatedMail;
use App\Models\Setting;
use App\Support\MailSettings;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * @property-read Schema $form
 */
class ManageEmailSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Email';

    protected static ?string $title = 'Email & SMTP';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'email-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    public function mount(): void
    {
        $mail = Setting::group('mail');
        $notifications = Setting::group('notifications');

        $this->form->fill([
            'smtp_enabled' => (bool) ($mail['smtp_enabled'] ?? false),
            'smtp_host' => $mail['smtp_host'] ?? config('mail.mailers.smtp.host'),
            'smtp_port' => (int) ($mail['smtp_port'] ?? config('mail.mailers.smtp.port') ?? 587),
            'smtp_scheme' => $mail['smtp_scheme'] ?? 'auto',
            'smtp_username' => $mail['smtp_username'] ?? '',
            'smtp_password' => '',
            'smtp_password_set' => Setting::hasSecret('mail', 'smtp_password'),
            'from_name' => $mail['from_name'] ?? config('mail.from.name'),
            'from_address' => $mail['from_address'] ?? config('mail.from.address'),
            'reply_to' => $mail['reply_to'] ?? '',
            'staff_alert_email' => $mail['staff_alert_email'] ?? (Setting::getValue('general', 'email') ?: ''),
            'notify_order_placed' => $notifications['notify_order_placed'] ?? 'Your Latafa order {{order_number}} has been received.',
            'notify_shipped' => $notifications['notify_shipped'] ?? 'Your Latafa order {{order_number}} is on the way.',
            'notify_delivered' => $notifications['notify_delivered'] ?? 'Your Latafa order {{order_number}} was delivered. Thank you!',
            'notify_cancelled' => $notifications['notify_cancelled'] ?? 'Your Latafa order {{order_number}} was cancelled.',
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $status = MailSettings::status();

        return $schema->components([
            Tabs::make('Email')->tabs([
                Tab::make('SMTP connection')->schema([
                    Section::make('Delivery status')
                        ->description('Turn on SMTP below and save. Then send a test email. Queued mail (orders, stock alerts, inbox) uses the same connection — run a queue worker in production.')
                        ->schema([
                            TextEntry::make('mailer')
                                ->label('Active mailer')
                                ->state($status['mailer'])
                                ->badge()
                                ->color(fn (): string => $status['delivering'] ? 'success' : 'danger')
                                ->helperText($status['delivering']
                                    ? 'Real emails are being sent via SMTP.'
                                    : 'Emails are not leaving the server (log/array). Enable SMTP and save.'),
                            TextEntry::make('host')
                                ->label('SMTP endpoint')
                                ->state($status['host']),
                            TextEntry::make('queue')
                                ->label('Queue')
                                ->state((string) config('queue.default'))
                                ->helperText('Order, stock, and inbox emails send immediately when staff click Send / Confirm / Reply in admin. No queue worker required.'),
                        ])->columns(3),
                    Section::make('SMTP server')
                        ->description('Hostinger / Gmail / Mailgun SMTP etc. Password is stored encrypted. Leave password blank to keep the current one.')
                        ->schema([
                            Toggle::make('smtp_enabled')
                                ->label('Use SMTP from this panel')
                                ->helperText('When on, these settings override .env MAIL_* values.')
                                ->live(),
                            TextInput::make('smtp_host')
                                ->label('Host')
                                ->placeholder('smtp.hostinger.com')
                                ->required(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false))
                                ->visible(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false)),
                            TextInput::make('smtp_port')
                                ->label('Port')
                                ->numeric()
                                ->default(587)
                                ->required(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false))
                                ->visible(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false))
                                ->helperText('587 = TLS, 465 = SSL/SMTPS.'),
                            Select::make('smtp_scheme')
                                ->label('Encryption')
                                ->options([
                                    'auto' => 'Auto (465 → SSL, otherwise TLS)',
                                    'tls' => 'TLS / STARTTLS (usually 587)',
                                    'smtps' => 'SSL / SMTPS (usually 465)',
                                ])
                                ->default('auto')
                                ->required(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false))
                                ->visible(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false)),
                            TextInput::make('smtp_username')
                                ->label('Username')
                                ->autocomplete('off')
                                ->visible(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false)),
                            TextInput::make('smtp_password')
                                ->label('Password')
                                ->password()
                                ->revealable()
                                ->autocomplete('new-password')
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->helperText(fn (): string => ($this->data['smtp_password_set'] ?? false)
                                    ? 'Password is saved. Enter a new one only to replace it.'
                                    : 'Required the first time you enable SMTP.')
                                ->visible(fn (): bool => (bool) ($this->data['smtp_enabled'] ?? false)),
                        ])->columns(2),
                ]),
                Tab::make('Sender')->schema([
                    Section::make('From & alerts')
                        ->schema([
                            TextInput::make('from_name')->label('Sender name')->required()->maxLength(80),
                            TextInput::make('from_address')->label('Sender email')->email()->required()
                                ->helperText('Must be allowed by your SMTP provider (often the mailbox username).'),
                            TextInput::make('reply_to')->label('Reply-to email')->email()->nullable()
                                ->helperText('Where customer replies go. Blank = sender email.'),
                            TextInput::make('staff_alert_email')->label('Staff alert email')->email()->nullable()
                                ->helperText('Low-stock digests and new inbox message alerts.'),
                        ])->columns(2),
                ]),
                Tab::make('Templates')->schema([
                    Section::make('Customer order emails')
                        ->description('Placeholders: {{order_number}} {{customer_name}} {{total}} {{status}}. Leave a template blank to skip that email. All use the branded HTML template.')
                        ->schema([
                            Textarea::make('notify_order_placed')->label('Order placed')->rows(3)->columnSpanFull(),
                            Textarea::make('notify_shipped')->label('Order shipped')->rows(3)->columnSpanFull(),
                            Textarea::make('notify_delivered')->label('Order delivered')->rows(3)->columnSpanFull(),
                            Textarea::make('notify_cancelled')->label('Order cancelled')->rows(3)->columnSpanFull(),
                        ]),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save email settings')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label('Send test email')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->schema([
                    TextInput::make('to')
                        ->label('Send to')
                        ->email()
                        ->required()
                        ->default(fn (): ?string => Auth::user()?->email),
                ])
                ->action(fn (array $data) => $this->sendTest((string) $data['to'])),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $smtpEnabled = (bool) ($data['smtp_enabled'] ?? false);

        if ($smtpEnabled && blank($data['smtp_host'] ?? null)) {
            Notification::make()->title('SMTP host is required')->danger()->send();

            return;
        }

        if ($smtpEnabled && ! Setting::hasSecret('mail', 'smtp_password') && blank($data['smtp_password'] ?? null)) {
            Notification::make()->title('SMTP password is required the first time')->danger()->send();

            return;
        }

        Setting::setMany('mail', [
            'smtp_enabled' => $smtpEnabled,
            'smtp_host' => (string) ($data['smtp_host'] ?? ''),
            'smtp_port' => (int) ($data['smtp_port'] ?? 587),
            'smtp_scheme' => (string) ($data['smtp_scheme'] ?? 'auto'),
            'smtp_username' => (string) ($data['smtp_username'] ?? ''),
            'from_name' => (string) $data['from_name'],
            'from_address' => (string) $data['from_address'],
            'reply_to' => (string) ($data['reply_to'] ?? ''),
            'staff_alert_email' => (string) ($data['staff_alert_email'] ?? ''),
        ]);

        if (filled($data['smtp_password'] ?? null)) {
            Setting::setSecret('mail', 'smtp_password', (string) $data['smtp_password']);
        }

        Setting::setMany('notifications', [
            'notify_order_placed' => (string) ($data['notify_order_placed'] ?? ''),
            'notify_shipped' => (string) ($data['notify_shipped'] ?? ''),
            'notify_delivered' => (string) ($data['notify_delivered'] ?? ''),
            'notify_cancelled' => (string) ($data['notify_cancelled'] ?? ''),
        ]);

        MailSettings::apply();

        $this->data['smtp_password'] = '';
        $this->data['smtp_password_set'] = Setting::hasSecret('mail', 'smtp_password');

        Notification::make()
            ->title('Email settings saved')
            ->body(MailSettings::isDelivering()
                ? 'SMTP is active. Send a test email to verify.'
                : 'SMTP is off — emails stay on the log driver until you enable SMTP.')
            ->success()
            ->send();
    }

    public function sendTest(string $to): void
    {
        MailSettings::apply();

        try {
            Mail::to($to)->sendNow(new TemplatedMail(
                mailSubject: 'Test email from '.brand_name(),
                body: "This is a test email from your store admin.\n\nIf you can read this, SMTP and the email template are working.\n\nMailer: ".config('mail.default')."\nHost: ".(config('mail.mailers.smtp.host') ?: '—'),
            ));
        } catch (Throwable $exception) {
            Notification::make()
                ->title('Test email failed')
                ->body($exception->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $delivering = MailSettings::isDelivering();

        Notification::make()
            ->title($delivering ? 'Test email sent to '.$to : 'Test email written to the log')
            ->body($delivering ? 'Check inbox and spam. Order/stock/inbox emails use the same SMTP.' : 'Enable SMTP and save first.')
            ->{$delivering ? 'success' : 'warning'}()
            ->send();
    }
}
