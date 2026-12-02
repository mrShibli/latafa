<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;

    public function getTabs(): array
    {
        $needsReply = fn (Builder $query): Builder => $query->whereIn('status', [ContactMessage::STATUS_NEW, ContactMessage::STATUS_OPEN]);

        return [
            'inbox' => Tab::make('Needs reply')
                ->modifyQueryUsing($needsReply)
                ->badge(ContactMessage::query()->whereIn('status', [ContactMessage::STATUS_NEW, ContactMessage::STATUS_OPEN])->count() ?: null),
            'new' => Tab::make('Unread')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ContactMessage::STATUS_NEW))
                ->badge(ContactMessage::query()->unread()->count() ?: null)
                ->badgeColor('danger'),
            'wholesale' => Tab::make('Wholesale')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('type', ContactMessage::TYPE_WHOLESALE)),
            'closed' => Tab::make('Closed')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', ContactMessage::STATUS_CLOSED)),
            'all' => Tab::make('All'),
        ];
    }
}
