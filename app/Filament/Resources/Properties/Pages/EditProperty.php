<?php

namespace App\Filament\Resources\Properties\Pages;

use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Properties\Schemas\PropertyForm;
use App\Support\Site\ContentSaver;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('View')->color('gray')
                ->url(fn (): string => url('/property-item/'.$this->getRecord()->slug.'/'), shouldOpenInNewTab: true)
                ->visible(fn (): bool => $this->getRecord()->status === 'publish'),
            DeleteAction::make()->after(fn () => ContentSaver::saved()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return ContentSaver::fill($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = PropertyForm::metaToStrings($data, $this->getRecord()->getAttributes());

        return ContentSaver::prepare($data, $this->getRecord());
    }

    protected function afterSave(): void
    {
        ContentSaver::saved();
    }
}
