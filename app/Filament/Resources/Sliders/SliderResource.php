<?php

namespace App\Filament\Resources\Sliders;

use App\Filament\Forms\ContentFields;
use App\Filament\Resources\Sliders\Pages\CreateSlider;
use App\Filament\Resources\Sliders\Pages\EditSlider;
use App\Filament\Resources\Sliders\Pages\ListSliders;
use App\Models\Slider;
use App\Support\Site\WpIds;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * The theme's "slider" posts: home page carousel and the lahore-sky-live construction carousel.
 * Each page shows its 10 newest published slides (publish date order), as the WordPress theme's WP_Query did.
 */
class SliderResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Slider::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public const PAGES = ['home' => 'Home page', 'construction' => 'Lahore Sky live (construction)'];

    public static function form(Schema $schema): Schema
    {
        $url = fn (string $name, string $label) => TextInput::make($name)->label($label)->maxLength(2000)
            ->rule('nullable')->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                if (filled($value) && ! preg_match('~^(https?://|/)~i', (string) $value)) {
                    $fail('Use a full address (https://â€¦) or a site path starting with /.');
                }
            });

        return $schema->columns(2)->components([
            Section::make()->columnSpanFull()->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(500)->helperText('For the list only; not shown on the site.'),
                Select::make('page_key')->label('Page')->options(self::PAGES)->required()->selectablePlaceholder(false)->default('home'),
                Select::make('status')->options(['publish' => 'Published', 'draft' => 'Draft'])
                    ->default('publish')->required()->selectablePlaceholder(false),
                ContentFields::publishedAt()->helperText('Newest first; each page shows its 10 newest published slides.'),
            ]),
            Section::make('Desktop')->schema([
                ContentFields::mediaPicker('image_media_id')->required(),
                $url('link', 'Link (optional)')
                    ->helperText('Saved, but the theme does not print it: desktop slides are not clickable on live either.'),
            ]),
            Section::make('Mobile')->schema([
                ContentFields::mediaPicker('image_mobile_media_id')->label('Image')
                    ->helperText('Empty: no mobile slide is shown.'),
                $url('link_mobile', 'Link (optional)'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('image')->label('')->state(fn (Slider $r): ?string => $r->image?->url())->height(40),
                TextColumn::make('title')->searchable(),
                TextColumn::make('page_key')->label('Page')->formatStateUsing(fn (string $state): string => self::PAGES[$state] ?? $state),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'publish' ? 'Published' : ucfirst($state))
                    ->color(fn (string $state): string => $state === 'publish' ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('Date')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('page_key')->label('Page')->options(self::PAGES),
                SelectFilter::make('status')->options(['publish' => 'Published', 'draft' => 'Draft']),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSliders::route('/'),
            'create' => CreateSlider::route('/create'),
            'edit' => EditSlider::route('/{record}/edit'),
        ];
    }

    /** Links are stored as '' when empty (WordPress meta); a new slide gets a WordPress ID. */
    public static function prepare(array $data, ?Slider $record): array
    {
        foreach (['link', 'link_mobile'] as $f) {
            $data[$f] = trim((string) ($data[$f] ?? ''));
        }
        $data['published_at'] = filled($data['published_at'] ?? null) ? $data['published_at'] : ($record?->published_at ?? now());
        if ($record === null) {
            $data['wp_id'] = WpIds::nextPostId();
        }

        return $data;
    }
}
