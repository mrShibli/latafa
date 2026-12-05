<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\HtmlString;

class ManageSeoAudit extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $navigationLabel = 'SEO audit';

    protected static ?string $title = 'SEO audit';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing & SEO';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'seo-audit';

    public string $summaryHtml = '';

    public string $findingsHtml = '';

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $this->refreshFromSettings();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Last run')
                ->schema([
                    Placeholder::make('summary')
                        ->hiddenLabel()
                        ->content(fn (): HtmlString => new HtmlString($this->summaryHtml)),
                ]),
            Section::make('Findings')
                ->schema([
                    Placeholder::make('findings')
                        ->hiddenLabel()
                        ->content(fn (): HtmlString => new HtmlString($this->findingsHtml)),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runAudit')
                ->label('Run audit')
                ->icon(Heroicon::OutlinedPlay)
                ->action(function (): void {
                    Artisan::call('seo:audit', ['--write' => true]);
                    $this->refreshFromSettings();

                    $seo = Setting::group('seo');
                    Notification::make()
                        ->title('SEO audit finished')
                        ->body('Pass '.(int) ($seo['last_audit_pass'] ?? 0)
                            .' · Warn '.(int) ($seo['last_audit_warn'] ?? 0)
                            .' · Fail '.(int) ($seo['last_audit_fail'] ?? 0))
                        ->success()
                        ->send();
                }),
            Action::make('openSeoSettings')
                ->label('SEO settings')
                ->color('gray')
                ->url(ManageSeoSettings::getUrl()),
        ];
    }

    private function refreshFromSettings(): void
    {
        $seo = Setting::group('seo');
        $lastAt = is_string($seo['last_audit_at'] ?? null)
            ? Carbon::parse($seo['last_audit_at'])->timezone(config('app.timezone'))->toDayDateTimeString()
            : null;

        $pass = (int) ($seo['last_audit_pass'] ?? 0);
        $warn = (int) ($seo['last_audit_warn'] ?? 0);
        $fail = (int) ($seo['last_audit_fail'] ?? 0);
        $report = is_string($seo['last_audit_report'] ?? null) ? $seo['last_audit_report'] : null;

        $this->summaryHtml = $lastAt
            ? '<div class="space-y-1 text-sm">'
                .'<div><strong>Last run:</strong> '.e($lastAt).'</div>'
                .'<div><strong>Pass:</strong> '.e((string) $pass)
                .' · <strong>Warn:</strong> '.e((string) $warn)
                .' · <strong>Fail:</strong> '.e((string) $fail).'</div>'
                .($report ? '<div><strong>Report:</strong> '.e($report).'</div>' : '')
                .'</div>'
            : '<p class="text-sm text-gray-500">No audit has been run yet. Click “Run audit”.</p>';

        $findings = is_array($seo['last_audit_findings'] ?? null) ? $seo['last_audit_findings'] : [];
        if ($findings === []) {
            $this->findingsHtml = '<p class="text-sm text-gray-500">Findings will appear here after an audit run.</p>';

            return;
        }

        $rows = '';
        foreach ($findings as $row) {
            if (! is_array($row)) {
                continue;
            }

            $status = strtoupper((string) ($row['status'] ?? ''));
            $color = match ($row['status'] ?? '') {
                'pass' => 'text-green-600',
                'warn' => 'text-amber-600',
                'fail' => 'text-red-600',
                default => 'text-gray-600',
            };

            $rows .= '<tr class="border-b border-gray-200 dark:border-gray-700">'
                .'<td class="py-2 pr-3 font-medium '.$color.'">'.e($status).'</td>'
                .'<td class="py-2 pr-3">'.e((string) ($row['area'] ?? '')).'</td>'
                .'<td class="py-2 pr-3">'.e((string) ($row['check'] ?? '')).'</td>'
                .'<td class="py-2">'.e((string) ($row['detail'] ?? '')).'</td>'
                .'</tr>';
        }

        $this->findingsHtml = '<div class="overflow-x-auto"><table class="w-full text-left text-sm">'
            .'<thead><tr class="border-b border-gray-300 dark:border-gray-600">'
            .'<th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Area</th><th class="py-2 pr-3">Check</th><th class="py-2">Detail</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table></div>';
    }
}
