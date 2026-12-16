<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Filament\Forms\ContentFields;
use App\Models\Post;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PostForm
{
    public static function configure(Schema $schema): Schema
    {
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
                        ContentFields::slug(Post::class, true),
                    ]),
                    Section::make('Content')->schema([ContentFields::blocks()]),
                    Section::make('Excerpt')->collapsed()->schema([
                        Textarea::make('excerpt')->hiddenLabel()->rows(3)
                            ->helperText('Optional. Empty: the start of the content is used, as WordPress does.'),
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
                    Section::make('Categories and tags')->schema([
                        Select::make('categories')->relationship('categories', 'name')
                            ->multiple()->preload()->searchable(),
                        Select::make('tags')->relationship('tags', 'name')
                            ->multiple()->searchable()
                            ->helperText('Tag archive pages return 410 (removed); tags are kept as post classes only.'),
                    ]),
                ])->columnSpan(1),
            ]);
    }
}
