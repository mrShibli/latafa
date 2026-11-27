<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            TextInput::make('phone'),
            Toggle::make('cod_blocked')->label('Block COD'),
            Textarea::make('admin_notes')->rows(4)->columnSpanFull(),
            Section::make('Saved measurements')->relationship('measurement')->schema([
                TextInput::make('shoulder')->numeric(),
                TextInput::make('chest')->numeric(),
                TextInput::make('waist')->numeric(),
                TextInput::make('hip')->numeric(),
                TextInput::make('kameez_length')->numeric(),
                TextInput::make('sleeve_length')->numeric(),
                TextInput::make('armhole')->numeric(),
                TextInput::make('trouser_length')->numeric(),
                TextInput::make('unit')->default('inch'),
            ])->columns(3)->columnSpanFull(),
        ]);
    }
}
