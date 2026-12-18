<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\PageSection;
use App\Support\Site\PageSectionForm;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/** Edits the page's sections only (the page row itself is not changed). Only changed sections are written. */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [Action::make('view')->label('View page')->url(fn () => (int) $this->getRecord()->wp_id === app(\App\Support\Site\SiteContent::class)->frontPageId()
            ? url('/').'/' : wp_url('/'.$this->getRecord()->slug.'/'))->openUrlInNewTab()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return PageSection::where('page_slug', $this->getRecord()->slug)->get()
            ->mapWithKeys(fn (PageSection $s) => ['s'.$s->id => PageSectionForm::display($s)])->all();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        foreach (PageSection::where('page_slug', $record->slug)->get() as $s) {
            if (! array_key_exists('s'.$s->id, $data)) {
                continue;
            }
            $value = PageSectionForm::store($s, $data['s'.$s->id]);
            if ($value !== (string) $s->value) {
                $s->update(['value' => $value]); // ContentObserver refreshes the site cache
            }
        }

        return $record;
    }
}
