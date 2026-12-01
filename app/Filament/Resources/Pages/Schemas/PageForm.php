<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            TextInput::make('title')->label('Title (EN)')->required(),
            TextInput::make('title_bn')->label('Title (BN)')->helperText('Optional Bangla'),
            Toggle::make('is_published')->default(true),
            TextInput::make('meta_title')->label('Meta title (EN)'),
            TextInput::make('meta_title_bn')->label('Meta title (BN)'),
            Textarea::make('meta_description')->label('Meta description (EN)')->columnSpanFull(),
            Textarea::make('meta_description_bn')->label('Meta description (BN)')->columnSpanFull(),
            FileUpload::make('og_image')->image()->directory('seo'),
            Repeater::make('sections')
                ->relationship()
                ->schema([
                    TextInput::make('key')->required()->helperText('hero, lookbook, items, manifesto, body…'),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_visible')->default(true),
                    Textarea::make('content')
                        ->label('Section content (JSON)')
                        ->rows(8)
                        ->columnSpanFull()
                        ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : $state)
                        ->dehydrateStateUsing(function ($state) {
                            if (is_array($state)) {
                                return $state;
                            }
                            $decoded = json_decode((string) $state, true);

                            return is_array($decoded) ? $decoded : [];
                        })
                        ->helperText('JSON object. Home hero example: {"eyebrow":"…","title":"Latafa","subtitle":"…","cta_label":"Explore","cta_url":"/collections/festive-edit","image":"/images/lookbook/hero.webp"}'),
                ])
                ->columnSpanFull()
                ->collapsible()
                ->defaultItems(0),
        ]);
    }
}
