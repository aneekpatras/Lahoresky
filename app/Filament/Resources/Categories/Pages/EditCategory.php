<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Support\Site\ContentSaver;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [CategoryResource::deleteAction(DeleteAction::make())];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return CategoryResource::prepare($data, $this->getRecord());
    }

    protected function afterSave(): void
    {
        ContentSaver::saved();
    }
}
