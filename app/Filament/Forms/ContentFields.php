<?php

namespace App\Filament\Forms;

use App\Http\Controllers\PageController;
use App\Models\Media;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/** Form fields shared by the content resources (posts, properties, later pages). */
class ContentFields
{
    /** WordPress-style block content (see App\Support\Wp\BlockEditor): one builder item per block. */
    public static function blocks(string $name = 'blocks'): Builder
    {
        $inline = ['bold', 'italic', 'strike', 'link', 'undo', 'redo'];
        $label = fn (string $kind) => fn (?array $state): string => $state === null ? $kind
            : $kind.': '.str(self::plainText($state['text'] ?? $state['html'] ?? ''))->squish()->limit(70);

        return Builder::make($name)
            ->label('Content')
            ->blocks([
                Block::make('paragraph')->label($label('Paragraph'))->icon('heroicon-m-bars-3-bottom-left')
                    ->schema(Schema::make()->components([
                        RichEditor::make('text')->hiddenLabel()->toolbarButtons([$inline]),
                        Hidden::make('raw'),
                    ])->lazyLoaded()),
                Block::make('heading')->label($label('Heading'))->icon('heroicon-m-h1')
                    ->schema(Schema::make()->components([
                        Select::make('level')->options([1 => 'H1', 2 => 'H2', 3 => 'H3', 4 => 'H4', 5 => 'H5', 6 => 'H6'])
                            ->default(2)->required()->selectablePlaceholder(false),
                        RichEditor::make('text')->hiddenLabel()->toolbarButtons([$inline]),
                        Hidden::make('raw'),
                    ])->lazyLoaded()),
                Block::make('list')->label($label('List'))->icon('heroicon-m-list-bullet')
                    ->schema(Schema::make()->components([
                        RichEditor::make('text')->hiddenLabel()->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                        Hidden::make('raw'),
                    ])->lazyLoaded()),
                Block::make('image')->label(fn (?array $state): string => $state === null ? 'Image'
                    : 'Image: '.(Media::where('wp_id', (int) ($state['media'] ?? 0))->value('title') ?? '—'))->icon('heroicon-m-photo')
                    ->schema(Schema::make()->components([
                        self::mediaPicker('media', 'wp_id')->required(),
                        Select::make('size')->options(['thumbnail' => 'Thumbnail', 'medium' => 'Medium', 'medium_large' => 'Medium large',
                            'large' => 'Large', 'full' => 'Full size'])->default('large')->required()->selectablePlaceholder(false),
                        TextInput::make('alt')->label('Alternative text')->maxLength(500),
                        Hidden::make('raw'),
                    ])->lazyLoaded()),
                Block::make('html')->label($label('Block HTML'))->icon('heroicon-m-code-bracket')
                    ->schema(Schema::make()->components([
                        Textarea::make('html')->hiddenLabel()->rows(8)
                            ->helperText('WordPress block markup (gallery, buttons, embeds, tables…), saved exactly as typed.'),
                        Hidden::make('raw'),
                    ])->lazyLoaded()),
            ])
            ->collapsed()
            ->blockNumbers(false)
            ->addActionLabel('Add block')
            ->columnSpanFull();
    }

    /** Text of an editor state: HTML, or the rich editor's document array (its "text" nodes). */
    private static function plainText(mixed $state): string
    {
        if (is_array($state)) {
            $text = '';
            array_walk_recursive($state, function ($value, $key) use (&$text) {
                if ($key === 'text' && is_string($value)) {
                    $text .= $value.' ';
                }
            });

            return $text;
        }

        return strip_tags(html_entity_decode((string) $state));
    }

    /** Pick an uploaded image; $key = 'id' (media.id, e.g. featured image) or 'wp_id' (block attributes). */
    public static function mediaPicker(string $name, string $key = 'id'): Select
    {
        $label = fn (Media $m): string => ($m->title !== '' ? $m->title : basename($m->file)).' ('.$m->file.')';

        return Select::make($name)
            ->label('Image')
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => Media::query()
                ->where('mime_type', 'like', 'image/%')
                ->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('file', 'like', "%{$search}%")
                    ->orWhere('alt', 'like', "%{$search}%"))
                ->orderByDesc('uploaded_at')->limit(50)->get()
                ->mapWithKeys(fn (Media $m) => [$m->{$key} => $label($m)])->all())
            ->getOptionLabelUsing(fn ($value): ?string => ($m = Media::where($key, $value)->first()) ? $label($m) : null);
    }

    /**
     * URL slug: lowercase words joined by "-", unique for the model, and not a path the site already uses.
     * Posts share the /{slug}/ space with pages, so page slugs are refused for posts.
     */
    public static function slug(string $modelClass, bool $sharesPageSpace): TextInput
    {
        return TextInput::make('slug')
            ->required()
            ->maxLength(190)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->validationMessages(['regex' => 'Use lowercase letters, digits and single hyphens.'])
            ->unique($modelClass, 'slug', ignoreRecord: true)
            ->rule(fn (?\Illuminate\Database\Eloquent\Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($sharesPageSpace, $record) {
                if ($record !== null && $value === $record->slug) {
                    return; // kept as imported from WordPress
                }
                $reserved = ['property', 'property-item', 'category', 'tag', 'blogs', 'feed', 'page', 'wp-admin', 'wp-content',
                    'wp-includes', 'leads', 'sitemap', 'robots', 'home-page', admin_path()];
                if ($sharesPageSpace) {
                    $reserved = array_merge($reserved, PageController::SLUGS, \App\Models\Page::pluck('slug')->all());
                }
                if (in_array($value, $reserved, true)) {
                    $fail('This address is already used by the site.');
                }
            })
            ->helperText('The address: /'.($sharesPageSpace ? '' : 'property-item/').'{slug}/. When it changes, the old address redirects (301) to the new one.');
    }

    public static function status(): Select
    {
        return Select::make('status')->options(['publish' => 'Published', 'draft' => 'Draft'])
            ->default('draft')->required()->selectablePlaceholder(false);
    }

    public static function publishedAt(): DateTimePicker
    {
        return DateTimePicker::make('published_at')->label('Publish date')
            ->helperText('Site time. Sets the order of lists (newest first). Empty: now, when published.');
    }
}
