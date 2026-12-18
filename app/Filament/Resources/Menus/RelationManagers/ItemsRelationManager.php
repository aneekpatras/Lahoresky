<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Models\MenuItem;
use App\Support\Site\MenuItems;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The items of one menu, in menu order. Drag to reorder (one menu-wide order, like WordPress); nest an item by
 * choosing its parent. The rendered markup (ids, classes, nesting) is produced by App\Support\Wp\MenuRenderer.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Menu items';

    public function form(Schema $schema): Schema
    {
        $menu = $this->getOwnerRecord();

        return $schema->columns(2)->components([
            Select::make('kind')->label('Link to')->options(MenuItems::KIND_LABELS)->required()
                ->default('page')->selectablePlaceholder(false)->live()
                ->afterStateUpdated(fn (callable $set) => $set('object_wp_id', null)),
            Select::make('object_wp_id')->label('Item')
                ->options(fn (Get $get): array => MenuItems::objects($get('kind')))
                ->searchable()->required(fn (Get $get): bool => $get('kind') !== 'custom')
                ->visible(fn (Get $get): bool => $get('kind') !== 'custom'),
            TextInput::make('url')->label('URL')->maxLength(2000)
                ->required(fn (Get $get): bool => $get('kind') === 'custom')
                ->visible(fn (Get $get): bool => $get('kind') === 'custom')
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (filled($value) && ! preg_match('~^(#|/|https?://|tel:|mailto:)~i', (string) $value)) {
                        $fail('Use "#", a site path starting with /, https://…, tel: or mailto:.');
                    }
                })
                ->helperText('"#" makes a heading that only opens its sub-items.'),
            TextInput::make('title')->label('Navigation label')->maxLength(500)
                ->required(fn (Get $get): bool => $get('kind') === 'custom')
                ->helperText('Empty: the page, post or category title.'),
            Select::make('parent_wp_id')->label('Parent item')
                ->options(fn (?MenuItem $record): array => MenuItems::parentOptions($menu, $record))
                ->default(0)->selectablePlaceholder(false),
            Checkbox::make('new_tab')->label('Open in a new tab'),
            Section::make('Advanced')->collapsed()->columnSpanFull()->columns(3)->schema([
                TextInput::make('attr_title')->label('Title attribute')->maxLength(500),
                TextInput::make('css_classes')->label('CSS classes')->maxLength(500),
                TextInput::make('xfn')->label('Link relationship (XFN)')->maxLength(200),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        $menu = $this->getOwnerRecord();
        $depths = null;
        $depth = function (MenuItem $record) use ($menu, &$depths): int {
            $depths ??= collect(MenuItems::tree($menu))->mapWithKeys(fn ($r) => [$r['item']->id => $r['depth']])->all();

            return $depths[$record->id] ?? 0;
        };

        return $table
            ->recordTitle(fn (MenuItem $record): string => MenuItems::label($record))
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')->label('Label')
                    ->state(fn (MenuItem $record): string => str_repeat('— ', $depth($record)).MenuItems::label($record)),
                TextColumn::make('link')->label('Links to')
                    ->state(fn (MenuItem $record): string => MenuItems::kindOf($record) === 'custom'
                        ? 'Custom: '.$record->url
                        : MenuItems::KIND_LABELS[MenuItems::kindOf($record)].': '.(MenuItems::objects(MenuItems::kindOf($record))[$record->object_wp_id] ?? '(not published)')),
                IconColumn::make('target')->label('New tab')->state(fn (MenuItem $record): bool => $record->target === '_blank')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Add item')
                    ->mutateDataUsing(fn (array $data): array => MenuItems::prepare($data, $menu, null))
                    ->using(fn (array $data): MenuItem => MenuItem::create($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, MenuItem $record): array => MenuItems::fill($record, $data))
                    ->mutateDataUsing(fn (array $data, MenuItem $record): array => MenuItems::prepare($data, $menu, $record)),
                DeleteAction::make()->using(function (MenuItem $record): bool {
                    MenuItems::delete($record);

                    return true;
                }),
            ]);
    }
}
