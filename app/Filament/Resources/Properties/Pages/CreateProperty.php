<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Properties\Schemas\PropertyForm;
use App\Support\Site\ContentSaver;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return ContentSaver::prepare(PropertyForm::metaToStrings($data), null);
    }

    protected function afterCreate(): void
    {
        ContentSaver::saved();
    }
}
