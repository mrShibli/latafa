<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Services\PageSectionTransfer;
use App\Support\SectionCatalog;
use App\Support\SiteLinks;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @property Page $record
 */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewOnSite')
                ->label('View on site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => self::publicUrl($this->record), shouldOpenInNewTab: true),
            Action::make('linkDirectory')
                ->label('Find link')
                ->icon(Heroicon::OutlinedLink)
                ->color('gray')
                ->modalHeading('Find a Category, Edit, Product, or Page URL')
                ->modalDescription('Search below and submit to get the exact relative URL to paste into any section link field.')
                ->schema([
                    Select::make('url')
                        ->label('Destination')
                        ->options(fn (): array => SiteLinks::options())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    Notification::make()
                        ->title('Link ready to copy')
                        ->body((string) $data['url'])
                        ->success()
                        ->persistent()
                        ->send();
                }),
            ActionGroup::make([
                Action::make('exportSections')
                    ->label('Export sections (JSON)')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->action(fn (): StreamedResponse => response()->streamDownload(
                        fn () => print json_encode(app(PageSectionTransfer::class)->export($this->record), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        $this->record->slug.'-sections.json',
                        ['Content-Type' => 'application/json'],
                    )),
                Action::make('importSections')
                    ->label('Import sections (JSON)')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalDescription('Paste an exported file or JSON written by an AI. Every section is checked first; if anything is wrong, nothing is saved.')
                    ->schema([
                        Textarea::make('json')->label('JSON')->rows(14)->required()
                            ->extraInputAttributes(['class' => 'font-mono text-xs', 'spellcheck' => 'false']),
                        Radio::make('mode')
                            ->options([
                                'merge' => 'Add and update — keep sections not in the file',
                                'replace' => 'Replace — the page will have exactly these sections',
                            ])
                            ->default('merge')
                            ->required(),
                    ])
                    ->action(function (array $data, Action $action): void {
                        $result = app(PageSectionTransfer::class)->import($this->record, (string) $data['json'], $data['mode'] === 'replace');

                        if ($result['errors'] !== []) {
                            Notification::make()
                                ->title('Nothing imported')
                                ->body(implode("\n", array_slice($result['errors'], 0, 6)))
                                ->danger()
                                ->persistent()
                                ->send();
                            $action->halt();
                        }

                        Notification::make()->title($result['imported'].' section(s) imported')->success()->send();
                        $this->redirect(PageResource::getUrl('edit', ['record' => $this->record]));
                    }),
            ])
                ->label('Import / export')
                ->icon(Heroicon::OutlinedArrowsUpDown)
                ->button()
                ->color('gray'),
            ActionGroup::make([
                DeleteAction::make()
                    ->hidden(fn (): bool => SectionCatalog::isSystemPage($this->record->slug)),
            ])
                ->label('More')
                ->icon(Heroicon::EllipsisVertical)
                ->color('gray')
                ->button()
                ->hidden(fn (): bool => SectionCatalog::isSystemPage($this->record->slug)),
        ];
    }

    public static function publicUrl(Page $page): string
    {
        return match (true) {
            $page->slug === 'home' => url('/'),
            str_starts_with($page->slug, 'policy-') => route('policies.show', substr($page->slug, 7)),
            SectionCatalog::isSystemPage($page->slug) => url('/'.$page->slug),
            default => route('pages.show', $page->slug),
        };
    }
}
