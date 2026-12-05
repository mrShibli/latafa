<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_path')
                    ->label('From path')
                    ->required()
                    ->helperText('Example: /old-collection or /bn/old-page')
                    ->dehydrateStateUsing(fn (?string $state): string => Redirect::normalizePath((string) $state)),
                TextInput::make('to_path')
                    ->label('To path or URL')
                    ->required()
                    ->helperText('Relative path (/new-page) or absolute URL.')
                    ->rule(function ($get, $record) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($get, $record): void {
                            try {
                                Redirect::assertValidRule(
                                    (string) $get('from_path'),
                                    (string) $value,
                                    $record?->getKey()
                                );
                            } catch (\Illuminate\Validation\ValidationException $e) {
                                $fail(collect($e->errors())->flatten()->first() ?: 'Invalid redirect.');
                            }
                        };
                    }),
                Select::make('status_code')
                    ->label('Redirect type')
                    ->options([
                        301 => '301 Permanent',
                        302 => '302 Temporary',
                    ])
                    ->required()
                    ->default(301),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
