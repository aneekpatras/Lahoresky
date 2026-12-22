<?php

namespace App\Filament\Resources\Menus;

use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Menus\RelationManagers\ItemsRelationManager;
use App\Models\Menu;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The four theme menus (left-side, right-side, mobile-menu, quicklinks). They are bound to fixed places in the
 * layout by slug, so menus are not created or deleted here; their items are edited on the menu's page.
 */
class MenuResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Menu::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public const PLACES = [
        'left-side' => 'Header, left of the logo (desktop)',
        'right-side' => 'Header, right of the logo (desktop)',
        'mobile-menu' => 'Mobile menu',
        'quicklinks' => 'Footer "Quick links"',
    ];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(200)->helperText('For the admin only.'),
                TextInput::make('slug')->disabled()->dehydrated(false)
                    ->helperText(fn (?Menu $record): string => 'Shown in: '.(self::PLACES[$record?->slug] ?? 'â€”').'. Fixed: the layout finds the menu by this name.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('slug')->label('Place')->formatStateUsing(fn (string $state): string => self::PLACES[$state] ?? $state),
                TextColumn::make('items_count')->counts('items')->label('Items'),
            ])
            ->recordActions([EditAction::make()->label('Edit items')])
            ->paginated(false);
    }

    public static function getRelations(): array
    {
        return [ItemsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}
