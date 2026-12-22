<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\ListComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Comment moderation. Visitors' comments arrive as "pending" and appear on the site only once approved
 * (CommentList reads approved ones only). The visitor's text is never edited here.
 */
class CommentResource extends Resource
{
    use \App\Filament\Concerns\RestrictedByRole;

    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'spam' => 'Spam'];

    protected static ?string $model = Comment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'author_name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Comment::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('author_name')->label('Name'),
            TextEntry::make('author_email')->label('Email'),
            TextEntry::make('author_url')->label('Website')->placeholder('â€”'),
            TextEntry::make('commentable.title')->label('On'),
            TextEntry::make('parent.author_name')->label('In reply to')->placeholder('â€”'),
            TextEntry::make('status')->formatStateUsing(fn (string $state) => self::STATUSES[$state] ?? ucfirst($state)),
            TextEntry::make('created_at')->label('Submitted')->dateTime('Y-m-d H:i'),
            TextEntry::make('ip')->label('IP')->placeholder('â€”'),
            TextEntry::make('content')->label('Comment')->columnSpanFull()
                ->formatStateUsing(fn (?string $state) => nl2br(e((string) $state)))->html(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('commentable'))
            ->columns([
                TextColumn::make('author_name')->label('Name')->searchable()
                    ->description(fn (Comment $c) => $c->author_email),
                TextColumn::make('content')->label('Comment')->limit(80)->wrap()->searchable(),
                TextColumn::make('commentable.title')->label('On')->limit(40),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUSES[$state] ?? ucfirst($state))
                    ->color(fn (string $state) => match ($state) { 'approved' => 'success', 'pending' => 'warning', default => 'danger' }),
                TextColumn::make('created_at')->label('Submitted')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::STATUSES),
                SelectFilter::make('commentable_type')->label('Type')->options(['post' => 'Blog post', 'property' => 'Property']),
            ])
            ->recordActions([
                ViewAction::make(),
                self::statusAction('approve', 'Approve', 'approved', Heroicon::OutlinedCheck, 'success'),
                self::statusAction('unapprove', 'Unapprove', 'pending', Heroicon::OutlinedArrowUturnLeft, 'warning'),
                self::statusAction('spam', 'Spam', 'spam', Heroicon::OutlinedNoSymbol, 'danger'),
                DeleteAction::make()->modalDescription('The comment is deleted permanently. Replies to it are kept and move up one level.')
                    ->using(fn (Comment $record) => self::delete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::bulkStatus('approve', 'Approve', 'approved'),
                    self::bulkStatus('spam', 'Mark as spam', 'spam'),
                    DeleteBulkAction::make()->using(fn (Collection $records) => $records->each(fn (Comment $c) => self::delete($c))),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListComments::route('/')];
    }

    public static function setStatus(Comment $comment, string $status): void
    {
        if ($comment->status !== $status) {
            $comment->update(['status' => $status]);
        }
    }

    /** wp_delete_comment(): replies move to the deleted comment's parent. */
    public static function delete(Comment $comment): bool
    {
        Comment::where('parent_id', $comment->id)->update(['parent_id' => $comment->parent_id]);

        return (bool) $comment->delete();
    }

    private static function statusAction(string $name, string $label, string $status, Heroicon $icon, string $color): Action
    {
        return Action::make($name)->label($label)->icon($icon)->color($color)
            ->visible(fn (Comment $record) => $record->status !== $status && ($status !== 'pending' || $record->status === 'approved'))
            ->action(fn (Comment $record) => self::setStatus($record, $status));
    }

    private static function bulkStatus(string $name, string $label, string $status): BulkAction
    {
        return BulkAction::make($name)->label($label)
            ->action(fn (Collection $records) => $records->each(fn (Comment $c) => self::setStatus($c, $status)))
            ->deselectRecordsAfterCompletion();
    }
}
