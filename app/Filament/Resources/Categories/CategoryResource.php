<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\MenuItem;
use App\Support\Site\ContentSaver;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Categories (WordPress "category" taxonomy, shared by posts and properties). Archive URL: /category/{parent}/{slug}/.
 * The count is not edited: it is recomputed (TermCounts) like WordPress after every content save.
 */
class CategoryResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    /** WordPress's default category (term 1): it can't be deleted; posts left without a category get it. */
    public const DEFAULT_WP_ID = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->schema([
                TextInput::make('name')->required()->maxLength(200)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, callable $set, callable $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->required()->maxLength(190)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->validationMessages(['regex' => 'Use lowercase letters, digits and single hyphens.'])
                    ->unique(Category::class, 'slug', ignoreRecord: true)
                    ->helperText('The archive address: /category/{slug}/ (child categories: /category/{parent}/{slug}/). WordPress did not redirect a changed category address, and neither does this site.'),
                Select::make('parent_id')->label('Parent category')
                    ->options(fn (?Category $record): array => Category::query()
                        ->when($record, fn ($q) => $q->whereNotIn('id', self::descendantIds($record)))
                        ->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()->placeholder('None'),
                Textarea::make('description')->rows(3),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('slug')->searchable(),
                TextColumn::make('parent.name')->label('Parent'),
                TextColumn::make('count')->label('Published items')->numeric()->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(DeleteAction::make()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    /** The category itself and every category below it (a parent may not be one of them). */
    public static function descendantIds(Category $category): array
    {
        $ids = [$category->id];
        for ($level = [$category->id]; $level; ) {
            $level = Category::whereIn('parent_id', $level)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }

    /** Delete like wp_delete_term(): children move up to the parent; items left without a category get the default one. */
    public static function deleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->hidden(fn (Model $record): bool => (int) $record->wp_id === self::DEFAULT_WP_ID)
            ->before(function (DeleteAction $action, Category $record) {
                if (MenuItem::where('object', 'category')->where('object_wp_id', $record->wp_id)->exists()) {
                    \Filament\Notifications\Notification::make()->danger()
                        ->title('This category is linked in a menu. Remove the menu item first.')->send();
                    $action->cancel();
                }
            })
            ->using(function (Category $record): bool {
                return DB::transaction(function () use ($record) {
                    $default = Category::where('wp_id', self::DEFAULT_WP_ID)->first();
                    $members = DB::table('categorizables')->where('category_id', $record->id)
                        ->get(['categorizable_type', 'categorizable_id']);
                    Category::where('parent_id', $record->id)->update(['parent_id' => $record->parent_id]);
                    $record->delete(); // pivot rows go with it (foreign key cascade)
                    foreach ($members as $m) {
                        $left = DB::table('categorizables')->where('categorizable_type', $m->categorizable_type)
                            ->where('categorizable_id', $m->categorizable_id)->exists();
                        if (! $left && $default) {
                            DB::table('categorizables')->insert(['category_id' => $default->id,
                                'categorizable_type' => $m->categorizable_type, 'categorizable_id' => $m->categorizable_id]);
                        }
                    }
                    ContentSaver::saved();

                    return true;
                });
            });
    }

    /** Form data to store: empty description is '' (WordPress), and a parent may not be the category or a descendant. */
    public static function prepare(array $data, ?Category $record): array
    {
        $data['description'] = (string) ($data['description'] ?? '');
        if ($record && in_array((int) ($data['parent_id'] ?? 0), self::descendantIds($record), true)) {
            $data['parent_id'] = $record->parent_id;
        }

        return $data;
    }
}
