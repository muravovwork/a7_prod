<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\FabSettingResource;
use App\Filament\Resources\LeadResource;
use App\Filament\Resources\NewsResource;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\PartnerResource;
use App\Filament\Resources\PropertyResource;
use App\Filament\Resources\UserResource;
use App\Models\Lead;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Property;
use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

class SectionShortcutsWidget extends Widget
{
    protected static string $view = 'filament.widgets.section-shortcuts';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    /**
     * @return list<array{label: string, description: string, icon: string, count: int|null, url: string}>
     */
    public function getCards(): array
    {
        $cards = [];

        if (Gate::allows('viewAny', Property::class)) {
            $cards[] = [
                'label' => 'Объекты',
                'description' => 'Каталог коммерческой недвижимости',
                'icon' => 'heroicon-o-building-office-2',
                'count' => Property::query()->count(),
                'url' => PropertyResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', News::class)) {
            $cards[] = [
                'label' => 'Новости',
                'description' => 'Публикации на сайте',
                'icon' => 'heroicon-o-newspaper',
                'count' => News::query()->count(),
                'url' => NewsResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', Partner::class)) {
            $cards[] = [
                'label' => 'Партнёры',
                'description' => 'Логотипы на главной',
                'icon' => 'heroicon-o-building-library',
                'count' => Partner::query()->count(),
                'url' => PartnerResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', \App\Models\FabSetting::class)) {
            $cards[] = [
                'label' => 'Плавающая кнопка',
                'description' => 'Виджет обратной связи',
                'icon' => 'heroicon-o-chat-bubble-bottom-center-text',
                'count' => null,
                'url' => FabSettingResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', Page::class)) {
            $cards[] = [
                'label' => 'Страницы',
                'description' => 'О компании, контакты, политика',
                'icon' => 'heroicon-o-document-text',
                'count' => Page::query()->count(),
                'url' => PageResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', Lead::class)) {
            $cards[] = [
                'label' => 'Обращения',
                'description' => 'Заявки с сайта',
                'icon' => 'heroicon-o-inbox',
                'count' => Lead::query()->count(),
                'url' => LeadResource::getUrl('index'),
            ];
        }

        if (Gate::allows('viewAny', User::class)) {
            $cards[] = [
                'label' => 'Пользователи',
                'description' => 'Доступ в админку',
                'icon' => 'heroicon-o-users',
                'count' => User::query()->count(),
                'url' => UserResource::getUrl('index'),
            ];
        }

        return $cards;
    }
}
