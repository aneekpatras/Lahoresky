<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Support\Site\ContentSaver;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ContentSaver::prepare($data, null);
    }

    protected function afterCreate(): void
    {
        ContentSaver::saved();
    }
}
