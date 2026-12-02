<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogsTable
{
    /**
     * @param  bool  $showUser  hide the staff column where the table is already scoped to one person
     */
    public static function configure(Table $table, bool $showUser = true): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->searchPlaceholder('Search description or action')
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime('d M Y, h:i A')
                    ->description(fn (ActivityLog $record): string => $record->created_at?->diffForHumans() ?? '')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Staff')
                    ->placeholder('System / customer')
                    ->visible($showUser),
                TextColumn::make('module')
                    ->label('Feature')
                    ->badge()
                    ->formatStateUsing(fn (ActivityLog $record): string => $record->moduleLabel()),
                TextColumn::make('description')
                    ->searchable(['description', 'action'])
                    ->wrap()
                    ->placeholder(fn (ActivityLog $record): string => $record->action),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('user_agent')->label('Device')->limit(40)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Staff member')
                    ->options(fn (): array => User::query()->whereNotNull('role')->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->visible($showUser),
                SelectFilter::make('module')
                    ->label('Feature')
                    ->multiple()
                    ->options(ActivityLog::MODULE_LABELS),
                SelectFilter::make('action')
                    ->options(fn (): array => ActivityLog::query()->distinct()->orderBy('action')->limit(300)->pluck('action', 'action')->all())
                    ->searchable(),
                Filter::make('happened_between')
                    ->label('Date and time')
                    ->schema([
                        DateTimePicker::make('from')->label('From')->seconds(false),
                        DateTimePicker::make('until')->label('Until')->seconds(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $inner, $from): Builder => $inner->where('created_at', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $inner, $until): Builder => $inner->where('created_at', '<=', $until))),
            ], layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (ActivityLog $record): string => $record->description ?? $record->action)
                    ->modalContent(fn (ActivityLog $record) => view('filament.activity-log-details', ['log' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
            ])
            ->headerActions([
                Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('gray')
                    ->action(fn ($livewire): StreamedResponse => self::export($livewire->getFilteredSortedTableQuery())),
            ]);
    }

    public static function export(Builder $query): StreamedResponse
    {
        return CsvExport::fromQuery(
            'activity-log-'.now()->format('Y-m-d').'.csv',
            $query->with('user')->reorder('activity_logs.id', 'desc'),
            ['When', 'Staff', 'Feature', 'Action', 'Description', 'Record type', 'Record ID', 'Old values', 'New values', 'IP', 'Device'],
            fn (ActivityLog $log): array => [
                $log->created_at?->format('Y-m-d H:i:s'),
                $log->user?->name,
                $log->moduleLabel(),
                $log->action,
                $log->description,
                $log->subject_type ? class_basename($log->subject_type) : null,
                $log->subject_id,
                isset($log->properties['old']) ? json_encode($log->properties['old'], JSON_UNESCAPED_UNICODE) : null,
                isset($log->properties['new']) ? json_encode($log->properties['new'], JSON_UNESCAPED_UNICODE) : null,
                $log->ip_address,
                $log->user_agent,
            ],
        );
    }
}
