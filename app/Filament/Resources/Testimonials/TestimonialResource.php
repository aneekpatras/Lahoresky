<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Resources\Testimonials\Pages\EditTestimonial;
use App\Filament\Resources\Testimonials\Pages\ListTestimonials;
use App\Models\Testimonial;
use App\Support\Site\WpIds;
use BackedEnum;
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
use App\Filament\Forms\ContentFields;

/**
 * Testimonials on the home and about-us pages (10 newest published). The text is printed as stored
 * (WordPress get_the_content(), no paragraphs added), so it is edited as plain text.
 */
class TestimonialResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'client_name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                Textarea::make('content')->label('Testimonial')->required()->rows(6)->columnSpanFull()
                    ->helperText('Shown exactly as typed (line breaks are not converted).'),
                TextInput::make('client_name')->label('Client name')->required()->maxLength(200),
                TextInput::make('designation')->maxLength(200)->helperText('Shown as " - Designation". Optional.'),
                Select::make('status')->options(['publish' => 'Published', 'draft' => 'Draft'])
                    ->default('publish')->required()->selectablePlaceholder(false),
                ContentFields::publishedAt()->helperText('Newest first; the 10 newest published are shown.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('client_name')->label('Client')->searchable(),
                TextColumn::make('designation'),
                TextColumn::make('content')->label('Testimonial')->limit(80)->searchable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'publish' ? 'Published' : ucfirst($state))
                    ->color(fn (string $state): string => $state === 'publish' ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('Date')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTestimonials::route('/'),
            'create' => CreateTestimonial::route('/create'),
            'edit' => EditTestimonial::route('/{record}/edit'),
        ];
    }

    public static function prepare(array $data, ?Testimonial $record): array
    {
        $data['designation'] = (string) ($data['designation'] ?? '');
        $data['published_at'] = filled($data['published_at'] ?? null) ? $data['published_at'] : ($record?->published_at ?? now());
        if ($record === null) {
            $data['wp_id'] = WpIds::nextPostId();
            $data['title'] = 'Testimonial - '.$data['wp_id']; // the title WordPress gave the imported ones
        }

        return $data;
    }
}
