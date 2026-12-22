<?php

namespace App\Filament\Pages;

use App\Models\Option;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Site settings: only the whitelisted options below can be changed (never keys, webhooks, emails or phone numbers,
 * which live in .env). An option is written only when its value changed, so saving unchanged keeps the data as it is.
 */
class SiteSettings extends Page
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static function allowedRoles(): array
    {
        return [\App\Models\User::ROLE_ADMIN];
    }

    /** option key => label. Everything else in the options table is not editable here. */
    public const FIELDS = [
        'blogname' => 'Site name',
        'facebook_link' => 'Facebook',
        'instagram_link' => 'Instagram',
        'youtube_link' => 'YouTube',
        'linkedin_link' => 'LinkedIn',
        'pinterest_link' => 'Pinterest',
        'live_video' => 'Live video (YouTube video ID)',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 9;

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'site-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $values = Option::whereIn('key', array_keys(self::FIELDS))->pluck('value', 'key');
        $this->form->fill(collect(self::FIELDS)->map(fn ($label, $key) => (string) ($values[$key] ?? ''))->all());
    }

    public function form(Schema $schema): Schema
    {
        $link = fn (string $key) => TextInput::make($key)->label(self::FIELDS[$key])->required()->maxLength(500)
            ->regex('~^https://\S+$~')->validationMessages(['regex' => 'Use a full https:// address.']);

        return $schema->statePath('data')->components([
            Section::make('General')->schema([
                TextInput::make('blogname')->label(self::FIELDS['blogname'])->required()->maxLength(200)
                    ->helperText('Shown in browser tab titles.'),
                TextInput::make('live_video')->label(self::FIELDS['live_video'])->maxLength(11)
                    ->regex('~^[A-Za-z0-9_-]{11}$~')->validationMessages(['regex' => 'The 11-character ID from the YouTube address (after v=).'])
                    ->helperText('Used by the live page embed (that embed is commented out at the moment).'),
            ]),
            Section::make('Social links')->columns(2)->schema(array_map($link,
                ['facebook_link', 'instagram_link', 'youtube_link', 'linkedin_link', 'pinterest_link'])),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Save')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $changed = self::store($this->form->getState());
        Notification::make()->success()->title($changed ? 'Settings saved' : 'No changes to save')->send();
    }

    /** Writes the whitelisted keys whose value changed; returns how many changed. */
    public static function store(array $data): int
    {
        $changed = 0;
        foreach (array_keys(self::FIELDS) as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = trim((string) $data[$key]);
            $option = Option::firstOrNew(['key' => $key]);
            if ($option->exists && (string) $option->value === $value) {
                continue;
            }
            $option->value = $value;
            $option->save(); // ContentObserver flushes the site cache
            $changed++;
        }

        return $changed;
    }
}
