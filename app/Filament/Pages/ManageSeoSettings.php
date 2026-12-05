<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Redirects\RedirectResource;
use App\Http\Controllers\SeoController;
use App\Models\NotFoundHit;
use App\Models\Setting;
use App\Support\ImageUploadHints;
use App\Support\ImageUploadPresets;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\HtmlString;

/**
 * @property-read Schema $form
 */
class ManageSeoSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing & SEO';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'marketing/seo';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem() || StaffAccess::canManageContent();
    }

    public function mount(): void
    {
        $this->form->fill($this->currentValues());
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentValues(): array
    {
        $seo = Setting::group('seo');

        return [
            'default_og' => $seo['default_og'] ?? null,
            'default_meta_title' => $seo['default_meta_title'] ?? '',
            'default_meta_title_bn' => $seo['default_meta_title_bn'] ?? '',
            'default_meta_description' => $seo['default_meta_description'] ?? '',
            'default_meta_description_bn' => $seo['default_meta_description_bn'] ?? '',
            'organization_name' => $seo['organization_name'] ?? '',
            'organization_logo' => $seo['organization_logo'] ?? null,
            'google_site_verification' => $seo['google_site_verification'] ?? '',
            'bing_site_verification' => $seo['bing_site_verification'] ?? '',
            'head_scripts' => $seo['head_scripts'] ?? '',
            'body_scripts' => $seo['body_scripts'] ?? '',
            'robots' => $seo['robots'] ?? SeoController::defaultRobots(),
        ];
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        $notFound = NotFoundHit::query()->orderByDesc('hits')->limit(8)->get()
            ->map(function (NotFoundHit $hit): string {
                $createUrl = RedirectResource::getUrl('create', [
                    'from_path' => $hit->path,
                ]);

                return e($hit->path)
                    .' <span class="text-gray-500">('.$hit->hits.')</span>'
                    .' · <a class="underline" href="'.e($createUrl).'">Create redirect</a>';
            })
            ->implode('<br>');

        return $schema->components([
            Section::make('SEO hub')
                ->description('Shortcuts to the other Marketing & SEO tools.')
                ->schema([
                    Placeholder::make('hub_links')
                        ->hiddenLabel()
                        ->content(new HtmlString(
                            '<div class="flex flex-wrap gap-3 text-sm">'
                            .'<a class="underline" href="'.e(ManageSitemapTools::getUrl()).'">Sitemap tools</a>'
                            .'<a class="underline" href="'.e(RedirectResource::getUrl()).'">Redirects</a>'
                            .'<a class="underline" href="'.e(ManageSeoAudit::getUrl()).'">SEO audit</a>'
                            .'<a class="underline" href="'.e(ManageMetaPixel::getUrl()).'">Meta Pixel</a>'
                            .'<a class="underline" href="'.e(url('/feeds/facebook-catalog.csv')).'" target="_blank" rel="noopener">Facebook catalog feed</a>'
                            .'<a class="underline" href="'.e(url('/sitemap.xml')).'" target="_blank" rel="noopener">Public sitemap</a>'
                            .'</div>'
                        )),
                    Placeholder::make('not_found_hits')
                        ->label('Recent 404 paths')
                        ->content(new HtmlString($notFound !== '' ? $notFound : 'No 404 hits recorded yet.')),
                ]),
            Section::make('Site-wide defaults')
                ->description(new HtmlString(
                    'Used when a CMS page has empty meta fields. Per-page titles and descriptions are edited under '
                    .'<a class="underline" href="'.e(PageResource::getUrl()).'">Pages</a>.'
                ))
                ->schema([
                    ImageUploadPresets::openGraph(
                        FileUpload::make('default_og')
                            ->label('Default share image')
                            ->directory('seo')
                            ->columnSpanFull(),
                        ImageUploadHints::defaultOpenGraph(),
                    ),
                    TextInput::make('default_meta_title')
                        ->label('Default meta title (EN)')
                        ->helperText('Fallback tab title when a page has no meta title.'),
                    TextInput::make('default_meta_title_bn')
                        ->label('Default meta title (BN)'),
                    Textarea::make('default_meta_description')
                        ->label('Default meta description (EN)')
                        ->rows(3)
                        ->helperText('Fallback when a page has no description.'),
                    Textarea::make('default_meta_description_bn')
                        ->label('Default meta description (BN)')
                        ->rows(3),
                    TextInput::make('organization_name')
                        ->label('Organization name')
                        ->helperText('Used in Organization JSON-LD. Defaults to brand name.'),
                    ImageUploadPresets::logo(
                        FileUpload::make('organization_logo')
                            ->label('Organization logo')
                            ->directory('seo'),
                        ImageUploadHints::organizationLogo(),
                    ),
                    TextInput::make('google_site_verification')
                        ->label('Google site verification')
                        ->helperText('Content value from Google Search Console meta tag.'),
                    TextInput::make('bing_site_verification')
                        ->label('Bing site verification')
                        ->helperText('Content value from Bing Webmaster Tools meta tag.'),
                ])
                ->columns(2),
            Section::make('robots.txt')
                ->schema([
                    Textarea::make('robots')
                        ->hiddenLabel()
                        ->rows(8)
                        ->helperText('Served at /robots.txt. Include Disallow rules for private paths and an absolute Sitemap URL.'),
                ]),
            Section::make('Extra scripts')
                ->collapsed()
                ->schema([
                    Textarea::make('head_scripts')
                        ->rows(4)
                        ->helperText('Scripts injected before </head> — GTM, GA4, or other verification snippets.'),
                    Textarea::make('body_scripts')
                        ->rows(4)
                        ->helperText('Scripts injected before </body> — GTM noscript, chat widgets, etc.'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('runSeoAudit')
                ->label('Run SEO audit')
                ->icon('heroicon-o-clipboard-document-check')
                ->action(function (): void {
                    Artisan::call('seo:audit', ['--write' => true]);
                    Notification::make()
                        ->title('SEO audit finished')
                        ->body(Artisan::output())
                        ->success()
                        ->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save')
                            ->submit('save'),
                    ])->sticky()->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Setting::setMany('seo', [
            'default_og' => media_setting_path($data['default_og'] ?? null),
            'default_meta_title' => $data['default_meta_title'] ?? '',
            'default_meta_title_bn' => $data['default_meta_title_bn'] ?? '',
            'default_meta_description' => $data['default_meta_description'] ?? '',
            'default_meta_description_bn' => $data['default_meta_description_bn'] ?? '',
            'organization_name' => $data['organization_name'] ?? '',
            'organization_logo' => media_setting_path($data['organization_logo'] ?? null),
            'google_site_verification' => $data['google_site_verification'] ?? '',
            'bing_site_verification' => $data['bing_site_verification'] ?? '',
            'head_scripts' => $data['head_scripts'] ?? '',
            'body_scripts' => $data['body_scripts'] ?? '',
            'robots' => $data['robots'] ?? '',
        ]);

        Notification::make()->title('SEO settings saved')->success()->send();
    }
}
