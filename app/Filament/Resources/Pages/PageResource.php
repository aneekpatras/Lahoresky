<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\Site\PageSectionForm;
use App\Support\Site\PageSections;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

/**
 * Pages whose view has editable sections (Step 7.3). The words, images, links and videos change; the page's
 * HTML structure and CSS classes stay in the view. One form per page, grouped by the page's blocks.
 */
class PageResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('slug', PageSection::query()->select('page_slug')->distinct());
    }

    public static function form(Schema $schema): Schema
    {
        $page = $schema->getRecord();
        $sections = PageSection::where('page_slug', $page?->slug)->orderBy('sort')->get();

        return $schema->columns(1)->components($sections->groupBy('group_label')->values()->map(fn ($group, $i) => Section::make($group->first()->group_label ?: 'Page')
            ->collapsible()->collapsed($i > 0)->schema($group->map(fn (PageSection $s) => self::field($s))->all()))->all());
    }

    public static function field(PageSection $s): TextInput|Textarea
    {
        $display = PageSectionForm::display($s);
        $field = match (true) {
            $s->type === 'rich' => Textarea::make('s'.$s->id)->rows(4)->autosize()
                ->helperText('Allowed: <strong>, <em>, <b>, <i>, <br>, <span>, <a href="â€¦">. Other HTML is refused.'),
            in_array($s->type, ['text'], true) && (mb_strlen($display) > 90 || str_contains($display, "\n")) => Textarea::make('s'.$s->id)->rows(3)->autosize(),
            default => TextInput::make('s'.$s->id),
        };
        if ($s->type === 'image') {
            $field->helperText(new HtmlString('<img src="'.e(PageSections::resolve((string) $s->value)).'" alt="" style="max-height:90px;margin-top:4px">'
                .'Upload new images in Site â†’ Media and paste their address here.'));
        }

        return $field->label($s->label)->hint($s->key)->required()->maxLength($s->type === 'rich' || $s->type === 'text' ? 10000 : 1000)
            ->rule(fn () => function (string $attribute, $value, \Closure $fail) use ($s) {
                if (PageSectionForm::store($s, $value) === (string) $s->value) {
                    return; // unchanged: the stored first fill is always accepted
                }
                if ($problem = PageSectionForm::problem($s->type, $value)) {
                    $fail($problem);
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('slug')->formatStateUsing(fn (string $state) => '/'.$state.'/'),
                TextColumn::make('sections')->label('Editable sections')
                    ->state(fn (Page $record) => PageSection::where('page_slug', $record->slug)->count()),
            ])
            ->recordActions([EditAction::make()->label('Edit sections')]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
