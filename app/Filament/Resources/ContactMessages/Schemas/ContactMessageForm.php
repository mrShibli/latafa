<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->disabled(),
            TextInput::make('contact')->disabled(),
            TextInput::make('order_id')->disabled(),
            Textarea::make('message')->rows(6)->disabled()->columnSpanFull(),
            Select::make('status')->options([
                'new' => 'New',
                'open' => 'Open',
                'closed' => 'Closed',
            ])->required(),
        ]);
    }
}
