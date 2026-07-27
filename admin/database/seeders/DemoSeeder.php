<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\FabSetting;
use App\Models\MainPageSetting;
use App\Models\News;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedDemoMedia();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@a7.local'],
            [
                'name' => 'Администратор',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'manager@a7.local'],
            [
                'name' => 'Менеджер',
                'password' => Hash::make('password'),
                'role' => UserRole::Manager,
            ]
        );

        $propertyPublished = Property::query()->updateOrCreate(
            ['slug' => 'torgovoe-pomeshchenie-na-tverskoy'],
            [
                'title' => 'Торговое помещение на Тверской',
                'address_line' => 'ул. Тверская, 12',
                'address_full' => 'Москва, ул. Тверская, 12',
                'city' => 'Москва',
                'district' => 'Центральный',
                'property_type' => 'retail',
                'area_m2' => 120,
                'rent_monthly' => 350000,
                'rent_terms' => 'Коммунальные включены',
                'description' => '<p>Светлое торговое помещение в центре города с витринным остеклением.</p>',
                'floor_plan_path' => 'properties/plans/demo-tverskaya.svg',
                'presentation_path' => 'properties/presentations/demo-tverskaya.pdf',
                'characteristics' => [
                    'Этаж' => '1',
                    'Вход' => 'Отдельный',
                    'Витрина' => 'Есть',
                ],
                'latitude' => 55.757813,
                'longitude' => 37.614446,
                'featured_on_home' => true,
                'meta_title' => 'Торговое помещение на Тверской — аренда',
                'meta_description' => 'Аренда торгового помещения 120 м² в центре Москвы',
                'published_at' => now()->subDay(),
                'created_by' => $admin->id,
            ]
        );

        $moscowGallery = [
            'properties/gallery/seed-001.jpg',
            'properties/gallery/seed-002.jpg',
            'properties/gallery/seed-003.jpg',
            'properties/gallery/seed-004.jpg',
            'properties/demo-retail-tverskaya.jpg',
        ];

        $propertyPublished->images()->where('sort_order', '>=', count($moscowGallery))->delete();
        $propertyPublished->images()->whereNotIn('file_path', $moscowGallery)->delete();

        foreach ($moscowGallery as $sortOrder => $filePath) {
            PropertyImage::query()->updateOrCreate(
                ['property_id' => $propertyPublished->id, 'sort_order' => $sortOrder],
                [
                    'file_path' => $filePath,
                    'alt' => 'Торговое помещение на Тверской — фото '.($sortOrder + 1),
                ]
            );
        }

        Property::query()
            ->where(function ($query): void {
                $query
                    ->whereIn('slug', ['ofis-na-tverskoy', 'sklad-v-marino'])
                    ->orWhere('property_type', '!=', 'retail');
            })
            ->each(function (Property $property): void {
                $property->images()->delete();
                $property->delete();
            });

        News::query()->updateOrCreate(
            ['slug' => 'novye-torgovye-ploshchadi'],
            [
                'title' => 'Новые торговые площади в каталоге',
                'excerpt' => 'Расширяем портфель объектов в центре.',
                'body' => '<p>Мы рады сообщить о новых торговых помещениях в каталоге.</p>',
                'cover_path' => 'news/demo-cover.jpg',
                'published_at' => now()->subDays(2),
                'meta_title' => 'Новые торговые площади в каталоге',
                'created_by' => $admin->id,
            ]
        );

        News::query()->where('slug', 'otkrytie-novogo-ofisa')->delete();

        foreach ([
            ['name' => 'Демо Партнёр', 'logo_path' => 'partners/demo-partner.png'],
            ['name' => 'North Line', 'logo_path' => 'partners/north-line.svg'],
            ['name' => 'Orbit', 'logo_path' => 'partners/orbit.svg'],
            ['name' => 'Forma', 'logo_path' => 'partners/forma.svg'],
            ['name' => 'Vertex', 'logo_path' => 'partners/vertex.svg'],
            ['name' => 'Sector', 'logo_path' => 'partners/sector.svg'],
        ] as $sortOrder => $partner) {
            Partner::query()->updateOrCreate(
                ['name' => $partner['name']],
                [
                    'logo_path' => $partner['logo_path'],
                    'url' => 'https://example.com',
                    'sort_order' => $sortOrder + 1,
                    'is_published' => true,
                ]
            );
        }

        foreach ([
            'about' => ['title' => 'О компании', 'content' => '<p>Мы занимаемся арендой коммерческой недвижимости — торговые площади в Москве и регионах.</p>'],
            'contacts' => ['title' => 'Контакты', 'content' => '<p>Телефон: +7 (495) 000-00-00</p><p>Email: info@example.com</p>'],
            'privacy' => ['title' => 'Политика конфиденциальности', 'content' => '<p>Текст политики обработки персональных данных.</p>'],
        ] as $slug => $page) {
            Page::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $page['title'],
                    'content' => $page['content'],
                    'seo_title' => $page['title'],
                ]
            );
        }

        FabSetting::query()->updateOrCreate(
            ['id' => FabSetting::SINGLETON_ID],
            [
                'photo_path' => 'fab/consultant.jpg',
                'name' => 'Валерия',
                'subtitle' => 'менеджер проекта',
                'message' => 'Получить консультацию от эксперта компании',
                'phone' => '+7 (495) 000-00-00',
                'whatsapp_url' => 'https://wa.me/74950000000',
                'telegram_url' => 'https://t.me/a7rent',
                'is_visible' => true,
            ]
        );

        MainPageSetting::query()->updateOrCreate(
            ['id' => MainPageSetting::SINGLETON_ID],
            [
                'hero_title' => 'Коммерческая аренда',
                'hero_subtitle' => 'Торговые площади в Москве и регионах',
                'advantages' => [
                    ['title' => 'Проверенные объекты', 'text' => 'Только актуальные предложения'],
                    ['title' => 'Сопровождение сделки', 'text' => 'Помощь на всех этапах'],
                    ['title' => 'Подбор под задачу', 'text' => 'Учитываем локацию, метраж и формат точки'],
                ],
            ]
        );
    }

    private function seedDemoMedia(): void
    {
        $files = [
            'fab/consultant.jpg',
            'properties/demo-retail-tverskaya.jpg',
            'properties/plans/demo-tverskaya.svg',
            'properties/presentations/demo-tverskaya.pdf',
            'properties/gallery/seed-001.jpg',
            'properties/gallery/seed-002.jpg',
            'properties/gallery/seed-003.jpg',
            'properties/gallery/seed-004.jpg',
            'partners/demo-partner.png',
            'partners/north-line.svg',
            'partners/orbit.svg',
            'partners/forma.svg',
            'partners/vertex.svg',
            'partners/sector.svg',
            'news/demo-cover.jpg',
        ];

        foreach ($files as $publicPath) {
            $target = storage_path('app/public/'.$publicPath);
            $source = database_path('seeders/assets/'.$publicPath);

            if (! is_file($source)) {
                continue;
            }

            $dir = dirname($target);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            if (! is_file($target) || filesize($target) !== filesize($source) || md5_file($target) !== md5_file($source)) {
                copy($source, $target);
            }
        }
    }
}
