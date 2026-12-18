<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Support\Site\MediaUploader;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

/** Upload one image: stored by MediaUploader under /wp-content/uploads/YYYY/MM/ with the WordPress sizes. */
class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected static ?string $title = 'Upload image';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                FileUpload::make('upload')->label('Image')->required()
                    ->storeFiles(false)
                    ->acceptedFileTypes(array_column(MediaUploader::TYPES, 0))
                    ->maxSize((int) config('site.uploads.max_kb'))
                    ->helperText('JPEG, PNG, WebP or GIF, up to '.round(config('site.uploads.max_kb') / 1024, 1).' MB. SVG is not accepted. The image is re-encoded (camera data removed) and gets a new file name; animated GIFs keep only the first frame.'),
                TextInput::make('alt')->label('Alternative text')->maxLength(1000),
                TextInput::make('title')->maxLength(500)->helperText('Empty: the file name.'),
            ]),
        ]);
    }

    protected function handleRecordCreation(array $data): Model
    {
        $file = $data['upload'];
        $file = is_array($file) ? reset($file) : $file;
        if (! $file instanceof TemporaryUploadedFile) {
            throw ValidationException::withMessages(['data.upload' => 'Upload an image.']);
        }
        try {
            return MediaUploader::store($file->getRealPath(), $file->getClientOriginalName(), (string) ($data['alt'] ?? ''), (string) ($data['title'] ?? ''));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['data.upload' => $e->getMessage()]);
        } finally {
            $file->delete();
        }
    }
}
