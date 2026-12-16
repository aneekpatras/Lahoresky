<?php

namespace App\Filament\Resources\Posts\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->limit(70)->wrap(),
                TextColumn::make('categories.name')->label('Categories')->badge()->limitList(2),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'publish' ? 'Published' : ucfirst($state))
                    ->color(fn (string $state): string => $state === 'publish' ? 'success' : 'gray'),
                TextColumn::make('published_at')->label('Date')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('slug')->searchable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(['publish' => 'Published', 'draft' => 'Draft']),
                SelectFilter::make('categories')->relationship('categories', 'name')->multiple()->preload(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
