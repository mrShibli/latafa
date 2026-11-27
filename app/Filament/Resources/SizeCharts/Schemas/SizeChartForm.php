<?php

namespace App\Filament\Resources\SizeCharts\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SizeChartForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('unit')->required()->default('inch'),
            Toggle::make('is_active')->default(true),
            Repeater::make('rows')
                ->schema([
                    TextInput::make('size')->required(),
                    TextInput::make('chest')->numeric(),
                    TextInput::make('waist')->numeric(),
                    TextInput::make('hip')->numeric(),
                    TextInput::make('kameez')->numeric()->label('Kameez length'),
                    TextInput::make('sleeve')->numeric(),
                    TextInput::make('trouser')->numeric()->label('Trouser length'),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->defaultItems(0),
        ]);
    }
}
