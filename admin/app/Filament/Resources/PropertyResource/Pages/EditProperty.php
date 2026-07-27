<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Models\Property;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProperty extends EditRecord
{
    protected static string $resource = PropertyResource::class;

    /** @var list<string> */
    protected array $galleryPaths = [];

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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['gallery'] = $this->record
            ->images()
            ->orderBy('sort_order')
            ->pluck('file_path')
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->galleryPaths = array_values($data['gallery'] ?? []);
        unset($data['gallery']);

        return PropertyResource::geocodeFormData([
            ...$data,
            'property_type' => 'retail',
        ]);
    }

    protected function afterSave(): void
    {
        PropertyResource::syncGalleryImages($this->record, $this->galleryPaths);
    }
}
