<?php

namespace App\Filament\Pages;

use App\Mail\TemplatedMail;
use App\Models\Setting;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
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

    protected static ?string $title = 'Email settings';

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

        $this->form->fill([
            'from_name' => $mail['from_name'] ?? config('mail.from.name'),
            'from_address' => $mail['from_address'] ?? config('mail.from.address'),
            'reply_to' => $mail['reply_to'] ?? '',
            'staff_alert_email' => $mail['staff_alert_email'] ?? (Setting::getValue('general', 'email') ?: ''),
        ]);
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Delivery status')
                ->description('SMTP server, username and password are kept in the server .env file (MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_SCHEME). Emails are sent by the queue worker.')
                ->schema([
                    TextEntry::make('mailer')
                        ->label('Mailer')
                        ->state(fn (): string => (string) config('mail.default'))
                        ->badge()
                        ->color(fn (): string => $this->isDelivering() ? 'success' : 'danger')
                        ->helperText(fn (): string => $this->isDelivering()
                            ? 'Real emails are being sent.'
                            : 'Emails are NOT delivered (written to the log only). Set MAIL_MAILER=smtp and the SMTP details in .env.'),
                    TextEntry::make('host')
                        ->label('SMTP host')
                        ->state(fn (): string => (string) (config('mail.mailers.smtp.host') ?: '—').':'.config('mail.mailers.smtp.port')),
                    TextEntry::make('queue')
                        ->label('Queue connection')
                        ->state(fn (): string => (string) config('queue.default'))
                        ->helperText('Run "php artisan queue:work" (or a Supervisor/Cloud worker) so queued emails go out.'),
                ])->columns(3),
            Section::make('Sender')
                ->schema([
                    TextInput::make('from_name')->label('Sender name')->required()->maxLength(80),
                    TextInput::make('from_address')->label('Sender email')->email()->required()
                        ->helperText('Must be an address your SMTP provider allows you to send from.'),
                    TextInput::make('reply_to')->label('Reply-to email')->email()->nullable()
                        ->helperText('Where customer replies go. Leave blank to use the sender email.'),
                    TextInput::make('staff_alert_email')->label('Staff alert email')->email()->nullable()
                        ->helperText('Receives low-stock digests and new inbox message alerts.'),
                ])->columns(2),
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
                            ->label('Save')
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

        Setting::setMany('mail', [
            'from_name' => (string) $data['from_name'],
            'from_address' => (string) $data['from_address'],
            'reply_to' => (string) ($data['reply_to'] ?? ''),
            'staff_alert_email' => (string) ($data['staff_alert_email'] ?? ''),
        ]);

        Notification::make()->title('Email settings saved')->success()->send();
    }

    public function sendTest(string $to): void
    {
        $mail = Setting::group('mail');
        config([
            'mail.from.name' => $mail['from_name'] ?? config('mail.from.name'),
            'mail.from.address' => $mail['from_address'] ?? config('mail.from.address'),
        ]);

        try {
            Mail::to($to)->sendNow(new TemplatedMail(
                mailSubject: 'Test email from '.config('mail.from.name'),
                body: "This is a test email from your store admin.\nIf you can read this, email delivery works.",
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

        Notification::make()
            ->title($this->isDelivering() ? 'Test email sent to '.$to : 'Test email written to the log')
            ->body($this->isDelivering() ? 'Check the inbox (and spam folder).' : 'Mailer is "'.config('mail.default').'", so nothing left the server.')
            ->{$this->isDelivering() ? 'success' : 'warning'}()
            ->send();
    }

    protected function isDelivering(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }
}
