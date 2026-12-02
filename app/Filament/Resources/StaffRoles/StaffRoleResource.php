<?php

namespace App\Filament\Resources\StaffRoles;

use App\Filament\Resources\StaffRoles\Pages\CreateStaffRole;
use App\Filament\Resources\StaffRoles\Pages\EditStaffRole;
use App\Filament\Resources\StaffRoles\Pages\ListStaffRoles;
use App\Models\StaffRole;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class StaffRoleResource extends Resource
{
    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    protected static ?string $model = StaffRole::class;

    protected static ?string $modelLabel = 'Staff role';

    protected static ?string $pluralModelLabel = 'Staff roles';

    protected static ?string $slug = 'staff-roles';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, callable $set, ?StaffRole $record): void {
                    if ($record?->is_system) {
                        return;
                    }
                    $set('slug', Str::slug((string) $state, '_'));
                }),
            TextInput::make('slug')
                ->required()
                ->unique(ignoreRecord: true)
                ->disabled(fn (?StaffRole $record): bool => (bool) $record?->is_system)
                ->dehydrated()
                ->helperText('Used on staff user records. System role slugs cannot change.'),
            CheckboxList::make('permissions')
                ->options(StaffRole::PERMISSIONS)
                ->columns(2)
                ->required(),
            Toggle::make('is_system')
                ->label('System role')
                ->disabled()
                ->dehydrated()
                ->helperText('System roles are seeded defaults and cannot be deleted.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->badge(),
                TextColumn::make('permissions')
                    ->formatStateUsing(fn ($state): string => is_array($state) ? implode(', ', $state) : (string) $state)
                    ->wrap(),
                IconColumn::make('is_system')->boolean()->label('System'),
                TextColumn::make('users_count')->counts('users')->label('Staff'),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffRoles::route('/'),
            'create' => CreateStaffRole::route('/create'),
            'edit' => EditStaffRole::route('/{record}/edit'),
        ];
    }
}
