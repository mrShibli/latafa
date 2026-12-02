<?php

namespace App\Filament\Resources\StockAlerts\Tables;

use App\Models\StockAlert;
use App\Services\StockAlertNotifier;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Js;

class StockAlertsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['product', 'handledBy']))
            ->defaultSort('created_at', 'desc')
            ->groups([
                Group::make('product.name')->label('Product')->collapsible(),
            ])
            ->defaultGroup('product.name')
            ->columns([
                TextColumn::make('product.name')->label('Product')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('name')->label('Customer')->placeholder('—')->searchable(),
                TextColumn::make('phone')->searchable()->placeholder('—')->copyable(),
                TextColumn::make('email')->searchable()->placeholder('—')
                    ->description(fn (StockAlert $record): ?string => $record->unsubscribed_at ? 'Unsubscribed' : null),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => StockAlert::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        StockAlert::STATUS_READY => 'success',
                        StockAlert::STATUS_DONE => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('product.stock_qty')->label('Stock')->alignEnd(),
                TextColumn::make('email_sent_at')->label('Email sent')->since()->placeholder('—')->toggleable(),
                TextColumn::make('whatsapp_done_at')->label('WhatsApp')->since()->placeholder('—')->toggleable(),
                TextColumn::make('handledBy.name')->label('Done by')->placeholder('—')
                    ->description(fn (StockAlert $record): ?string => $record->done_at?->format('d M, h:i A'))
                    ->toggleable(),
                TextColumn::make('source')->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('note')->limit(30)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Asked')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('has_email')
                    ->label('Has email')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('email')->where('email', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->whereNull('email')->orWhere('email', '')),
                    ),
                TernaryFilter::make('has_phone')
                    ->label('Has phone / WhatsApp')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('phone')->where('phone', '!=', ''),
                        false: fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->whereNull('phone')->orWhere('phone', '')),
                    ),
                SelectFilter::make('product')->relationship('product', 'name')->searchable()->preload(),
                Filter::make('created_at')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $inner, string $date) => $inner->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $inner, string $date) => $inner->whereDate('created_at', '<=', $date))),
            ])
            ->recordActions([
                Action::make('sendEmail')
                    ->label('Send email')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('primary')
                    ->visible(fn (StockAlert $record): bool => $record->canEmail() && $record->status !== StockAlert::STATUS_WAITING)
                    ->requiresConfirmation()
                    ->modalDescription(fn (StockAlert $record): string => app(StockAlertNotifier::class)->render($record, 'email_subject'))
                    ->action(function (StockAlert $record): void {
                        app(StockAlertNotifier::class)->sendEmail($record);
                        Notification::make()->title('Email queued to '.$record->email)->success()->send();
                    }),
                Action::make('openWhatsapp')
                    ->label('Open WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->visible(fn (StockAlert $record): bool => filled($record->phone))
                    ->url(fn (StockAlert $record): ?string => app(StockAlertNotifier::class)->whatsappUrl($record))
                    ->openUrlInNewTab(),
                Action::make('markDone')
                    ->label('Mark done')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('gray')
                    ->visible(fn (StockAlert $record): bool => $record->status !== StockAlert::STATUS_DONE)
                    ->action(function (StockAlert $record): void {
                        $notifier = app(StockAlertNotifier::class);
                        filled($record->phone) && ! $record->email_sent_at
                            ? $notifier->markWhatsappDone($record)
                            : $notifier->markDone($record);
                        Notification::make()->title('Marked done')->success()->send();
                    }),
                ActionGroup::make([
                    Action::make('copyNumber')
                        ->label('Copy number')
                        ->icon(Heroicon::OutlinedPhone)
                        ->visible(fn (StockAlert $record): bool => filled($record->phone))
                        ->alpineClickHandler(fn (StockAlert $record): string => 'navigator.clipboard.writeText('.Js::from((string) $record->phone).'); $tooltip("Copied")'),
                    Action::make('copyMessage')
                        ->label('Copy message')
                        ->icon(Heroicon::OutlinedClipboardDocument)
                        ->alpineClickHandler(fn (StockAlert $record): string => 'navigator.clipboard.writeText('.Js::from(app(StockAlertNotifier::class)->render($record, 'whatsapp')).'); $tooltip("Copied")'),
                    Action::make('reopen')
                        ->label('Reopen')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->visible(fn (StockAlert $record): bool => $record->status === StockAlert::STATUS_DONE)
                        ->action(fn (StockAlert $record) => $record->forceFill([
                            'status' => $record->product?->in_stock ? StockAlert::STATUS_READY : StockAlert::STATUS_WAITING,
                            'done_at' => null,
                            'notified' => false,
                        ])->save()),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('sendEmails')
                        ->label('Send email to selected')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $notifier = app(StockAlertNotifier::class);
                            $sent = $records
                                ->filter(fn (StockAlert $alert): bool => $alert->status !== StockAlert::STATUS_WAITING)
                                ->filter(fn (StockAlert $alert): bool => $notifier->sendEmail($alert))
                                ->count();
                            Notification::make()
                                ->title("{$sent} email(s) queued")
                                ->body($sent < $records->count() ? 'Skipped: no email, unsubscribed, or product still out of stock.' : null)
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('markDone')
                        ->label('Mark selected done')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(fn (Collection $records) => $records->each(fn (StockAlert $alert) => app(StockAlertNotifier::class)->markDone($alert)))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }
}
