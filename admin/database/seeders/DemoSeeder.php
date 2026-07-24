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
            ['slug' => 'ofis-na-tverskoy'],
            [
                'title' => 'Офис на Тверской',
                'address_line' => 'ул. Тверская, 12',
                'address_full' => 'Москва, ул. Тверская, 12',
                'city' => 'Москва',
                'district' => 'Центральный',
                'property_type' => 'office',
                'area_m2' => 120,
                'rent_monthly' => 350000,
                'rent_terms' => 'Коммунальные включены',
                'description' => '<p>Светлый офис в центре города.</p>',
                'characteristics' => [
                    'Этаж' => '5',
                    'Вход' => 'Отдельный',
                ],
                'latitude' => 55.757813,
                'longitude' => 37.614446,
                'featured_on_home' => true,
                'meta_title' => 'Офис на Тверской — аренда',
                'meta_description' => 'Аренда офиса 120 м² в центре Москвы',
                'published_at' => now()->subDay(),
                'created_by' => $admin->id,
            ]
        );

        PropertyImage::query()->updateOrCreate(
            ['property_id' => $propertyPublished->id, 'sort_order' => 0],
            [
                'file_path' => 'properties/demo-office-1.jpg',
                'alt' => 'Офис на Тверской',
            ]
        );

        Property::query()->updateOrCreate(
            ['slug' => 'sklad-v-marino'],
            [
                'title' => 'Склад в Марьино',
                'address_line' => 'ул. Люблинская, 100',
                'address_full' => 'Москва, ул. Люблинская, 100',
                'city' => 'Москва',
                'district' => 'Марьино',
                'property_type' => 'warehouse',
                'area_m2' => 500,
                'rent_monthly' => 450000,
                'description' => '<p>Складской комплекс с удобным подъездом.</p>',
                'characteristics' => [
                    'Высота потолков' => '8 м',
                ],
                'featured_on_home' => false,
                'published_at' => null,
                'created_by' => $admin->id,
            ]
        );

        News::query()->updateOrCreate(
            ['slug' => 'otkrytie-novogo-ofisa'],
            [
                'title' => 'Открытие нового офиса',
                'excerpt' => 'Расширяем портфель объектов в центре.',
                'body' => '<p>Мы рады сообщить о новом объекте в каталоге.</p>',
                'cover_path' => 'news/demo-cover.jpg',
                'published_at' => now()->subDays(2),
                'meta_title' => 'Открытие нового офиса',
                'created_by' => $admin->id,
            ]
        );

        Partner::query()->updateOrCreate(
            ['name' => 'Демо Партнёр'],
            [
                'logo_path' => 'partners/demo-partner.png',
                'url' => 'https://example.com',
                'sort_order' => 1,
                'is_published' => true,
            ]
        );

        foreach ([
            'about' => ['title' => 'О компании', 'content' => '<p>Мы занимаемся арендой коммерческой недвижимости.</p>'],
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
                'name' => 'Анна Иванова',
                'subtitle' => 'Консультант по аренде',
                'is_visible' => true,
            ]
        );

        MainPageSetting::query()->updateOrCreate(
            ['id' => MainPageSetting::SINGLETON_ID],
            [
                'hero_title' => 'Коммерческая недвижимость в аренду',
                'hero_subtitle' => 'Офисы, склады и торговые площади в Москве',
                'advantages' => [
                    ['title' => 'Проверенные объекты', 'text' => 'Только актуальные предложения'],
                    ['title' => 'Сопровождение сделки', 'text' => 'Помощь на всех этапах'],
                    ['title' => 'Подбор под задачу', 'text' => 'Учитываем локацию, метраж и требования бизнеса'],
                ],
            ]
        );
    }

    private function seedDemoMedia(): void
    {
        $files = [
            'properties/demo-office-1.jpg' => 'properties/demo-office-1.jpg',
            'partners/demo-partner.png' => 'partners/demo-partner.png',
            'news/demo-cover.jpg' => 'news/demo-cover.jpg',
        ];

        foreach ($files as $publicPath => $assetPath) {
            $target = storage_path('app/public/'.$publicPath);
            if (is_file($target)) {
                continue;
            }

            $source = database_path('seeders/assets/'.$assetPath);
            if (! is_file($source)) {
                continue;
            }

            $dir = dirname($target);
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            copy($source, $target);
        }
    }
}
