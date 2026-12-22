<?php

namespace App\Filament\Resources\Users;

use App\Filament\Concerns\RestrictedByRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;

/** Panel users and their roles. Admins only. Passwords follow the same rule as admin:create. */
class UserResource extends Resource
{
    use RestrictedByRole;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function allowedRoles(): array
    {
        return [User::ROLE_ADMIN];
    }

    /** An admin cannot delete their own account (no lock-out). */
    public static function canDelete(Model $record): bool
    {
        return $record->getKey() !== auth()->id();
    }

    public static function canDeleteAny(): bool
    {
        return false; // no bulk delete
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->helperText('Sign-in codes are emailed here, so it must be the person\'s own address.'),
                Select::make('role')->options(User::ROLES)->required()->selectablePlaceholder(false)
                    ->disabled(fn (?User $record) => $record?->getKey() === auth()->id())
                    ->dehydrated(fn (?User $record) => $record?->getKey() !== auth()->id())
                    ->helperText('You cannot change your own role.'),
                TextInput::make('password')->password()->revealable()
                    ->required(fn (?User $record) => $record === null)
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->rule(Password::min(12)->mixedCase()->numbers()->symbols())
                    ->helperText('Min. 12 characters, upper and lower case, a number and a symbol.'.' Leave empty to keep the current password.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->badge()
                    ->formatStateUsing(fn (?string $state) => ucfirst((string) $state))
                    ->color(fn (?string $state) => match ($state) { 'admin' => 'danger', 'editor' => 'info', 'sales' => 'success', default => 'gray' }),
                TextColumn::make('created_at')->label('Created')->dateTime('Y-m-d')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
