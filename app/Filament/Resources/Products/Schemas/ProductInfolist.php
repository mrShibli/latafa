<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('category.name')
                    ->label('Category'),
                TextEntry::make('name'),
                TextEntry::make('slug'),
                TextEntry::make('fabric'),
                TextEntry::make('subtitle')
                    ->placeholder('-'),
                TextEntry::make('price_bdt')
                    ->numeric(),
                TextEntry::make('stitched_price_bdt')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('sku')
                    ->label('SKU'),
                IconEntry::make('is_stitched_available')
                    ->boolean(),
                ImageEntry::make('primary_image'),
                ImageEntry::make('hover_image')
                    ->placeholder('-'),
                TextEntry::make('gallery')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('care')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('measurements')
                    ->placeholder('-')
                    ->columnSpanFull(),
                IconEntry::make('in_stock')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('fabric_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('sizeChart.name')
                    ->label('Size chart')
                    ->placeholder('-'),
                TextEntry::make('status'),
                IconEntry::make('is_featured')
                    ->boolean(),
                IconEntry::make('is_bestseller')
                    ->boolean(),
                IconEntry::make('is_new')
                    ->boolean(),
                TextEntry::make('cost_bdt')
                    ->label('Cost')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('profit_margin_percent')
                    ->label('Profit margin %')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('price_bdt')
                    ->label('Selling')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('compare_at_bdt')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('is_unstitched_available')
                    ->boolean(),
                TextEntry::make('stock_qty')
                    ->numeric(),
                TextEntry::make('low_stock_threshold')
                    ->numeric(),
                IconEntry::make('track_inventory')
                    ->boolean(),
                TextEntry::make('enabled_sizes')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('video_url')
                    ->placeholder('-'),
                TextEntry::make('meta_title')
                    ->placeholder('-'),
                TextEntry::make('meta_description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                ImageEntry::make('og_image')
                    ->placeholder('-'),
                TextEntry::make('published_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('expected_at')
                    ->label('Expected / launch date')
                    ->dateTime()
                    ->placeholder('-')
                    ->visible(fn (Product $record): bool => $record->isUpcoming() || $record->expected_at !== null),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (Product $record): bool => $record->trashed()),
            ]);
    }
}
