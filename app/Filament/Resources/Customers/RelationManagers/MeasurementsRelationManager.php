<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MeasurementsRelationManager extends RelationManager
{
    protected static string $relationship = 'measurement';

    protected static ?string $title = 'Measurements';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('shoulder')->numeric(),
            TextInput::make('chest')->numeric(),
            TextInput::make('waist')->numeric(),
            TextInput::make('hip')->numeric(),
            TextInput::make('kameez_length')->numeric(),
            TextInput::make('sleeve')->numeric(),
            TextInput::make('armhole')->numeric(),
            TextInput::make('trouser_length')->numeric(),
            TextInput::make('unit')->default('inch'),
        ])->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('chest'),
                TextColumn::make('waist'),
                TextColumn::make('hip'),
                TextColumn::make('kameez_length'),
                TextColumn::make('unit'),
            ])
            ->headerActions([
                CreateAction::make()->visible(fn () => ! $this->getOwnerRecord()->measurement),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
