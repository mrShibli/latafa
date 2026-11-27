<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Support\BangladeshDistricts;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public function form(Schema $schema): Schema
    {
        $districts = collect(BangladeshDistricts::all())->flatten()->mapWithKeys(fn ($d) => [$d => $d])->all();

        return $schema->components([
            TextInput::make('label')->default('Home'),
            TextInput::make('recipient_name')->required(),
            TextInput::make('phone')->required(),
            Select::make('district')->options($districts)->searchable()->required(),
            TextInput::make('address')->required()->columnSpanFull(),
            Toggle::make('is_default'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label'),
                TextColumn::make('recipient_name'),
                TextColumn::make('district'),
                TextColumn::make('phone'),
                IconColumn::make('is_default')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
