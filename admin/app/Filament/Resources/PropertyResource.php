<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\GeocoderService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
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
                            ->label('Адрес страницы (slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Hidden::make('property_type')
                            ->default('retail')
                            ->dehydrated(),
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
                            ->label('Аренда, ₽/мес (МАП)')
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
                        Forms\Components\FileUpload::make('gallery')
                            ->label('Фотографии')
                            ->helperText('Выберите сразу несколько файлов. Перетаскивайте превью, чтобы задать порядок показа.')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->directory('properties')
                            ->disk('public')
                            ->imagePreviewHeight('160')
                            ->panelLayout('grid')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Планировка и презентация')
                    ->schema([
                        Forms\Components\FileUpload::make('floor_plan_path')
                            ->label('Планировка')
                            ->helperText('Изображение планировки. Открывается во всплывающем окне на сайте.')
                            ->image()
                            ->directory('properties/plans')
                            ->disk('public')
                            ->imagePreviewHeight('200'),
                        Forms\Components\FileUpload::make('presentation_path')
                            ->label('Презентация (PDF)')
                            ->helperText('PDF-файл. На сайте откроется в новой вкладке.')
                            ->acceptedFileTypes(['application/pdf'])
                            ->directory('properties/presentations')
                            ->disk('public')
                            ->downloadable()
                            ->openable(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Поисковая оптимизация')
                    ->schema([
                        Forms\Components\TextInput::make('meta_title')
                            ->label('SEO-заголовок')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('meta_description')
                            ->label('SEO-описание')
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
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлён')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('Нет объектов')
            ->emptyStateDescription('Создайте первый объект, чтобы начать работу.')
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
        return parent::getEloquentQuery()->with(['images']);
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

    /**
     * @param  list<string>|array<int|string, string>  $paths
     */
    public static function syncGalleryImages(Property $property, array $paths): void
    {
        $paths = array_values(array_filter(
            array_map(static fn (mixed $path): ?string => is_string($path) ? $path : null, $paths),
        ));

        $existingByPath = $property->images()->get()->keyBy('file_path');
        $keptIds = [];

        foreach ($paths as $index => $path) {
            /** @var PropertyImage|null $image */
            $image = $existingByPath->get($path);

            if ($image) {
                $image->update(['sort_order' => $index]);
                $keptIds[] = $image->id;

                continue;
            }

            $created = $property->images()->create([
                'file_path' => $path,
                'sort_order' => $index,
                'alt' => $property->title,
            ]);
            $keptIds[] = $created->id;
        }

        $toDeleteQuery = $property->images();

        if ($keptIds !== []) {
            $toDeleteQuery->whereNotIn('id', $keptIds);
        }

        $toDeleteQuery->get()->each(function (PropertyImage $image): void {
            if (filled($image->file_path)) {
                Storage::disk('public')->delete($image->file_path);
            }
            $image->delete();
        });
    }
}
