<?php

namespace App\Filament\Resources\Staff\RelationManagers;

use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

class ActivityLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'activityLogs';

    protected static ?string $title = 'Activity';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table, showUser: false)
            ->recordTitleAttribute('description');
    }
}
