<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ContactMessage;
use App\Models\ContactMessageReply;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 2])
                    ->schema([
                        Section::make('Message')
                            ->schema([
                                TextEntry::make('message')
                                    ->hiddenLabel()
                                    ->prose()
                                    ->extraAttributes(['class' => 'whitespace-pre-line']),
                                TextEntry::make('created_at')->label('Received')->dateTime('d M Y, h:i A')->since()->dateTimeTooltip(),
                            ]),
                        Section::make('Conversation')
                            ->description('Replies sent to the customer and internal notes from staff.')
                            ->schema([
                                RepeatableEntry::make('replies')
                                    ->hiddenLabel()
                                    ->placeholder('No replies or notes yet.')
                                    ->schema([
                                        TextEntry::make('channel')
                                            ->hiddenLabel()
                                            ->badge()
                                            ->formatStateUsing(fn (string $state): string => ContactMessageReply::CHANNEL_LABELS[$state] ?? $state)
                                            ->color(fn (string $state): string => $state === ContactMessageReply::CHANNEL_NOTE ? 'gray' : 'success'),
                                        TextEntry::make('author')
                                            ->hiddenLabel()
                                            ->state(fn (ContactMessageReply $record): string => ($record->user?->name ?? 'Staff').' · '.$record->created_at?->format('d M Y, h:i A'))
                                            ->color('gray'),
                                        TextEntry::make('body')
                                            ->hiddenLabel()
                                            ->extraAttributes(['class' => 'whitespace-pre-line'])
                                            ->columnSpanFull(),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
                Grid::make(1)
                    ->columnSpan(['default' => 3, 'lg' => 1])
                    ->schema([
                        Section::make('Sender')
                            ->schema([
                                TextEntry::make('name'),
                                TextEntry::make('email')->placeholder('Not given')->copyable(),
                                TextEntry::make('phone')->placeholder('Not given')->copyable(),
                                TextEntry::make('contact')
                                    ->label('As typed')
                                    ->visible(fn (ContactMessage $record): bool => ! filled($record->email) && ! filled($record->phone)),
                                TextEntry::make('user.name')
                                    ->label('Customer account')
                                    ->placeholder('No matching account')
                                    ->url(fn (ContactMessage $record): ?string => $record->user_id ? CustomerResource::getUrl('edit', ['record' => $record->user_id]) : null),
                            ]),
                        Section::make('Details')
                            ->schema([
                                TextEntry::make('type')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => ContactMessage::TYPE_LABELS[$state] ?? $state)
                                    ->color(fn (string $state): string => $state === ContactMessage::TYPE_WHOLESALE ? 'info' : 'gray'),
                                TextEntry::make('status')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => ContactMessage::STATUS_LABELS[$state] ?? $state)
                                    ->color(fn (string $state): string => ContactMessage::STATUS_COLORS[$state] ?? 'gray'),
                                TextEntry::make('assignee.name')->label('Assigned to')->placeholder('Nobody'),
                                TextEntry::make('order_id')
                                    ->label('Order number given')
                                    ->placeholder('None')
                                    ->url(fn (ContactMessage $record): ?string => $record->matched_order_id ? OrderResource::getUrl('edit', ['record' => $record->matched_order_id]) : null)
                                    ->helperText(fn (ContactMessage $record): ?string => filled($record->order_id) && ! $record->matched_order_id ? 'No order with this number' : null),
                            ]),
                        Section::make('Earlier messages from this sender')
                            ->collapsible()
                            ->visible(fn (ContactMessage $record): bool => $record->earlierFromSameSender()->isNotEmpty())
                            ->schema([
                                RepeatableEntry::make('earlier')
                                    ->hiddenLabel()
                                    ->state(fn (ContactMessage $record): array => $record->earlierFromSameSender()->all())
                                    ->schema([
                                        TextEntry::make('message')
                                            ->hiddenLabel()
                                            ->limit(80)
                                            ->url(fn (ContactMessage $record): string => ContactMessageResource::getUrl('view', ['record' => $record]))
                                            ->helperText(fn (ContactMessage $record): string => $record->created_at?->format('d M Y').' · '.(ContactMessage::STATUS_LABELS[$record->status] ?? $record->status)),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
