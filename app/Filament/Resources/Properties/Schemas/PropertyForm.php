<?php

namespace App\Filament\Resources\Properties\Schemas;

use App\Filament\Forms\ContentFields;
use App\Models\Property;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/** The WordPress "Apartment Details" meta box (child theme inc/property.php), with the same options and values. */
class PropertyForm
{
    public const TYPES = ['Commercial' => 'Commercial', 'Residential' => 'Residential'];

    public const BEDROOMS = ['Studio' => 'Studio', '1 bed' => '1 bed', '2 bed' => '2 bed', '3 bed' => '3 bed', 'Penthouses' => 'Penthouses'];

    public const PROJECTS = ['lahoresky' => 'LahoreSky', 'bahriasky' => 'BahriaSky'];

    /** Meta fields saved as text, '' when empty (WordPress sanitize_text_field). */
    public const META = ['type', 'bedrooms', 'floors', 'price', 'unit_size', 'address', 'logo_image_url', 'ads_image_url', 'project'];

    public static function floors(): array
    {
        return ['0' => 'Any'] + array_combine(array_map('strval', range(1, 15)), array_map('strval', range(1, 15)));
    }

    public static function configure(Schema $schema): Schema
    {
        $text = fn (string $name, string $label) => TextInput::make($name)->label($label)->maxLength(1000);

        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make()->schema([
                        TextInput::make('title')->required()->maxLength(500)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set, callable $get, string $operation) {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        ContentFields::slug(Property::class, false),
                    ]),
                    Section::make('Apartment details')->columns(2)->schema([
                        Select::make('type')->options(self::TYPES)->placeholder('Any'),
                        Select::make('bedrooms')->label('Bedroom')->options(self::BEDROOMS)->placeholder('Any'),
                        Select::make('floors')->options(self::floors())->default('0')->selectablePlaceholder(false),
                        Select::make('project')->options(self::PROJECTS)->placeholder('Select project'),
                        $text('price', 'Price'),
                        $text('unit_size', 'Unit size'),
                        $text('address', 'Address')->columnSpanFull(),
                        $text('logo_image_url', 'Logo image URL')->columnSpanFull(),
                        $text('ads_image_url', 'Ads image URL')->columnSpanFull(),
                    ]),
                    Section::make('Content')->collapsed()->schema([ContentFields::blocks()]),
                    Section::make('Excerpt')->collapsed()->schema([
                        Textarea::make('excerpt')->hiddenLabel()->rows(3),
                    ]),
                ])->columnSpan(2),
                Group::make([
                    Section::make('Publish')->schema([
                        ContentFields::status(),
                        ContentFields::publishedAt(),
                        Select::make('comment_status')->label('Comments')
                            ->options(['open' => 'Allowed', 'closed' => 'Closed'])
                            ->default('open')->required()->selectablePlaceholder(false),
                    ]),
                    Section::make('Featured image')->schema([
                        ContentFields::mediaPicker('featured_media_id')->hiddenLabel(),
                    ]),
                    Section::make('Categories')->schema([
                        Select::make('categories')->hiddenLabel()->relationship('categories', 'name')
                            ->multiple()->preload()->searchable(),
                    ]),
                ])->columnSpan(1),
            ]);
    }

    /** WordPress stores every meta field as a string: an empty field is '' (not null). */
    public static function metaToStrings(array $data, array $original = []): array
    {
        foreach (self::META as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field] === null ? '' : trim((string) $data[$field]);
            // a field WordPress never saved (null in the import) stays null when it is still empty
            $data[$field] = ($value === '' && array_key_exists($field, $original) && $original[$field] === null) ? null : $value;
        }

        return $data;
    }
}
