<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FabSettingResource\Pages;
use App\Models\FabSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;

class FabSettingResource extends Resource
{
    protected static ?string $model = FabSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'Сайт';

    protected static ?string $navigationLabel = 'Виджет FAB';

    protected static ?string $modelLabel = 'виджет FAB';

    protected static ?string $pluralModelLabel = 'Виджет FAB';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\FileUpload::make('photo_path')
                    ->label('Фото')
                    ->image()
                    ->directory('fab'),
                Forms\Components\TextInput::make('name')
                    ->label('Имя')
                    ->required(),
                Forms\Components\TextInput::make('subtitle')
                    ->label('Подпись'),
                Forms\Components\Toggle::make('is_visible')
                    ->label('Показывать на сайте'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'edit' => Pages\EditFabSetting::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationUrl(): string
    {
        return static::getUrl('edit');
    }
}
