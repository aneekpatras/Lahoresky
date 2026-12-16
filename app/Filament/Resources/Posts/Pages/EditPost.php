<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Support\Site\ContentSaver;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label('View')->color('gray')
                ->url(fn (): string => url('/'.$this->getRecord()->slug.'/'), shouldOpenInNewTab: true)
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
        return ContentSaver::prepare($data, $this->getRecord());
    }

    protected function afterSave(): void
    {
        ContentSaver::saved();
    }
}
