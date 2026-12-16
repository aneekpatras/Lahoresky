<?php

namespace App\Filament\Resources\Properties\Tables;

use App\Filament\Resources\Properties\Schemas\PropertyForm;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PropertiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->limit(60)->wrap(),
                TextColumn::make('type'),
                TextColumn::make('bedrooms')->label('Bedroom'),
                TextColumn::make('floors')->formatStateUsing(fn (?string $state): string => $state === '0' ? 'Any' : (string) $state),
                TextColumn::make('price')->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'publish' ? 'Published' : ucfirst($state))
                    ->color(fn (string $state): string => $state === 'publish' ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('Date')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['publish' => 'Published', 'draft' => 'Draft']),
                SelectFilter::make('type')->options(PropertyForm::TYPES),
                SelectFilter::make('bedrooms')->options(PropertyForm::BEDROOMS),
                SelectFilter::make('project')->options(PropertyForm::PROJECTS),
            ])
            ->recordActions([EditAction::make()]);
    }
}
