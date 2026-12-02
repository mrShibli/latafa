<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('loggingSettings')
                ->label('Logging settings')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->visible(fn (): bool => (bool) Auth::user()?->isSuperAdmin())
                ->fillForm(fn (): array => [
                    'enabled' => ActivityLog::isEnabled(),
                    'retention_days' => ActivityLog::retentionDays(),
                ])
                ->modalDescription('Changes to these switches are always recorded, even when logging is off. Logging for one staff member is switched on their Staff page.')
                ->schema([
                    Toggle::make('enabled')->label('Record staff activity'),
                    TextInput::make('retention_days')
                        ->label('Keep entries for')
                        ->numeric()
                        ->minValue(7)
                        ->maxValue(3650)
                        ->suffix('days')
                        ->required()
                        ->helperText('Older entries are deleted every night.'),
                ])
                ->action(function (array $data): void {
                    Setting::setMany('activity', [
                        'enabled' => (bool) $data['enabled'],
                        'retention_days' => (int) $data['retention_days'],
                    ]);
                    Notification::make()->title('Logging settings saved')->success()->send();
                }),
        ];
    }
}
