<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Media;
use App\Support\Site\MediaUploader;
use App\Support\Site\MediaUsage;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/** The media library (WordPress attachments): list, search, upload, alt text and title, delete when unused. */
class MediaResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Media::class;

    protected static ?string $modelLabel = 'media file';

    protected static ?string $pluralModelLabel = 'media';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make()->columnSpan(2)->schema([
                TextInput::make('alt')->label('Alternative text')->maxLength(1000)
                    ->helperText('Describes the image for screen readers and search engines. Used where the site prints this image from the library (featured images, sliders); text already inside post content keeps its own alt.'),
                TextInput::make('title')->maxLength(500),
            ]),
            Section::make('File')->columnSpan(1)->schema([
                TextEntry::make('preview')->hiddenLabel()->state(fn (?Media $record) => $record && str_starts_with((string) $record->mime_type, 'image/')
                    ? new HtmlString('<img src="'.e(self::thumbUrl($record)).'" alt="" style="max-width:100%;height:auto">') : null),
                TextEntry::make('url')->label('Address')->state(fn (?Media $record) => $record?->url())->copyable(),
                TextEntry::make('info')->label('Type and size')->state(fn (?Media $record) => $record
                    ? $record->mime_type.($record->width ? " Â· {$record->width}Ã—{$record->height} px" : '') : null),
                TextEntry::make('usage')->label('Used in')->state(fn (?Media $record) => $record
                    ? (implode(', ', MediaUsage::of($record)) ?: 'Not used (can be deleted)') : null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('uploaded_at', 'desc')
            ->columns([
                ImageColumn::make('thumb')->label('')->state(fn (Media $record): ?string => str_starts_with((string) $record->mime_type, 'image/') ? self::thumbUrl($record) : null)
                    ->height(48),
                TextColumn::make('title')->searchable()->limit(50)->wrap(),
                TextColumn::make('file')->searchable()->limit(50)->toggleable(),
                TextColumn::make('alt')->label('Alt text')->searchable()->limit(40)->toggleable(),
                TextColumn::make('mime_type')->label('Type'),
                TextColumn::make('uploaded_at')->label('Uploaded')->dateTime('Y-m-d')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Type')->options(['image' => 'Images', 'other' => 'Other files'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'image' => $query->where('mime_type', 'like', 'image/%'),
                        'other' => $query->where('mime_type', 'not like', 'image/%'),
                        default => $query,
                    }),
            ])
            ->recordActions([EditAction::make(), self::deleteAction(DeleteAction::make())]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }

    public static function thumbUrl(Media $media): string
    {
        foreach ($media->sizes ?? [] as $s) {
            if ($s['name'] === 'thumbnail') {
                return url('/wp-content/uploads/'.dirname($media->file).'/'.$s['file']);
            }
        }

        return $media->url();
    }

    /** Deletes the record and its files, but only when nothing uses the file. */
    public static function deleteAction(DeleteAction $action): DeleteAction
    {
        return $action
            ->modalDescription('The file and all its sizes are removed from the server. This can\'t be undone.')
            ->before(function (DeleteAction $action, Media $record) {
                if ($uses = MediaUsage::of($record)) {
                    Notification::make()->danger()->title('This file is in use and was not deleted')
                        ->body('Used in: '.implode(', ', $uses).'.')->send();
                    $action->cancel();
                }
            })
            ->using(function (Media $record): bool {
                MediaUploader::deleteFiles($record);
                $record->delete();

                return true;
            });
    }

    /** alt/title as WordPress stores them: text, '' when empty. */
    public static function prepare(array $data): array
    {
        foreach (['alt', 'title'] as $f) {
            if (array_key_exists($f, $data)) {
                $data[$f] = (string) ($data[$f] ?? '');
            }
        }

        return $data;
    }
}
