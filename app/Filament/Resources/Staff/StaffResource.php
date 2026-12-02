<?php

namespace App\Filament\Resources\Staff;

use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Filament\Resources\Staff\RelationManagers\ActivityLogsRelationManager;
use App\Models\StaffRole;
use App\Models\User;
use App\Support\StaffAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema as SchemaFacade;
use Illuminate\Validation\Rules\Password;

class StaffResource extends Resource
{
    public static function canAccess(): bool
    {
        return StaffAccess::canManageSystem();
    }

    protected static ?string $model = User::class;

    protected static ?string $modelLabel = 'Staff';

    protected static ?string $pluralModelLabel = 'Staff';

    protected static ?string $slug = 'staff';

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('role', self::roleSlugs());
    }

    /**
     * @return list<string>
     */
    public static function roleSlugs(): array
    {
        return SchemaFacade::hasTable('staff_roles')
            ? StaffRole::staffSlugs()
            : ['super_admin', 'order_manager', 'content_editor'];
    }

    public static function isSelf(?User $record): bool
    {
        return $record !== null && $record->getKey() === Auth::id();
    }

    /**
     * Blocks the edits that would leave the shop without anyone able to manage it.
     */
    public static function protectionMessage(?User $record, ?string $newRole, bool $newActive): ?string
    {
        if ($record === null) {
            return null;
        }

        $losesSuperAdmin = $record->role === 'super_admin' && ($newRole !== 'super_admin' || ! $newActive);

        return match (true) {
            self::isSelf($record) && $newRole !== $record->role => 'You cannot change your own role.',
            self::isSelf($record) && ! $newActive => 'You cannot deactivate yourself.',
            $losesSuperAdmin && $record->isLastSuperAdmin() => 'This is the last active super admin. Make someone else super admin first.',
            default => null,
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profile')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                    TextInput::make('phone')->tel()->helperText('Staff contact number (optional).'),
                ])
                ->columns(3),
            Section::make('Access')
                ->schema([
                    Select::make('role')
                        ->options(fn (): array => SchemaFacade::hasTable('staff_roles')
                            ? StaffRole::options()
                            : [
                                'super_admin' => 'Super admin',
                                'order_manager' => 'Order manager',
                                'content_editor' => 'Content editor',
                            ])
                        ->required()
                        ->live()
                        ->disabled(fn (?User $record): bool => self::isSelf($record))
                        ->dehydrated()
                        ->helperText(fn (Get $get): string => StaffAccess::describeRole((string) $get('role'))),
                    Toggle::make('is_active')
                        ->label('Can sign in')
                        ->default(true)
                        ->disabled(fn (?User $record): bool => self::isSelf($record))
                        ->dehydrated()
                        ->helperText('Inactive staff cannot sign in. Their history stays.'),
                    Toggle::make('activity_log_enabled')
                        ->label('Record this person\'s activity')
                        ->default(true)
                        ->helperText('Only a super admin can change this. The change itself is always recorded.')
                        ->visible(fn (): bool => (bool) Auth::user()?->isSuperAdmin()),
                ])
                ->columns(3),
            Section::make('Password')
                ->description(fn (string $operation): string => $operation === 'edit' ? 'Leave blank to keep the current password.' : 'At least 10 characters with letters and numbers.')
                ->schema([
                    TextInput::make('password')
                        ->password()
                        ->revealable()
                        ->rule(Password::min(10)->letters()->numbers())
                        ->confirmed()
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->required(fn (string $operation): bool => $operation === 'create'),
                    TextInput::make('password_confirmation')
                        ->label('Repeat password')
                        ->password()
                        ->revealable()
                        ->dehydrated(false)
                        ->required(fn (Get $get): bool => filled($get('password'))),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (User $record): string => $record->email),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => StaffRole::options()[$state] ?? (string) $state),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('has_email_authentication')->label('2-step')->boolean()->toggleable(),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->dateTimeTooltip()->placeholder('Never')->sortable(),
                TextColumn::make('login_count')->label('Sign-ins')->numeric()->alignEnd()->sortable()->toggleable(),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->options(fn (): array => StaffRole::options()),
                TernaryFilter::make('is_active')->label('Status')->trueLabel('Active')->falseLabel('Inactive'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggleActive')
                    ->label(fn (User $record): string => $record->is_active ? 'Deactivate' : 'Activate')
                    ->icon(fn (User $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->hidden(fn (User $record): bool => self::isSelf($record))
                    ->action(function (User $record): void {
                        $message = self::protectionMessage($record, $record->role, ! $record->is_active);
                        if ($message) {
                            Notification::make()->title('Not changed')->body($message)->danger()->send();

                            return;
                        }

                        $record->update(['is_active' => ! $record->is_active]);
                        Notification::make()->title($record->is_active ? 'Staff activated' : 'Staff deactivated')->success()->send();
                    }),
                DeleteAction::make()
                    ->hidden(fn (User $record): bool => self::isSelf($record) || $record->isLastSuperAdmin()),
            ]);
    }

    public static function getRelations(): array
    {
        return [ActivityLogsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
