<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProperty extends CreateRecord
{
    protected static string $resource = PropertyResource::class;

    /** @var list<string> */
    protected array $galleryPaths = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->galleryPaths = array_values($data['gallery'] ?? []);
        unset($data['gallery']);

        $data = PropertyResource::geocodeFormData($data);
        $data['created_by'] = auth()->id();
        $data['property_type'] = 'retail';

        return $data;
    }

    protected function afterCreate(): void
    {
        PropertyResource::syncGalleryImages($this->record, $this->galleryPaths);
    }
}
