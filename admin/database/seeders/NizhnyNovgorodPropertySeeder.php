<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Database\Seeder;

class NizhnyNovgorodPropertySeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::query()->where('email', 'admin@a7.local')->value('id');
        $images = [
            'ofis-lobachevsky-plaza' => 'properties/nn-office-plaza.jpg',
            'torgovoe-pomeshchenie-bolshaya-pokrovskaya' => 'properties/nn-retail-pokrovskaya.jpg',
            'sklad-kanavinsky-rayon' => 'properties/nn-warehouse-kanavino.jpg',
            'ofis-ploshchad-gorkogo' => 'properties/nn-office-gorkogo.jpg',
            'pomeshchenie-kafe-rozhdestvenskaya' => 'properties/nn-cafe-rozhdestvenskaya.jpg',
            'ofis-ulica-belinskogo' => 'properties/nn-office-belinskogo.jpg',
            'proizvodstvenno-sklad-sormovo' => 'properties/nn-warehouse-sormovo.jpg',
            'torgovaya-ploshchad-zhk-tsvety' => 'properties/nn-retail-tsvety.jpg',
            'ofis-nizhegorodskaya-yarmarka' => 'properties/nn-office-yarmarka.jpg',
            'sklad-s-ofisom-komsomolskoe-shosse' => 'properties/nn-warehouse-komsomolskoe.jpg',
            'shourum-prospekt-gagarina' => 'properties/nn-showroom-gagarina.jpg',
            'ofis-u-kremlya' => 'properties/nn-office-kremlin.jpg',
        ];

        $this->seedMedia($images);

        foreach ([
            [
                'title' => 'Офис в БЦ «Лобачевский Plaza»',
                'slug' => 'ofis-lobachevsky-plaza',
                'address_line' => 'ул. Алексеевская, 10/16',
                'district' => 'Нижегородский',
                'property_type' => 'office',
                'area_m2' => 186,
                'rent_monthly' => 372000,
                'rent_terms' => 'Коммунальные платежи включены, отдельная оплата интернета.',
                'description' => '<p>Представительский офис в историческом центре Нижнего Новгорода. Планировка включает open space, две переговорные и кухню.</p>',
                'characteristics' => ['Этаж' => '5', 'Планировка' => 'Смешанная', 'Парковка' => 'Подземная'],
                'latitude' => 56.3259750,
                'longitude' => 44.0039860,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Торговое помещение на Большой Покровской',
                'slug' => 'torgovoe-pomeshchenie-bolshaya-pokrovskaya',
                'address_line' => 'ул. Большая Покровская, 18',
                'district' => 'Нижегородский',
                'property_type' => 'retail',
                'area_m2' => 94,
                'rent_monthly' => 280000,
                'rent_terms' => 'Эксплуатационные расходы включены.',
                'description' => '<p>Первый этаж на главной пешеходной улице города. Витринное остекление, отдельный вход и высокий пешеходный трафик.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Витрина' => 'Есть'],
                'latitude' => 56.3231250,
                'longitude' => 44.0023240,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Складской блок в Канавинском районе',
                'slug' => 'sklad-kanavinsky-rayon',
                'address_line' => 'Московское шоссе, 83А',
                'district' => 'Канавинский',
                'property_type' => 'warehouse',
                'area_m2' => 720,
                'rent_monthly' => 432000,
                'rent_terms' => 'НДС и коммунальные платежи оплачиваются отдельно.',
                'description' => '<p>Тёплый склад с зоной разгрузки и удобным выездом на Московское шоссе. Подходит для дистрибуции и интернет-магазина.</p>',
                'characteristics' => ['Высота потолков' => '7 м', 'Ворота' => '2', 'Отопление' => 'Центральное'],
                'latitude' => 56.3170570,
                'longitude' => 43.9352400,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Офис у площади Горького',
                'slug' => 'ofis-ploshchad-gorkogo',
                'address_line' => 'ул. Максима Горького, 117',
                'district' => 'Нижегородский',
                'property_type' => 'office',
                'area_m2' => 138,
                'rent_monthly' => 248400,
                'rent_terms' => 'В ставку включены эксплуатационные расходы.',
                'description' => '<p>Офис с готовой отделкой в деловом квартале у метро «Горьковская». Круглосуточный доступ и охрана здания.</p>',
                'characteristics' => ['Этаж' => '4', 'Метро' => 'Горьковская, 4 минуты', 'Доступ' => '24/7'],
                'latitude' => 56.3124990,
                'longitude' => 43.9914890,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Помещение для кафе на Рождественской',
                'slug' => 'pomeshchenie-kafe-rozhdestvenskaya',
                'address_line' => 'ул. Рождественская, 24',
                'district' => 'Нижегородский',
                'property_type' => 'retail',
                'area_m2' => 128,
                'rent_monthly' => 230400,
                'rent_terms' => 'Арендные каникулы обсуждаются.',
                'description' => '<p>Помещение под кафе или ресторан в туристической части города. Предусмотрены отдельный вход, вытяжка и место под летнюю веранду.</p>',
                'characteristics' => ['Этаж' => '1', 'Мощность' => '45 кВт', 'Вытяжка' => 'Есть'],
                'latitude' => 56.3281540,
                'longitude' => 43.9947510,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Офис на улице Белинского',
                'slug' => 'ofis-ulica-belinskogo',
                'address_line' => 'ул. Белинского, 61',
                'district' => 'Советский',
                'property_type' => 'office',
                'area_m2' => 262,
                'rent_monthly' => 393000,
                'rent_terms' => 'Коммунальные расходы по счётчикам.',
                'description' => '<p>Просторный офис для команды до 35 сотрудников. Рядом торговый центр, кафе и остановки общественного транспорта.</p>',
                'characteristics' => ['Этаж' => '6', 'Кабинеты' => '6', 'Лифт' => '2 пассажирских'],
                'latitude' => 56.3099930,
                'longitude' => 44.0194770,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Производственно-складское помещение в Сормове',
                'slug' => 'proizvodstvenno-sklad-sormovo',
                'address_line' => 'ул. Федосеенко, 64',
                'district' => 'Сормовский',
                'property_type' => 'warehouse',
                'area_m2' => 1150,
                'rent_monthly' => 575000,
                'rent_terms' => 'Возможна аренда с офисным блоком.',
                'description' => '<p>Производственно-складской корпус с кран-балкой, собственными воротами и площадкой для маневрирования грузового транспорта.</p>',
                'characteristics' => ['Высота потолков' => '9 м', 'Электроснабжение' => '150 кВт', 'Кран-балка' => 'Есть'],
                'latitude' => 56.3577170,
                'longitude' => 43.8783700,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговая площадь в ЖК «Цветы»',
                'slug' => 'torgovaya-ploshchad-zhk-tsvety',
                'address_line' => 'ул. Академика Сахарова, 113',
                'district' => 'Советский',
                'property_type' => 'retail',
                'area_m2' => 76,
                'rent_monthly' => 106400,
                'rent_terms' => 'Отдельно оплачиваются коммунальные услуги.',
                'description' => '<p>Угловое помещение на первом этаже жилого комплекса. Подходит для магазина, салона услуг или пункта выдачи заказов.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Потолки' => '3,4 м'],
                'latitude' => 56.2822910,
                'longitude' => 44.0683680,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Офис в районе Нижегородской ярмарки',
                'slug' => 'ofis-nizhegorodskaya-yarmarka',
                'address_line' => 'ул. Совнаркомовская, 13',
                'district' => 'Канавинский',
                'property_type' => 'office',
                'area_m2' => 204,
                'rent_monthly' => 306000,
                'rent_terms' => 'В стоимость включена уборка общих зон.',
                'description' => '<p>Современный офис рядом с Нижегородской ярмаркой и Стрелкой. Помещение готово к въезду, есть серверная и ресепшен.</p>',
                'characteristics' => ['Этаж' => '3', 'Планировка' => 'Кабинетная', 'Парковка' => 'Наземная'],
                'latitude' => 56.3268560,
                'longitude' => 43.9596640,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Склад с офисом на Комсомольском шоссе',
                'slug' => 'sklad-s-ofisom-komsomolskoe-shosse',
                'address_line' => 'Комсомольское шоссе, 3',
                'district' => 'Ленинский',
                'property_type' => 'warehouse',
                'area_m2' => 430,
                'rent_monthly' => 258000,
                'rent_terms' => 'Возможна долгосрочная аренда.',
                'description' => '<p>Складской блок с офисной частью и пандусом. Быстрый выезд к проспекту Ленина и Московскому шоссе.</p>',
                'characteristics' => ['Высота потолков' => '6 м', 'Пандус' => 'Есть', 'Офис' => '55 м²'],
                'latitude' => 56.2970960,
                'longitude' => 43.9380900,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Шоурум на проспекте Гагарина',
                'slug' => 'shourum-prospekt-gagarina',
                'address_line' => 'проспект Гагарина, 60',
                'district' => 'Советский',
                'property_type' => 'retail',
                'area_m2' => 165,
                'rent_monthly' => 247500,
                'rent_terms' => 'Эксплуатационные расходы включены в ставку.',
                'description' => '<p>Просторное помещение с панорамными окнами на первой линии проспекта Гагарина. Подходит под шоурум, магазин или медицинский центр.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Мощность' => '30 кВт'],
                'latitude' => 56.2819720,
                'longitude' => 43.9779310,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Офис у Кремля',
                'slug' => 'ofis-u-kremlya',
                'address_line' => 'ул. Минина, 10В',
                'district' => 'Нижегородский',
                'property_type' => 'office',
                'area_m2' => 88,
                'rent_monthly' => 176000,
                'rent_terms' => 'Коммунальные платежи включены.',
                'description' => '<p>Компактный офис в тихом деловом квартале рядом с Кремлём и Верхне-Волжской набережной. Подходит для юридической или консалтинговой компании.</p>',
                'characteristics' => ['Этаж' => '2', 'Планировка' => 'Open space', 'Кондиционирование' => 'Есть'],
                'latitude' => 56.3301600,
                'longitude' => 44.0195590,
                'featured_on_home' => true,
            ],
        ] as $property) {
            $title = $property['title'];

            $model = Property::query()->updateOrCreate(
                ['slug' => $property['slug']],
                [
                    ...$property,
                    'address_full' => 'Нижний Новгород, '.$property['address_line'],
                    'city' => 'Нижний Новгород',
                    'meta_title' => $title.' — аренда в Нижнем Новгороде',
                    'meta_description' => 'Аренда: '.$title.'. Адрес: Нижний Новгород, '.$property['address_line'].'.',
                    'published_at' => now(),
                    'created_by' => $creatorId,
                ],
            );

            PropertyImage::query()->updateOrCreate(
                ['property_id' => $model->id, 'sort_order' => 0],
                [
                    'file_path' => $images[$model->slug],
                    'alt' => $model->title,
                ],
            );
        }
    }

    /**
     * @param array<string, string> $images
     */
    private function seedMedia(array $images): void
    {
        foreach ($images as $path) {
            $source = database_path('seeders/assets/'.$path);
            $target = storage_path('app/public/'.$path);

            if (! is_file($source) || is_file($target)) {
                continue;
            }

            $directory = dirname($target);
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            copy($source, $target);
        }
    }
}
