<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Support\ImageUploadHints;
use App\Support\ImageUploadPresets;
use App\Support\Pricing;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Product')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('General')
                            ->schema([
                                Select::make('category_id')
                                    ->relationship('category', 'name')
                                    ->required()
                                    ->searchable(),
                                Select::make('fabric_id')
                                    ->relationship('fabricType', 'name')
                                    ->searchable()
                                    ->nullable(),
                                TextInput::make('name')
                                    ->label('Name (EN)')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
                                TextInput::make('name_bn')->label('Name (BN)')->helperText('Optional Bangla'),
                                TextInput::make('slug')->required()->unique(ignoreRecord: true),
                                TextInput::make('sku')->label('SKU')->required()->unique(ignoreRecord: true),
                                TextInput::make('fabric')->label('Fabric label')->helperText('Display string if no fabric taxonomy selected'),
                                TextInput::make('subtitle')->label('Subtitle (EN)'),
                                TextInput::make('subtitle_bn')->label('Subtitle (BN)'),
                                Select::make('status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'upcoming' => 'Upcoming',
                                        'published' => 'Published',
                                        'archived' => 'Archived',
                                    ])
                                    ->required()
                                    ->default('published')
                                    ->live(),
                                DateTimePicker::make('published_at'),
                                DateTimePicker::make('expected_at')
                                    ->label('Expected / launch date')
                                    ->helperText('Shown on the storefront Coming soon page.')
                                    ->visible(fn (callable $get): bool => $get('status') === 'upcoming'),
                                Toggle::make('is_featured'),
                                Toggle::make('is_bestseller'),
                                Toggle::make('is_new'),
                                Select::make('tags')
                                    ->relationship('tags', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload(),
                            ])->columns(2),

                        Tab::make('Media')
                            ->schema([
                                ImageUploadPresets::productPortrait(
                                    FileUpload::make('cover_image')
                                        ->label('Cover photo')
                                        ->directory('products/covers'),
                                    ImageUploadHints::productCover(),
                                ),
                                ImageUploadPresets::productPortrait(
                                    FileUpload::make('primary_image')
                                        ->label('Primary / fallback image')
                                        ->directory('products')
                                        ->required(fn (string $operation) => $operation === 'create'),
                                    ImageUploadHints::productPrimary(),
                                ),
                                TextInput::make('primary_image_alt')
                                    ->label('Cover / primary alt text')
                                    ->required(fn (string $operation) => $operation === 'create')
                                    ->helperText('Required for accessibility / SEO'),
                                ImageUploadPresets::productPortrait(
                                    FileUpload::make('hover_image')
                                        ->directory('products'),
                                    ImageUploadHints::productHover(),
                                ),
                                ImageUploadPresets::productPortrait(
                                    FileUpload::make('gallery')
                                        ->multiple()
                                        ->directory('products')
                                        ->reorderable(),
                                    ImageUploadHints::productGallery(),
                                ),
                                TextInput::make('video_url')->url()->columnSpanFull(),
                            ])->columns(2),

                        Tab::make('Catalog PDF')
                            ->schema([
                                Section::make('Page images')
                                    ->description('Optional lookbook pages. Shown as a tidy grid here; on the storefront they scroll like a catalog.')
                                    ->schema([
                                        ImageUploadPresets::catalogPage(
                                            FileUpload::make('catalog_images')
                                                ->hiddenLabel()
                                                ->multiple()
                                                ->reorderable()
                                                ->directory('products/catalog-pages')
                                                ->columnSpanFull(),
                                        ),
                                    ]),
                                Section::make('PDF file')
                                    ->description('Upload a finished catalog PDF. Prefer under ~15 MB for fast page-by-page preview (max 300 MB).')
                                    ->schema([
                                        FileUpload::make('catalog_pdf')
                                            ->hiddenLabel()
                                            ->acceptedFileTypes(['application/pdf'])
                                            ->directory('catalogs')
                                            ->maxSize(307200)
                                            ->panelLayout('compact')
                                            ->columnSpanFull(),
                                        Toggle::make('show_catalog_pdf_preview')
                                            ->label('Show catalog scroll from PDF on the product page')
                                            ->default(true)
                                            ->helperText('Each PDF page stacks below the image gallery — same scroll feel as images, loaded as you scroll.'),
                                    ]),
                                Section::make('Auto-build options')
                                    ->description('Only needed if you want the system to generate a PDF from images on save.')
                                    ->collapsed()
                                    ->schema([
                                        Toggle::make('rebuild_catalog_from_images')
                                            ->label('Rebuild PDF from page images on save')
                                            ->default(false)
                                            ->dehydrated(false)
                                            ->helperText('When on, saving regenerates catalog PDF from the page images above (overwrites the PDF file).'),
                                        Toggle::make('build_catalog_from_cover')
                                            ->label('If no page images, build PDF from cover photo')
                                            ->default(false)
                                            ->dehydrated(false),
                                    ]),
                            ]),

                        Tab::make('Pricing')
                            ->schema([
                                TextInput::make('cost_bdt')
                                    ->label('Cost price')
                                    ->numeric()
                                    ->prefix('BDT')
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $get, callable $set): void {
                                        $selling = Pricing::sellingFromCost($state, $get('profit_margin_percent'));
                                        if ($selling !== null) {
                                            $set('price_bdt', $selling);
                                        }
                                    })
                                    ->helperText('Main costing. Selling price updates from profit margin.'),
                                TextInput::make('profit_margin_percent')
                                    ->label('Profit margin')
                                    ->numeric()
                                    ->suffix('%')
                                    ->minValue(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $get, callable $set): void {
                                        $selling = Pricing::sellingFromCost($get('cost_bdt'), $state);
                                        if ($selling !== null) {
                                            $set('price_bdt', $selling);
                                        }
                                    })
                                    ->helperText('Example: cost 100 + 5% → selling 105.'),
                                TextInput::make('price_bdt')
                                    ->label('Selling price')
                                    ->numeric()
                                    ->required()
                                    ->prefix('BDT')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, callable $get, callable $set): void {
                                        $margin = Pricing::marginFromCost($get('cost_bdt'), $state);
                                        if ($margin !== null) {
                                            $set('profit_margin_percent', $margin);
                                        }
                                    })
                                    ->helperText('Storefront price. Editing this recalculates margin from cost.'),
                                TextInput::make('compare_at_bdt')->numeric()->prefix('BDT'),
                                TextInput::make('stitched_price_bdt')
                                    ->numeric()
                                    ->prefix('BDT')
                                    ->helperText('Price when customer chooses Custom Stitched. Falls back to base price if empty.'),
                            ])->columns(3),

                        Tab::make('Sizes & Stock')
                            ->schema([
                                Select::make('size_chart_id')
                                    ->relationship('sizeChart', 'name')
                                    ->searchable(),
                                Select::make('enabled_sizes')
                                    ->multiple()
                                    ->options([
                                        'XS' => 'XS', 'S' => 'S', 'M' => 'M', 'L' => 'L', 'XL' => 'XL', 'XXL' => 'XXL',
                                    ]),
                                Toggle::make('track_inventory')->default(true)->live(),
                                TextInput::make('stock_qty')
                                    ->label(fn (string $operation): string => $operation === 'create' ? 'Opening stock' : 'Stock on hand')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->required()
                                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                                    ->helperText(fn (string $operation): string => $operation === 'create'
                                        ? 'Recorded as an "Opening stock" movement.'
                                        : 'Change stock with Stock in, Adjust or Stock count so every change is logged.'),
                                TextInput::make('low_stock_threshold')->numeric()->default(5),
                                Toggle::make('in_stock')
                                    ->default(true)
                                    ->visible(fn (callable $get): bool => ! $get('track_inventory'))
                                    ->helperText('Only for untracked products. Tracked products are in stock when quantity is above zero.'),
                            ])->columns(2),

                        Tab::make('Stitching')
                            ->schema([
                                Toggle::make('is_unstitched_available')
                                    ->default(true)
                                    ->helperText('Off = listing/PDP only offer Custom Stitched (size required).'),
                                Toggle::make('is_stitched_available')
                                    ->default(false)
                                    ->helperText('On = PDP shows Unstitched / Custom Stitched toggle and size picker for stitched.'),
                            ])->columns(2),

                        Tab::make('Content')
                            ->schema([
                                Textarea::make('description')->label('Description (EN)')->rows(4)->columnSpanFull(),
                                Textarea::make('description_bn')->label('Description (BN)')->rows(4)->columnSpanFull(),
                                Textarea::make('care')->label('Care (EN)')->rows(3)->columnSpanFull(),
                                Textarea::make('care_bn')->label('Care (BN)')->rows(3)->columnSpanFull(),
                                Textarea::make('measurements')->label('Measurements (EN)')->rows(3)->columnSpanFull(),
                                Textarea::make('measurements_bn')->label('Measurements (BN)')->rows(3)->columnSpanFull(),
                                Select::make('relatedProducts')
                                    ->relationship('relatedProducts', 'name')
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('SEO')
                            ->schema([
                                TextInput::make('meta_title')->label('Meta title (EN)'),
                                TextInput::make('meta_title_bn')->label('Meta title (BN)'),
                                Textarea::make('meta_description')->label('Meta description (EN)')->rows(3),
                                Textarea::make('meta_description_bn')->label('Meta description (BN)')->rows(3),
                                TextInput::make('primary_image_alt')->label('Image alt (EN)'),
                                TextInput::make('primary_image_alt_bn')->label('Image alt (BN)'),
                                ImageUploadPresets::openGraph(
                                    FileUpload::make('og_image')->directory('seo'),
                                ),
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
                                    ->helperText('Leave blank to use the locale-aware product URL.')
                                    ->columnSpanFull(),
                            ])->columns(2),
                    ]),
            ]);
    }
}
