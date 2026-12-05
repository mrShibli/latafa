<?php

namespace App\Filament\Resources\ContactMessages\Support;

use App\Models\ContactMessage;
use App\Models\Setting;
use App\Services\InboxService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Js;

class InboxActions
{
    public static function emailStaff(): Action
    {
        return Action::make('emailStaff')
            ->label('Email staff')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Forward to staff alert email')
            ->modalDescription(fn (): string => Setting::staffAlertEmail()
                ? 'Send this message to '.Setting::staffAlertEmail().'.'
                : 'Set a staff alert email under System → Email first.')
            ->disabled(fn (): bool => Setting::staffAlertEmail() === null)
            ->action(function (ContactMessage $record): void {
                if (! app(InboxService::class)->emailStaff($record)) {
                    Notification::make()->title('No staff alert email')->warning()->send();

                    return;
                }

                Notification::make()->title('Forwarded to staff email')->success()->send();
            });
    }

    public static function replyByEmail(): Action
    {
        return Action::make('replyEmail')
            ->label('Reply by email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('primary')
            ->visible(fn (ContactMessage $record): bool => $record->canEmailReply())
            ->modalDescription(fn (ContactMessage $record): string => "Sent to {$record->email}. Their original message is quoted below your reply.")
            ->schema([
                Textarea::make('body')->label('Reply')->rows(8)->required()->maxLength(5000),
            ])
            ->modalSubmitActionLabel('Send reply')
            ->action(function (ContactMessage $record, array $data): void {
                app(InboxService::class)->replyByEmail($record, (string) $data['body']);
                Notification::make()->title('Reply sent')->body('It is saved in the conversation.')->success()->send();
            });
    }

    public static function replyByWhatsapp(): Action
    {
        return Action::make('replyWhatsapp')
            ->label('Reply on WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->visible(fn (ContactMessage $record): bool => filled($record->phone))
            ->modalDescription(fn (ContactMessage $record): string => "Write the reply here, then open WhatsApp to {$record->phone} with it already typed.")
            ->schema([
                Textarea::make('body')
                    ->label('Reply')
                    ->rows(6)
                    ->required()
                    ->maxLength(2000)
                    ->default(fn (ContactMessage $record): string => "Assalamu alaikum {$record->name}, "),
            ])
            ->modalSubmitActionLabel('Save and get WhatsApp link')
            ->action(function (ContactMessage $record, array $data): void {
                $body = (string) $data['body'];
                app(InboxService::class)->recordWhatsappReply($record, $body);

                Notification::make()
                    ->title('Reply saved')
                    ->body('Open WhatsApp to send it, or copy it.')
                    ->success()
                    ->persistent()
                    ->actions([
                        Action::make('openWhatsapp')
                            ->label('Open WhatsApp')
                            ->button()
                            ->url(app(InboxService::class)->whatsappUrl($record, $body), shouldOpenInNewTab: true)
                            ->close(),
                        Action::make('copyReply')
                            ->label('Copy reply')
                            ->link()
                            ->alpineClickHandler('navigator.clipboard.writeText('.Js::from($body).'); $tooltip("Copied")'),
                    ])
                    ->send();
            });
    }

    public static function copyPhone(): Action
    {
        return Action::make('copyPhone')
            ->label('Copy number')
            ->icon(Heroicon::OutlinedPhone)
            ->color('gray')
            ->visible(fn (ContactMessage $record): bool => filled($record->phone))
            ->alpineClickHandler(fn (ContactMessage $record): string => 'navigator.clipboard.writeText('.Js::from((string) $record->phone).'); $tooltip("Copied")');
    }

    public static function addNote(): Action
    {
        return Action::make('addNote')
            ->label('Add internal note')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->modalDescription('Only staff can see notes.')
            ->schema([
                Textarea::make('body')->label('Note')->rows(4)->required()->maxLength(2000),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                app(InboxService::class)->addNote($record, (string) $data['body']);
                Notification::make()->title('Note added')->success()->send();
            });
    }

    public static function assign(): Action
    {
        return Action::make('assign')
            ->label('Assign')
            ->icon(Heroicon::OutlinedUserCircle)
            ->color('gray')
            ->fillForm(fn (ContactMessage $record): array => ['assigned_to' => $record->assigned_to])
            ->schema([
                Select::make('assigned_to')
                    ->label('Staff member')
                    ->options(fn (): array => app(InboxService::class)->staffRecipients()->pluck('name', 'id')->all())
                    ->searchable()
                    ->placeholder('Nobody'),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                app(InboxService::class)->assign($record, filled($data['assigned_to'] ?? null) ? (int) $data['assigned_to'] : null);
                Notification::make()->title('Assignment saved')->success()->send();
            });
    }

    public static function close(): Action
    {
        return Action::make('close')
            ->label('Close')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('gray')
            ->visible(fn (ContactMessage $record): bool => $record->status !== ContactMessage::STATUS_CLOSED)
            ->action(function (ContactMessage $record): void {
                app(InboxService::class)->close($record);
                Notification::make()->title('Message closed')->success()->send();
            });
    }

    public static function reopen(): Action
    {
        return Action::make('reopen')
            ->label('Reopen')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->visible(fn (ContactMessage $record): bool => $record->status === ContactMessage::STATUS_CLOSED)
            ->action(function (ContactMessage $record): void {
                app(InboxService::class)->reopen($record);
                Notification::make()->title('Message reopened')->success()->send();
            });
    }
}
