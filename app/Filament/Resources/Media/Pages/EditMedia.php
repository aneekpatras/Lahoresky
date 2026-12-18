<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMedia extends EditRecord
{
    protected static string $resource = MediaResource::class;

    protected function getHeaderActions(): array
    {
        return [MediaResource::deleteAction(DeleteAction::make())];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return MediaResource::prepare($data);
    }
}
