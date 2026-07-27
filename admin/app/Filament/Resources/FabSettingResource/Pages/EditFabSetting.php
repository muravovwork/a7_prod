<?php

namespace App\Filament\Resources\FabSettingResource\Pages;

use App\Filament\Resources\FabSettingResource;
use App\Models\FabSetting;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditFabSetting extends EditRecord
{
    protected static string $resource = FabSettingResource::class;

    protected static ?string $title = 'Плавающая кнопка';

    public function mount(int|string $record = FabSetting::SINGLETON_ID): void
    {
        FabSetting::singleton();

        parent::mount(FabSetting::SINGLETON_ID);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return FabSettingResource::getUrl('index');
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            FabSettingResource::getUrl('index') => 'Плавающая кнопка',
        ];
    }

    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return parent::getCancelFormAction()
            ->url(FabSettingResource::getUrl('index'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $path = $data['photo_path'] ?? null;
        if (is_string($path) && $path !== '' && ! Storage::disk('public')->exists($path)) {
            // Broken DB path (e.g. failed write to fab/) leaves FilePond broken.
            $data['photo_path'] = null;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['photo_path']) && is_array($data['photo_path'])) {
            $data['photo_path'] = $data['photo_path'][0] ?? null;
        }

        $whatsapp = trim((string) ($data['whatsapp_url'] ?? ''));
        if ($whatsapp !== '' && ! str_starts_with($whatsapp, 'http')) {
            $digits = preg_replace('/\D+/', '', $whatsapp) ?? '';
            $data['whatsapp_url'] = $digits !== '' ? 'https://wa.me/'.$digits : null;
        }

        $telegram = trim((string) ($data['telegram_url'] ?? ''));
        if ($telegram !== '' && ! str_starts_with($telegram, 'http')) {
            $username = ltrim($telegram, '@');
            $data['telegram_url'] = $username !== '' ? 'https://t.me/'.$username : null;
        }

        foreach (['photo_path', 'subtitle', 'message', 'phone', 'whatsapp_url', 'telegram_url'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }
}
