<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Property;
use App\Services\GeocoderService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Контент';

    protected static ?string $modelLabel = 'объект';

    protected static ?string $pluralModelLabel = 'Объекты';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Основное')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Название')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state, Forms\Get $get) {
                                if (blank($get('slug'))) {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            }),
                        Forms\Components\TextInput::make('slug')
                            ->label('URL (slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('property_type')
                            ->label('Тип помещения')
                            ->options([
                                'office' => 'Офис',
                                'retail' => 'Торговое',
                                'warehouse' => 'Склад',
                                'industrial' => 'Производство',
                                'other' => 'Другое',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('city')
                            ->label('Город')
                            ->required(),
                        Forms\Components\TextInput::make('district')
                            ->label('Район')
                            ->required(),
                        Forms\Components\TextInput::make('area_m2')
                            ->label('Площадь, м²')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        Forms\Components\TextInput::make('rent_monthly')
                            ->label('Аренда, ₽/мес')
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\Textarea::make('rent_terms')
                            ->label('Условия аренды')
                            ->rows(2),
                        Forms\Components\Toggle::make('featured_on_home')
                            ->label('Показывать на главной'),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Адрес и карта')
                    ->schema([
                        Forms\Components\TextInput::make('address_line')
                            ->label('Адрес (строка)')
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('address_full')
                            ->label('Полный адрес для геокодирования')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('latitude')
                            ->label('Широта')
                            ->numeric(),
                        Forms\Components\TextInput::make('longitude')
                            ->label('Долгота')
                            ->numeric(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Описание')
                    ->schema([
                        Forms\Components\RichEditor::make('description')
                            ->label('Описание')
                            ->columnSpanFull(),
                        Forms\Components\KeyValue::make('characteristics')
                            ->label('Характеристики')
                            ->keyLabel('Параметр')
                            ->valueLabel('Значение')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Галерея')
                    ->schema([
                        Forms\Components\Repeater::make('images')
                            ->label('Фотографии')
                            ->relationship()
                            ->schema([
                                Forms\Components\FileUpload::make('file_path')
                                    ->label('Файл')
                                    ->image()
                                    ->directory('properties')
                                    ->required(),
                                Forms\Components\TextInput::make('sort_order')
                                    ->label('Порядок')
                                    ->numeric()
                                    ->default(0),
                                Forms\Components\TextInput::make('alt')
                                    ->label('Alt')
                                    ->maxLength(255),
                            ])
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->collapsible(),
                    ]),
                Forms\Components\Section::make('SEO')
                    ->schema([
                        Forms\Components\TextInput::make('meta_title')
                            ->label('Meta title')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('meta_description')
                            ->label('Meta description')
                            ->rows(2),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Город')
                    ->sortable(),
                Tables\Columns\TextColumn::make('district')
                    ->label('Район'),
                Tables\Columns\TextColumn::make('area_m2')
                    ->label('м²')
                    ->sortable(),
                Tables\Columns\IconColumn::make('published_at')
                    ->label('Опубликован')
                    ->boolean()
                    ->getStateUsing(fn (Property $record): bool => $record->isPublished()),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Автор')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлён')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('published')
                    ->label('Публикация')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('published_at'),
                        false: fn (Builder $query) => $query->whereNull('published_at'),
                    ),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('publish')
                    ->label('Опубликовать')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Property $record): bool => auth()->user()?->can('publish', $record) && ! $record->isPublished())
                    ->action(fn (Property $record) => $record->update(['published_at' => now()])),
                Tables\Actions\Action::make('unpublish')
                    ->label('Снять с публикации')
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Property $record): bool => auth()->user()?->can('unpublish', $record) && $record->isPublished())
                    ->action(fn (Property $record) => $record->update(['published_at' => null])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['creator', 'images']);
    }

    public static function geocodeFormData(array $data): array
    {
        $hasCoords = filled($data['latitude'] ?? null) && filled($data['longitude'] ?? null);

        if ($hasCoords) {
            return $data;
        }

        $address = $data['address_full'] ?? $data['address_line'] ?? null;

        if (! filled($address)) {
            return $data;
        }

        $coords = app(GeocoderService::class)->geocode($address);

        if ($coords !== null) {
            $data['latitude'] = $coords['lat'];
            $data['longitude'] = $coords['lon'];
        }

        return $data;
    }
}
