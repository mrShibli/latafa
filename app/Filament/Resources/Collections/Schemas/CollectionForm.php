<?php

namespace App\Filament\Resources\Collections\Schemas;

use App\Support\ImageUploadHints;
use App\Support\ImageUploadPresets;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CollectionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Name (EN)')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state))),
            TextInput::make('name_bn')->label('Name (BN)')->helperText('Optional Bangla'),
            TextInput::make('slug')->required()->unique(ignoreRecord: true),
            Textarea::make('description')->label('Description (EN)')->columnSpanFull(),
            Textarea::make('description_bn')->label('Description (BN)')->columnSpanFull(),
            ImageUploadPresets::landscape(
                FileUpload::make('hero_image')->directory('collections'),
                ImageUploadHints::collectionHero(),
            ),
            Toggle::make('is_published')->default(true),
            DateTimePicker::make('starts_at'),
            DateTimePicker::make('ends_at'),
            Select::make('products')
                ->relationship('products', 'name')
                ->multiple()
                ->searchable()
                ->preload()
                ->columnSpanFull(),
            TextInput::make('meta_title')->label('Meta title (EN)'),
            TextInput::make('meta_title_bn')->label('Meta title (BN)'),
            Textarea::make('meta_description')->label('Meta description (EN)')->columnSpanFull(),
            Textarea::make('meta_description_bn')->label('Meta description (BN)')->columnSpanFull(),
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
                ->helperText('Leave blank to use the locale-aware edit URL.')
                ->columnSpanFull(),
        ]);
    }
}
