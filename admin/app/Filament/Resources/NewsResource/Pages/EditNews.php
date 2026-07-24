<?php

namespace App\Filament\Resources\NewsResource\Pages;

use App\Filament\Resources\NewsResource;
use App\Models\News;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditNews extends EditRecord
{
    protected static string $resource = NewsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('publish')
                ->label('Опубликовать')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (News $record): bool => auth()->user()?->can('publish', $record) && ! $record->isPublished())
                ->action(fn (News $record) => $record->update(['published_at' => now()])),
            Actions\Action::make('unpublish')
                ->label('Снять с публикации')
                ->icon('heroicon-o-x-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (News $record): bool => auth()->user()?->can('unpublish', $record) && $record->isPublished())
                ->action(fn (News $record) => $record->update(['published_at' => null])),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
        ];
    }
}
