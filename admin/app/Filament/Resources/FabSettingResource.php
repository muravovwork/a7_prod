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

    protected static ?string $navigationLabel = 'Плавающая кнопка';

    protected static ?string $modelLabel = 'плавающая кнопка';

    protected static ?string $pluralModelLabel = 'Плавающая кнопка';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Профиль консультанта')
                    ->description('Имя, должность, фото и текст — всё можно менять. Изменения сразу видны на сайте.')
                    ->schema([
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Фото')
                            ->image()
                            ->directory('fab')
                            ->disk('public')
                            ->visibility('public')
                            ->imagePreviewHeight('220')
                            ->maxSize(5120)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->downloadable()
                            ->openable()
                            ->helperText('JPEG, PNG или WebP до 5 МБ. На сайте фото показывается кругом.')
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Имя')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Валерия'),
                        Forms\Components\TextInput::make('subtitle')
                            ->label('Должность')
                            ->maxLength(255)
                            ->placeholder('менеджер проекта'),
                        Forms\Components\Textarea::make('message')
                            ->label('Текст обращения')
                            ->rows(2)
                            ->placeholder('Получить консультацию от эксперта компании')
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_visible')
                            ->label('Показывать кнопку на сайте')
                            ->inline(false),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Контакты')
                    ->description('Кнопки WhatsApp, Telegram и звонка в карточке консультанта.')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('Телефон')
                            ->tel()
                            ->placeholder('+7 (495) 000-00-00')
                            ->helperText('Используется для кнопки «Позвонить».'),
                        Forms\Components\TextInput::make('whatsapp_url')
                            ->label('WhatsApp')
                            ->placeholder('https://wa.me/74950000000 или 74950000000')
                            ->helperText('Ссылка wa.me или номер без плюса/скобок.'),
                        Forms\Components\TextInput::make('telegram_url')
                            ->label('Telegram')
                            ->placeholder('https://t.me/username или @username')
                            ->helperText('Ссылка t.me или @username.'),
                    ])
                    ->columns(1),
            ]);
    }

    public static function getPages(): array
    {
        return [
            // Singleton: edit form lives at index URL so Filament breadcrumbs/nav resolve.
            'index' => Pages\EditFabSetting::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationUrl(): string
    {
        return static::getUrl('index');
    }
}
