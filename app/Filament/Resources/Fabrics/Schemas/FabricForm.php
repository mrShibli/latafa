<?php

namespace App\Filament\Resources\Fabrics\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class FabricForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
