<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Support\ImageUploadHints;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Category')->columnSpanFull()->tabs([
                Tab::make('General')->schema([
                    TextInput::make('name')->label('Name (EN)')->required()->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                    TextInput::make('name_bn')->label('Name (BN)')->helperText('Optional Bangla'),
                    TextInput::make('slug')->required()->unique(ignoreRecord: true),
                    Textarea::make('description')->label('Description (EN)')->rows(3)->columnSpanFull(),
                    Textarea::make('description_bn')->label('Description (BN)')->rows(3)->columnSpanFull(),
                    FileUpload::make('image')
                        ->image()
                        ->directory('categories')
                        ->helperText(ImageUploadHints::categoryTile()),
                    FileUpload::make('banner_image')
                        ->image()
                        ->directory('categories')
                        ->helperText(ImageUploadHints::categoryBanner()),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_active')->default(true),
                    Toggle::make('show_in_nav')->default(true),
                    Toggle::make('show_on_home')->default(true),
                ])->columns(2),
                Tab::make('Collection page')->schema([
                    Select::make('collection_settings.default_sort')
                        ->options([
                            'newest' => 'Newest',
                            'price_asc' => 'Price: Low to High',
                            'price_desc' => 'Price: High to Low',
                        ])
                        ->default('newest'),
                    CheckboxList::make('collection_settings.filters')
                        ->options([
                            'price' => 'Price',
                            'fabric' => 'Fabric',
                            'stitching' => 'Stitching',
                            'size' => 'Size',
                            'tag' => 'Tag',
                        ])
                        ->columns(2),
                    TextInput::make('collection_settings.promo_text'),
                    TextInput::make('collection_settings.promo_url'),
                    Textarea::make('collection_settings.empty_state')->rows(2),
                ]),
                Tab::make('SEO')->schema([
                    TextInput::make('meta_title')->label('Meta title (EN)'),
                    TextInput::make('meta_title_bn')->label('Meta title (BN)'),
                    Textarea::make('meta_description')->label('Meta description (EN)')->rows(3),
                    Textarea::make('meta_description_bn')->label('Meta description (BN)')->rows(3),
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
                        ->helperText('Leave blank to use the locale-aware collection URL.')
                        ->columnSpanFull(),
                ])->columns(2),
            ]),
        ]);
    }
}
