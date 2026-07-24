<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Models\Property;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('publish')
                ->label('Опубликовать')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Property $record): bool => auth()->user()?->can('publish', $record) && ! $record->isPublished())
                ->action(fn (Property $record) => $record->update(['published_at' => now()])),
            Actions\Action::make('unpublish')
                ->label('Снять с публикации')
                ->icon('heroicon-o-x-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Property $record): bool => auth()->user()?->can('unpublish', $record) && $record->isPublished())
                ->action(fn (Property $record) => $record->update(['published_at' => null])),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PropertyResource::geocodeFormData($data);
    }
}
