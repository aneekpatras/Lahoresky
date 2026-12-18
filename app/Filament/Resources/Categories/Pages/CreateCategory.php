<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Support\Site\ContentSaver;
use App\Support\Site\WpIds;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return CategoryResource::prepare($data, null) + ['wp_id' => WpIds::nextTermId(), 'count' => 0];
    }

    protected function afterCreate(): void
    {
        ContentSaver::saved();
    }
}
