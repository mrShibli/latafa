<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use App\Models\OrderItem;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimelineRelationManager extends RelationManager
{
    protected static string $relationship = 'activityLogs';

    protected static ?string $title = 'Timeline';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table)
            ->recordTitleAttribute('description')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with('user')
                ->orWhere(fn (Builder $lines): Builder => $lines
                    ->where('subject_type', OrderItem::class)
                    ->where('properties->order_id', $this->getOwnerRecord()->getKey())));
    }
}
