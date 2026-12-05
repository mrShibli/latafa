<?php

namespace App\Filament\Pages;

use App\Http\Controllers\SeoController;
use App\Models\Setting;
use App\Services\SitemapBuilder;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class ManageSitemapTools extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'Sitemap';

    protected static ?string $title = 'Sitemap';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing & SEO';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'sitemap-tools';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public string $statusHtml = '';

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $this->fillFromSettings();
        $this->refreshStatus();
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Status')
                ->schema([
                    Placeholder::make('status_summary')
                        ->label('Cache')
                        ->content(fn (): HtmlString => new HtmlString($this->statusHtml)),
                ]),

            Section::make('Generation options')
                ->description('Saved options are used by Regenerate all. Scope buttons rebuild only that URL group (useful when the catalog is large).')
                ->schema([
                    TextInput::make('urls_per_file')
                        ->label('URLs per sitemap file')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(50000)
                        ->required()
                        ->helperText('When total URLs exceed this, /sitemap.xml becomes a sitemap index with chunk files.'),
                    TextInput::make('feed_description_limit')
                        ->label('Facebook feed description limit')
                        ->numeric()
                        ->minValue(100)
                        ->maxValue(10000)
                        ->required()
                        ->helperText('Character limit applied to /feeds/facebook-catalog.csv descriptions.'),
                    Toggle::make('include_static')->label('Include static pages'),
                    Toggle::make('include_categories')->label('Include categories'),
                    Toggle::make('include_products')->label('Include products'),
                    Toggle::make('include_collections')->label('Include collections / edits'),
                    Toggle::make('include_policies')->label('Include policy pages'),
                    Toggle::make('include_pages')->label('Include custom CMS pages'),
                ])
                ->columns(2),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('saveOptions')
                ->footer([
                    Actions::make([
                        Action::make('saveOptions')
                            ->label('Save options')
                            ->submit('saveOptions'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('regenerateAll')->label('Everything')->action('regenerateAll'),
                Action::make('regenerateProducts')->label('Products only')->action('regenerateProducts'),
                Action::make('regenerateCategories')->label('Categories only')->action('regenerateCategories'),
                Action::make('regenerateCollections')->label('Collections only')->action('regenerateCollections'),
                Action::make('regeneratePages')->label('CMS pages only')->action('regeneratePages'),
            ])
                ->label('Regenerate')
                ->icon(Heroicon::OutlinedArrowPath)
                ->button(),
            Action::make('openSitemap')
                ->label('View sitemap')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(url('/sitemap.xml'), shouldOpenInNewTab: true),
            ActionGroup::make([
                Action::make('resetRobots')
                    ->label('Reset robots.txt')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Replaces your robots.txt text with the default rules.')
                    ->action('resetRobots'),
            ])
                ->label('More')
                ->icon(Heroicon::EllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    public function saveOptions(): void
    {
        $data = $this->form->getState();
        $this->persistOptions($data);
        $this->fillFromSettings();
        $this->refreshStatus();

        Notification::make()->title('Sitemap options saved')->success()->send();
    }

    public function regenerateAll(): void
    {
        $this->persistOptions($this->form->getState());
        $result = app(SitemapBuilder::class)->regenerate();
        $this->fillFromSettings();
        $this->refreshStatus();

        Notification::make()
            ->title('Sitemap regenerated')
            ->body($result['url_count'].' URLs · '.$result['file_count'].' file(s) · mode '.$result['mode'])
            ->success()
            ->send();
    }

    public function regenerateProducts(): void
    {
        $this->regenerateScope(['products'], 'Products sitemap regenerated');
    }

    public function regenerateCategories(): void
    {
        $this->regenerateScope(['categories'], 'Categories sitemap regenerated');
    }

    public function regenerateCollections(): void
    {
        $this->regenerateScope(['collections'], 'Collections sitemap regenerated');
    }

    public function regeneratePages(): void
    {
        $this->regenerateScope(['pages'], 'CMS pages sitemap regenerated');
    }

    public function resetRobots(): void
    {
        Setting::setValue('seo', 'robots', SeoController::defaultRobots());

        Notification::make()
            ->title('robots.txt reset to default')
            ->body('Edit the full text anytime under Marketing & SEO → SEO settings.')
            ->success()
            ->send();
    }

    /**
     * @param  list<string>  $scopes
     */
    private function regenerateScope(array $scopes, string $title): void
    {
        $this->persistOptions($this->form->getState());
        $result = app(SitemapBuilder::class)->regenerate($scopes);
        $this->fillFromSettings();
        $this->refreshStatus();

        Notification::make()
            ->title($title)
            ->body($result['url_count'].' URLs cached · '.$result['file_count'].' file(s) · mode '.$result['mode'])
            ->success()
            ->send();
    }

    private function refreshStatus(): void
    {
        $status = app(SitemapBuilder::class)->status();
        $last = $status['last_generated_at']
            ? Carbon::parse($status['last_generated_at'])->timezone(config('app.timezone'))->toDayDateTimeString()
            : 'Never — live fallback until you regenerate';

        $files = $status['files'] !== []
            ? collect($status['files'])->map(fn (string $file): string => e($file))->implode('<br>')
            : '—';

        $this->statusHtml = '<div class="space-y-1 text-sm">'
            .'<div><strong>Last generated:</strong> '.e($last).'</div>'
            .'<div><strong>Cached URLs:</strong> '.e((string) $status['url_count'])
            .' · <strong>Live URL count:</strong> '.e((string) $status['live_url_count']).'</div>'
            .'<div><strong>Mode:</strong> '.e($status['mode'] ?? 'live').' · <strong>Files:</strong> '.e((string) $status['file_count']).'</div>'
            .'<div class="mt-2"><strong>Public URL:</strong> <a class="underline" href="'.e(url('/sitemap.xml')).'" target="_blank" rel="noopener">'.e(url('/sitemap.xml')).'</a></div>'
            .'<div class="mt-2 text-gray-500">Cached files:<br>'.$files.'</div>'
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistOptions(array $data): void
    {
        Setting::setMany(SitemapBuilder::SETTING_GROUP, [
            'urls_per_file' => max(1, (int) ($data['urls_per_file'] ?? 5000)),
            'feed_description_limit' => max(100, (int) ($data['feed_description_limit'] ?? 5000)),
            'include_static' => (bool) ($data['include_static'] ?? true),
            'include_categories' => (bool) ($data['include_categories'] ?? true),
            'include_products' => (bool) ($data['include_products'] ?? true),
            'include_collections' => (bool) ($data['include_collections'] ?? true),
            'include_policies' => (bool) ($data['include_policies'] ?? true),
            'include_pages' => (bool) ($data['include_pages'] ?? true),
        ]);
    }

    private function fillFromSettings(): void
    {
        $options = app(SitemapBuilder::class)->options();

        $this->form->fill([
            'urls_per_file' => $options['urls_per_file'],
            'feed_description_limit' => $options['feed_description_limit'],
            'include_static' => $options['include_static'],
            'include_categories' => $options['include_categories'],
            'include_products' => $options['include_products'],
            'include_collections' => $options['include_collections'],
            'include_policies' => $options['include_policies'],
            'include_pages' => $options['include_pages'],
        ]);
    }
}
