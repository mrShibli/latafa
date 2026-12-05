<?php

namespace App\Filament\Resources\Redirects\Pages;

use App\Filament\Resources\Redirects\RedirectResource;
use App\Models\Redirect;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCsv')
                ->label('Import CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->modalHeading('Import redirects')
                ->modalDescription('CSV columns: from_path,to_path,status_code (optional, default 301). One redirect per line.')
                ->form([
                    FileUpload::make('csv')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->disk('local')
                        ->directory('tmp/redirect-imports')
                        ->required(),
                    Textarea::make('preview_help')
                        ->label('Example')
                        ->disabled()
                        ->default("/old-page,/new-page,301\n/legacy,/collections/lawn,301"),
                ])
                ->action(function (array $data): void {
                    $path = $data['csv'] ?? null;
                    if (! is_string($path) || $path === '') {
                        Notification::make()->title('No CSV uploaded')->danger()->send();

                        return;
                    }

                    $contents = Storage::disk('local')->get($path);
                    Storage::disk('local')->delete($path);

                    if (! is_string($contents) || trim($contents) === '') {
                        Notification::make()->title('CSV was empty')->danger()->send();

                        return;
                    }

                    $created = 0;
                    $updated = 0;
                    $skipped = 0;
                    $errors = [];

                    foreach (preg_split("/\r\n|\n|\r/", $contents) as $index => $line) {
                        $line = trim($line);
                        if ($line === '' || str_starts_with($line, 'from_path')) {
                            continue;
                        }

                        $parts = str_getcsv($line);
                        if (count($parts) < 2) {
                            $skipped++;
                            $errors[] = 'Line '.($index + 1).': needs from_path and to_path';

                            continue;
                        }

                        $from = Redirect::normalizePath((string) $parts[0]);
                        $to = trim((string) $parts[1]);
                        $status = isset($parts[2]) && is_numeric($parts[2]) ? (int) $parts[2] : 301;
                        if (! in_array($status, [301, 302], true)) {
                            $status = 301;
                        }

                        try {
                            Redirect::assertValidRule($from, $to);
                        } catch (ValidationException $e) {
                            $skipped++;
                            $errors[] = 'Line '.($index + 1).': '.collect($e->errors())->flatten()->first();

                            continue;
                        }

                        $existing = Redirect::query()->where('from_path', $from)->first();
                        if ($existing) {
                            $existing->update([
                                'to_path' => $to,
                                'status_code' => $status,
                                'is_active' => true,
                            ]);
                            $updated++;
                        } else {
                            Redirect::query()->create([
                                'from_path' => $from,
                                'to_path' => $to,
                                'status_code' => $status,
                                'is_active' => true,
                            ]);
                            $created++;
                        }
                    }

                    $body = "Created {$created}, updated {$updated}, skipped {$skipped}.";
                    if ($errors !== []) {
                        $body .= ' '.implode(' ', array_slice($errors, 0, 3));
                    }

                    Notification::make()
                        ->title('Redirect import finished')
                        ->body($body)
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
