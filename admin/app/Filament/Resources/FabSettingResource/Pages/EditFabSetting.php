<?php

namespace App\Filament\Resources\FabSettingResource\Pages;

use App\Filament\Resources\FabSettingResource;
use App\Models\FabSetting;
use Filament\Resources\Pages\EditRecord;

class EditFabSetting extends EditRecord
{
    protected static string $resource = FabSettingResource::class;

    protected static ?string $title = 'Виджет FAB';

    public function mount(int|string $record = FabSetting::SINGLETON_ID): void
    {
        FabSetting::singleton();

        parent::mount(FabSetting::SINGLETON_ID);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
