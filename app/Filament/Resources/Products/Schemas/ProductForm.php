<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Support\Pricing;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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
                                        'published' => 'Published',
                                        'archived' => 'Archived',
                                    ])
                                    ->required()
                                    ->default('published'),
                                DateTimePicker::make('published_at'),
                                Toggle::make('is_featured'),
                                Toggle::make('is_bestseller'),
                                Toggle::make('is_new'),
                                Select::make('tags')
                                    ->relationship('tags', 'name')
                                    ->multiple()
                                    ->preload(),
                            ])->columns(2),

                        Tab::make('Media')
                            ->schema([
                                FileUpload::make('cover_image')
                                    ->label('Cover photo')
                                    ->image()
                                    ->directory('products/covers')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->helperText('Shows in product list preview and cards. Always visible.'),
                                FileUpload::make('primary_image')
                                    ->label('Primary / fallback image')
                                    ->image()
                                    ->directory('products')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->required(fn (string $operation) => $operation === 'create'),
                                TextInput::make('primary_image_alt')
                                    ->label('Cover / primary alt text')
                                    ->required(fn (string $operation) => $operation === 'create')
                                    ->helperText('Required for accessibility / SEO'),
                                FileUpload::make('hover_image')
                                    ->image()
                                    ->directory('products')
                                    ->disk('public')
                                    ->visibility('public'),
                                FileUpload::make('gallery')
                                    ->image()
                                    ->multiple()
                                    ->directory('products')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->reorderable(),
                                TextInput::make('video_url')->url()->columnSpanFull(),
                            ])->columns(2),

                        Tab::make('Catalog PDF')
                            ->schema([
                                FileUpload::make('catalog_images')
                                    ->label('Catalog pages (images)')
                                    ->image()
                                    ->multiple()
                                    ->reorderable()
                                    ->directory('products/catalog-pages')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->helperText('Upload lookbook pages as images. On save they convert into one catalog PDF. Preview on PDP uses these pages (same scroll style).')
                                    ->columnSpanFull(),
                                FileUpload::make('catalog_pdf')
                                    ->label('Catalog PDF packet')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->directory('catalogs')
                                    ->disk('public')
                                    ->visibility('public')
                                    ->helperText('Upload a finished PDF, or leave empty and we build it from catalog images / cover.')
                                    ->columnSpanFull(),
                                Toggle::make('rebuild_catalog_from_images')
                                    ->label('Rebuild PDF from catalog images on save')
                                    ->default(true)
                                    ->dehydrated(false)
                                    ->helperText('When on, saving regenerates catalog PDF from the image pages above.'),
                                Toggle::make('build_catalog_from_cover')
                                    ->label('If no catalog images, build PDF from cover photo')
                                    ->default(false)
                                    ->dehydrated(false),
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
                                TextInput::make('stitched_price_bdt')->numeric()->prefix('BDT'),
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
                                Toggle::make('track_inventory')->default(true),
                                TextInput::make('stock_qty')->numeric()->default(0)->required(),
                                TextInput::make('low_stock_threshold')->numeric()->default(5),
                                Toggle::make('in_stock')->default(true),
                            ])->columns(2),

                        Tab::make('Stitching')
                            ->schema([
                                Toggle::make('is_unstitched_available')->default(true),
                                Toggle::make('is_stitched_available')->default(false),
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
                                FileUpload::make('og_image')->image()->directory('seo')->disk('public'),
                            ])->columns(2),
                    ]),
            ]);
    }
}
