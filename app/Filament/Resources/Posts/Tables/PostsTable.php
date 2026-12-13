<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (Post $record): string => $record->isLive() ? 'Live' : ($record->status === 'published' ? 'Scheduled' : 'Draft'))
                    ->color(fn (Post $record): string => $record->isLive() ? 'success' : ($record->status === 'published' ? 'warning' : 'gray')),
                TextColumn::make('published_at')->label('Published')->dateTime('j M Y')->sortable()->placeholder('Not yet'),
                TextColumn::make('updated_at')->label('Last edited')->since()->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Post $record): string => $record->url())
                    ->openUrlInNewTab()
                    ->visible(fn (Post $record): bool => $record->isLive()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
