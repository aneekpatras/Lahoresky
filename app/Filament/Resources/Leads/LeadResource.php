<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Form submissions: read only (no create, edit or delete), with filters and a CSV export of the filtered list. */
class LeadResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    protected static function allowedRoles(): array
    {
        return [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_SALES];
    }

    public const WEBHOOK = ['pending' => 'Pending', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped'];

    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|\UnitEnum|null $navigationGroup = 'Leads';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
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

    public static function formLabel(?string $form): string
    {
        return Str::headline((string) $form);
    }

    public static function infolist(Schema $schema): Schema
    {
        $optional = fn (string $field, ?string $label = null) => TextEntry::make($field)->label($label ?? Str::headline($field))->placeholder('â€”');

        return $schema->columns(2)->components([
            TextEntry::make('form')->formatStateUsing(fn (?string $state) => self::formLabel($state)),
            TextEntry::make('created_at')->label('Submitted')->dateTime('Y-m-d H:i'),
            TextEntry::make('name'),
            TextEntry::make('email'),
            $optional('phone'), $optional('city'), $optional('project'), $optional('bedrooms'), $optional('budget'),
            $optional('call_time'), TextEntry::make('visit_date')->date('Y-m-d')->placeholder('â€”'),
            $optional('page_url', 'Page'),
            TextEntry::make('message')->columnSpanFull()->placeholder('â€”')
                ->formatStateUsing(fn (?string $state) => nl2br(e((string) $state)))->html(),
            TextEntry::make('utm')->label('UTM')->placeholder('â€”')
                ->formatStateUsing(fn ($state) => is_array($state) ? collect($state)->map(fn ($v, $k) => $k.'='.$v)->implode(', ') : (string) $state),
            TextEntry::make('webhook_status')->label('Webhook')->formatStateUsing(fn (?string $state) => self::WEBHOOK[$state] ?? (string) $state),
            TextEntry::make('webhook_attempts')->label('Webhook attempts'),
            TextEntry::make('webhook_sent_at')->label('Webhook sent')->dateTime('Y-m-d H:i')->placeholder('â€”'),
            TextEntry::make('notified_at')->label('Email notification')->dateTime('Y-m-d H:i')->placeholder('â€”'),
            TextEntry::make('confirmed_at')->label('Confirmation email')->dateTime('Y-m-d H:i')->placeholder('â€”'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Submitted')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('form')->badge()->formatStateUsing(fn (?string $state) => self::formLabel($state)),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->searchable(),
                TextColumn::make('project')->limit(30)->toggleable(),
                TextColumn::make('webhook_status')->label('Webhook')->badge()
                    ->formatStateUsing(fn (?string $state) => self::WEBHOOK[$state] ?? (string) $state)
                    ->color(fn (?string $state) => match ($state) { 'sent' => 'success', 'failed' => 'danger', 'pending' => 'warning', default => 'gray' }),
            ])
            ->filters([
                SelectFilter::make('form')->options(collect(Lead::FORMS)->mapWithKeys(fn ($f) => [$f => self::formLabel($f)])->all()),
                SelectFilter::make('webhook_status')->label('Webhook')->options(self::WEBHOOK),
                Filter::make('submitted')->schema([
                    DatePicker::make('from')->label('Submitted from'),
                    DatePicker::make('until')->label('Submitted until'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListLeads::route('/')];
    }
}
