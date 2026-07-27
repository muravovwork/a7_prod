<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsResource\Pages;
use App\Models\News;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'Контент';

    protected static ?string $modelLabel = 'новость';

    protected static ?string $pluralModelLabel = 'Новости';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Заголовок')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Forms\Set $set, ?string $state, Forms\Get $get) {
                        if (blank($get('slug'))) {
                            $set('slug', Str::slug($state ?? ''));
                        }
                    }),
                Forms\Components\TextInput::make('slug')
                    ->label('Адрес страницы (slug)')
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\FileUpload::make('cover_path')
                    ->label('Обложка')
                    ->image()
                    ->directory('news'),
                Forms\Components\Textarea::make('excerpt')
                    ->label('Анонс')
                    ->rows(3),
                Forms\Components\RichEditor::make('body')
                    ->label('Текст')
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('meta_title')
                    ->label('SEO-заголовок'),
                Forms\Components\Textarea::make('meta_description')
                    ->label('SEO-описание')
                    ->rows(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('published_at')
                    ->label('Опубликована')
                    ->boolean()
                    ->getStateUsing(fn (News $record): bool => $record->isPublished()),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Автор'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Обновлена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('Нет новостей')
            ->emptyStateDescription('Создайте первую новость, чтобы начать работу.')
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('publish')
                    ->label('Опубликовать')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (News $record): bool => auth()->user()?->can('publish', $record) && ! $record->isPublished())
                    ->action(fn (News $record) => $record->update(['published_at' => now()])),
                Tables\Actions\Action::make('unpublish')
                    ->label('Снять с публикации')
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (News $record): bool => auth()->user()?->can('unpublish', $record) && $record->isPublished())
                    ->action(fn (News $record) => $record->update(['published_at' => null])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNews::route('/'),
            'create' => Pages\CreateNews::route('/create'),
            'edit' => Pages\EditNews::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('creator');
    }
}
