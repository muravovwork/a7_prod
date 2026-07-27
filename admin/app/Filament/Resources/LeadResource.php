<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use App\Support\AdminLabels;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox';

    protected static ?string $navigationGroup = 'Обращения';

    protected static ?string $navigationLabel = 'Обращения';

    protected static ?string $modelLabel = 'обращение';

    protected static ?string $pluralModelLabel = 'Обращения';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Данные обращения')
                    ->schema([
                        Infolists\Components\TextEntry::make('name')->label('Имя'),
                        Infolists\Components\TextEntry::make('phone')->label('Телефон'),
                        Infolists\Components\TextEntry::make('email')->label('Эл. почта'),
                        Infolists\Components\TextEntry::make('comment')->label('Комментарий'),
                        Infolists\Components\TextEntry::make('source')
                            ->label('Источник')
                            ->formatStateUsing(fn (?string $state): string => AdminLabels::leadSource($state)),
                        Infolists\Components\TextEntry::make('page_url')->label('Страница'),
                        Infolists\Components\TextEntry::make('property.title')->label('Объект'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Статус')
                            ->formatStateUsing(fn (?string $state): string => AdminLabels::leadStatus($state)),
                        Infolists\Components\IconEntry::make('consent')->label('Согласие')->boolean(),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Создано')
                            ->dateTime('d.m.Y H:i'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Имя')->searchable(),
                Tables\Columns\TextColumn::make('phone')->label('Телефон'),
                Tables\Columns\TextColumn::make('source')
                    ->label('Источник')
                    ->formatStateUsing(fn (?string $state): string => AdminLabels::leadSource($state)),
                Tables\Columns\TextColumn::make('property.title')->label('Объект'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->formatStateUsing(fn (?string $state): string => AdminLabels::leadStatus($state)),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Нет обращений')
            ->emptyStateDescription('Обращения с сайта появятся здесь.')
            ->filters([
                Tables\Filters\SelectFilter::make('source')
                    ->label('Источник')
                    ->options(AdminLabels::LEAD_SOURCES),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('С'),
                        Forms\Components\DatePicker::make('until')->label('По'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
                Tables\Filters\SelectFilter::make('property_id')
                    ->label('Объект')
                    ->relationship('property', 'title'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'view' => Pages\ViewLead::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
