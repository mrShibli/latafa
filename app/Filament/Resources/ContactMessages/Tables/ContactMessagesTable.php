<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\ContactMessages\Support\InboxActions;
use App\Models\ContactMessage;
use App\Services\InboxService;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Search name, contact, message or order')
            ->recordClasses(fn (ContactMessage $record): ?string => $record->status === ContactMessage::STATUS_NEW ? 'font-semibold' : null)
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->description(fn (ContactMessage $record): string => $record->contact),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ContactMessage::TYPE_LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => $state === ContactMessage::TYPE_WHOLESALE ? 'info' : 'gray'),
                TextColumn::make('message')->limit(60)->searchable()->wrap(),
                TextColumn::make('order_id')->label('Order')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ContactMessage::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => ContactMessage::STATUS_COLORS[$state] ?? 'gray'),
                TextColumn::make('assignee.name')->label('Assigned')->placeholder('—')->toggleable(),
                TextColumn::make('replies_count')->label('Replies')->counts('replies')->alignEnd()->toggleable(),
                TextColumn::make('created_at')->label('Received')->since()->dateTimeTooltip()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ContactMessage::STATUS_LABELS),
                SelectFilter::make('type')->options(ContactMessage::TYPE_LABELS),
                SelectFilter::make('assigned_to')
                    ->label('Assigned to')
                    ->options(fn (): array => app(InboxService::class)->staffRecipients()->pluck('name', 'id')->all())
                    ->searchable(),
                TernaryFilter::make('has_order')
                    ->label('Mentions an order')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('order_id'),
                        false: fn (Builder $query): Builder => $query->whereNull('order_id'),
                    ),
            ])
            ->recordUrl(fn (ContactMessage $record): string => ContactMessageResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Open')->button()->outlined(),
                ActionGroup::make([
                    InboxActions::replyByEmail(),
                    InboxActions::replyByWhatsapp(),
                    InboxActions::emailStaff(),
                    InboxActions::addNote(),
                    InboxActions::assign(),
                    InboxActions::close(),
                    InboxActions::reopen(),
                ])->tooltip('Message actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('closeSelected')
                        ->label('Close')
                        ->icon('heroicon-o-check-circle')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records->each(fn (ContactMessage $record) => app(InboxService::class)->close($record))),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
