<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Page;
use App\Support\HeroSlides;
use App\Support\ImageUploadHints;
use App\Support\SectionCatalog;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Page')
                ->schema([
                    TextInput::make('title')->label('Title (EN)')->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, Get $get, Set $set, string $operation): void {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('title_bn')->label('Title (BN)')->helperText('Optional Bangla'),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->alphaDash()
                        ->disabled(fn (?Page $record): bool => $record !== null && SectionCatalog::isSystemPage($record->slug))
                        ->dehydrated()
                        ->live(onBlur: true)
                        ->helperText(fn (?string $state): string => blank($state) || SectionCatalog::isSystemPage((string) $state)
                            ? 'Built-in page. Its address is fixed.'
                            : 'Public address: '.url('/pages/'.$state)),
                    Toggle::make('is_published')->default(true)->inline(false),
                ])
                ->columns(2),
            Section::make('Search and sharing')
                ->description('These fields drive the browser tab title, meta description, and social share preview for this page.')
                ->schema([
                    TextInput::make('meta_title')
                        ->label('Meta title (EN)')
                        ->helperText('Shown in the browser tab and search results. Leave blank to use the page title.'),
                    TextInput::make('meta_title_bn')->label('Meta title (BN)'),
                    Textarea::make('meta_description')
                        ->label('Meta description (EN)')
                        ->rows(3)
                        ->helperText('Short summary for search results. Falls back to site-wide SEO defaults when empty.'),
                    Textarea::make('meta_description_bn')
                        ->label('Meta description (BN)')
                        ->rows(3),
                    FileUpload::make('og_image')
                        ->image()
                        ->directory('seo')
                        ->helperText(ImageUploadHints::openGraph()),
                    Toggle::make('robots_index')
                        ->label('Allow indexing')
                        ->default(true)
                        ->helperText('When off, the page sends noindex and is excluded from the sitemap.'),
                    Toggle::make('robots_follow')
                        ->label('Allow following links')
                        ->default(true),
                    TextInput::make('canonical_url')
                        ->label('Canonical URL override')
                        ->url()
                        ->helperText('Leave blank to use the locale-aware page URL.')
                        ->columnSpanFull(),
                ])
                ->columns(2),
            Section::make('Sections')
                ->description('Each section is one block on the page. Pick its type, fill the fields, and drag to reorder.')
                ->schema([
                    Repeater::make('sections')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->collapsible()
                        ->cloneable()
                        ->defaultItems(0)
                        ->addActionLabel('Add section')
                        ->itemLabel(fn (array $state): string => (SectionCatalog::type($state['type'] ?? null)['label'] ?? 'Unknown section · '.($state['key'] ?? ''))
                            .(($state['is_visible'] ?? true) ? '' : ' (hidden)'))
                        ->mutateRelationshipDataBeforeFillUsing(fn (array $data): array => ($data['key'] ?? null) === 'hero'
                            ? [...$data, 'content' => HeroSlides::normalise($data['content'] ?? [])]
                            : $data)
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::prepareSection($data))
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::prepareSection($data))
                        ->schema([
                            Grid::make(3)->schema([
                                Select::make('type')
                                    ->label('Section type')
                                    ->options(fn (Get $get): array => SectionCatalog::typeOptions($get('../../slug')))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        if ($state && ! SectionCatalog::isBlock($state)) {
                                            $set('key', $state);
                                        }
                                    })
                                    ->columnSpan(2),
                                Toggle::make('is_visible')->label('Show on site')->default(true)->inline(false),
                            ]),
                            Hidden::make('key'),
                            Group::make(fn (Get $get): array => SectionFields::forType($get('type')))
                                ->statePath('content')
                                ->key(fn (Get $get): string => 'content-'.($get('type') ?? 'none')),
                            SectionFields::jsonPanel(),
                        ]),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepareSection(array $data): array
    {
        $type = $data['type'] ?? null;

        if (blank($data['key'] ?? null) || ($type && ! SectionCatalog::isBlock($type) && $data['key'] !== $type)) {
            $data['key'] = $type ? SectionCatalog::keyFor($type) : 'section-'.Str::lower(Str::random(6));
        }

        if (! SectionCatalog::type($type)) {
            unset($data['content']);

            return $data;
        }

        $data['content'] = SectionFields::plainContent($data['content'] ?? []);

        return $data;
    }
}
