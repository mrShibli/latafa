<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime()->sortable(),
                TextColumn::make('user.name')->label('User'),
                TextColumn::make('action')->searchable()->badge(),
                TextColumn::make('subject_type')->label('Subject')->toggleable(),
                TextColumn::make('subject_id')->label('ID')->toggleable(),
                TextColumn::make('properties')->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state) : $state)->limit(60),
            ]);
    }
}
