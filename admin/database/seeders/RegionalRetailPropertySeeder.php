<?php

namespace Database\Seeders;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Database\Seeder;

class RegionalRetailPropertySeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::query()->where('email', 'admin@a7.local')->value('id');
        $properties = $this->properties();

        $mediaPaths = [];
        foreach ($properties as $index => $property) {
            $n = $index + 1;
            $mediaPaths[] = sprintf('properties/plans/seed-%02d.svg', $n);
            $mediaPaths[] = sprintf('properties/presentations/seed-%02d.pdf', $n);
            foreach ($this->galleryPaths($n) as $path) {
                $mediaPaths[] = $path;
            }
        }

        foreach (glob(database_path('seeders/assets/properties/gallery/seed-*.jpg')) ?: [] as $absolute) {
            $mediaPaths[] = 'properties/gallery/'.basename($absolute);
        }

        // Keep a few legacy retail covers available for news covers.
        $mediaPaths = array_merge($mediaPaths, [
            'properties/nn-retail-pokrovskaya.jpg',
            'properties/nn-cafe-rozhdestvenskaya.jpg',
            'properties/nn-retail-tsvety.jpg',
            'properties/nn-showroom-gagarina.jpg',
            'properties/demo-retail-tverskaya.jpg',
        ]);

        $this->seedMedia(array_values(array_unique($mediaPaths)));

        // Drop leftover warehouse/office media from public storage if present.
        foreach (glob(storage_path('app/public/properties/nn-warehouse-*.jpg')) ?: [] as $file) {
            @unlink($file);
        }
        foreach (glob(storage_path('app/public/properties/nn-office-*.jpg')) ?: [] as $file) {
            @unlink($file);
        }

        $removedSlugs = [
            'ofis-lobachevsky-plaza',
            'sklad-kanavinsky-rayon',
            'ofis-ploshchad-gorkogo',
            'ofis-ulica-belinskogo',
            'proizvodstvenno-sklad-sormovo',
            'ofis-nizhegorodskaya-yarmarka',
            'sklad-s-ofisom-komsomolskoe-shosse',
            'ofis-u-kremlya',
        ];

        Property::query()
            ->where(function ($query) use ($removedSlugs): void {
                $query
                    ->whereIn('slug', $removedSlugs)
                    ->orWhere('property_type', '!=', 'retail');
            })
            ->each(function (Property $property): void {
                $property->images()->delete();
                $property->delete();
            });

        $keepSlugs = array_column($properties, 'slug');
        // Remove previous regional demo objects that are no longer in the set,
        // but keep Moscow demo from DemoSeeder.
        Property::query()
            ->where('city', '!=', 'Москва')
            ->whereNotIn('slug', $keepSlugs)
            ->each(function (Property $property): void {
                $property->images()->delete();
                $property->delete();
            });

        foreach ($properties as $index => $property) {
            $n = $index + 1;
            $city = $property['city'];
            $title = $property['title'];
            $rent = (int) $property['rent_monthly'];

            $model = Property::query()->updateOrCreate(
                ['slug' => $property['slug']],
                [
                    'title' => $title,
                    'address_line' => $property['address_line'],
                    'address_full' => $city.', '.$property['address_line'],
                    'city' => $city,
                    'district' => $property['district'],
                    'property_type' => 'retail',
                    'area_m2' => $property['area_m2'],
                    'rent_monthly' => $rent,
                    'rent_terms' => $property['rent_terms'],
                    'description' => $property['description'],
                    'floor_plan_path' => sprintf('properties/plans/seed-%02d.svg', $n),
                    'presentation_path' => sprintf('properties/presentations/seed-%02d.pdf', $n),
                    'characteristics' => $property['characteristics'],
                    'latitude' => $property['latitude'],
                    'longitude' => $property['longitude'],
                    'featured_on_home' => (bool) $property['featured_on_home'],
                    'meta_title' => $title.' — аренда в '.$city,
                    'meta_description' => 'Аренда: '.$title.'. Адрес: '.$city.', '.$property['address_line'].'.',
                    'published_at' => now()->subDays(($index % 20) + 1),
                    'created_by' => $creatorId,
                ],
            );

            $gallery = $this->galleryPaths($n);
            $model->images()->where('sort_order', '>=', count($gallery))->delete();
            $model->images()->whereNotIn('file_path', $gallery)->delete();

            foreach ($gallery as $sortOrder => $filePath) {
                PropertyImage::query()->updateOrCreate(
                    ['property_id' => $model->id, 'sort_order' => $sortOrder],
                    [
                        'file_path' => $filePath,
                        'alt' => $model->title.' — фото '.($sortOrder + 1),
                    ],
                );
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function properties(): array
    {
        return [
            // —— Нижний Новгород (14) ——
            [
                'title' => 'Торговое помещение на Большой Покровской',
                'slug' => 'torgovoe-pomeshchenie-bolshaya-pokrovskaya',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Большая Покровская, 18',
                'district' => 'Нижегородский',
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
                'title' => 'Помещение для кафе на Рождественской',
                'slug' => 'pomeshchenie-kafe-rozhdestvenskaya',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Рождественская, 24',
                'district' => 'Нижегородский',
                'area_m2' => 128,
                'rent_monthly' => 230400,
                'rent_terms' => 'Арендные каникулы обсуждаются.',
                'description' => '<p>Помещение под кафе или ресторан в туристической части города. Отдельный вход, вытяжка и место под летнюю веранду.</p>',
                'characteristics' => ['Этаж' => '1', 'Мощность' => '45 кВт', 'Вытяжка' => 'Есть'],
                'latitude' => 56.3281540,
                'longitude' => 43.9947510,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Торговая площадь в ЖК «Цветы»',
                'slug' => 'torgovaya-ploshchad-zhk-tsvety',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Академика Сахарова, 113',
                'district' => 'Советский',
                'area_m2' => 76,
                'rent_monthly' => 106400,
                'rent_terms' => 'Коммунальные услуги оплачиваются отдельно.',
                'description' => '<p>Угловое помещение на первом этаже жилого комплекса. Подходит для магазина, салона или пункта выдачи.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Потолки' => '3,4 м'],
                'latitude' => 56.2822910,
                'longitude' => 44.0683680,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Шоурум на проспекте Гагарина',
                'slug' => 'shourum-prospekt-gagarina',
                'city' => 'Нижний Новгород',
                'address_line' => 'проспект Гагарина, 60',
                'district' => 'Советский',
                'area_m2' => 165,
                'rent_monthly' => 247500,
                'rent_terms' => 'Эксплуатация включена в ставку.',
                'description' => '<p>Просторное помещение с панорамными окнами на первой линии. Подходит под шоурум, магазин или медцентр.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Мощность' => '30 кВт'],
                'latitude' => 56.2819720,
                'longitude' => 43.9779310,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл у метро «Горьковская»',
                'slug' => 'riteyl-u-metro-gorkovskaya',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Максима Горького, 117',
                'district' => 'Нижегородский',
                'area_m2' => 112,
                'rent_monthly' => 268800,
                'rent_terms' => 'Договор от 11 месяцев.',
                'description' => '<p>Помещение у выхода из метро с устойчивым пешеходным потоком. Витрины на улицу, отдельный вход.</p>',
                'characteristics' => ['Этаж' => '1', 'Метро' => 'Горьковская', 'Витрина' => 'Есть'],
                'latitude' => 56.3134800,
                'longitude' => 44.0012100,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Магазин на улице Белинского',
                'slug' => 'magazin-ulica-belinskogo',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Белинского, 32',
                'district' => 'Нижегородский',
                'area_m2' => 68,
                'rent_monthly' => 136000,
                'rent_terms' => 'Залог — 1 месяц.',
                'description' => '<p>Компактное торговое помещение на оживлённой улице. Подходит для бутика, аптеки или сервиса.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Санузел' => 'Есть'],
                'latitude' => 56.3148200,
                'longitude' => 44.0215600,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговый угол на Варварской',
                'slug' => 'torgovyy-ugol-na-varvarskoy',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Варварская, 7',
                'district' => 'Нижегородский',
                'area_m2' => 86,
                'rent_monthly' => 189200,
                'rent_terms' => 'Возможна индексация раз в год.',
                'description' => '<p>Угловое помещение с двумя витринами. Хорошая заметность для розницы и общепита формата take-away.</p>',
                'characteristics' => ['Этаж' => '1', 'Угловое' => 'Да', 'Витрина' => '2 стороны'],
                'latitude' => 56.3254100,
                'longitude' => 44.0078900,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Помещение в Канавинском районе',
                'slug' => 'pomeshchenie-kanavinskiy-rayon',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Советская, 12',
                'district' => 'Канавинский',
                'area_m2' => 140,
                'rent_monthly' => 168000,
                'rent_terms' => 'Коммуналка по счётчикам.',
                'description' => '<p>Просторный зал рядом с транспортным узлом. Подходит для супермаркета у дома или шоурума техники.</p>',
                'characteristics' => ['Этаж' => '1', 'Мощность' => '40 кВт', 'Парковка' => 'Есть'],
                'latitude' => 56.3221100,
                'longitude' => 43.9356700,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл на Мещерском бульваре',
                'slug' => 'riteyl-na-meshcherskom-bulvare',
                'city' => 'Нижний Новгород',
                'address_line' => 'Мещерский бульвар, 5',
                'district' => 'Канавинский',
                'area_m2' => 98,
                'rent_monthly' => 147000,
                'rent_terms' => 'Аренда от 1 года.',
                'description' => '<p>Помещение в новой застройке с растущим жилым фондом. Удобно для продуктов, кофейни или сервиса.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Потолки' => '3,5 м'],
                'latitude' => 56.3356200,
                'longitude' => 43.9581400,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговая точка у Ярмарки',
                'slug' => 'torgovaya-tochka-u-yarmarki',
                'city' => 'Нижний Новгород',
                'address_line' => 'пл. Ленина, 2',
                'district' => 'Канавинский',
                'area_m2' => 120,
                'rent_monthly' => 216000,
                'rent_terms' => 'Эксплуатация включена.',
                'description' => '<p>Помещение рядом с Нижегородской ярмаркой и деловым кластером. Высокий дневной трафик.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Витрина' => 'Есть'],
                'latitude' => 56.3289000,
                'longitude' => 43.9612000,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Магазин в Автозаводском районе',
                'slug' => 'magazin-v-avtozavodskom-rayone',
                'city' => 'Нижний Новгород',
                'address_line' => 'проспект Ленина, 89',
                'district' => 'Автозаводский',
                'area_m2' => 155,
                'rent_monthly' => 155000,
                'rent_terms' => 'Залог обсуждается.',
                'description' => '<p>Большая площадь на первой линии проспекта. Подходит под продукты, зоомагазин или магазин товаров для дома.</p>',
                'characteristics' => ['Этаж' => '1', 'Парковка' => 'Есть', 'Мощность' => '35 кВт'],
                'latitude' => 56.2436100,
                'longitude' => 43.8701500,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Помещение на улице Коминтерна',
                'slug' => 'pomeshchenie-ulica-kominterna',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Коминтерна, 168',
                'district' => 'Сормовский',
                'area_m2' => 82,
                'rent_monthly' => 98400,
                'rent_terms' => 'Коммунальные отдельно.',
                'description' => '<p>Торговое помещение в плотной жилой застройке Сормова. Стабильный локальный спрос.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Санузел' => 'Есть'],
                'latitude' => 56.3401800,
                'longitude' => 43.8709200,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл у площади Горького',
                'slug' => 'riteyl-u-ploshchadi-gorkogo',
                'city' => 'Нижний Новгород',
                'address_line' => 'пл. Горького, 4',
                'district' => 'Нижегородский',
                'area_m2' => 105,
                'rent_monthly' => 252000,
                'rent_terms' => 'Договор от 3 лет предпочтителен.',
                'description' => '<p>Локация в центре с сильным трафиком. Подходит для брендовой розницы и кафе.</p>',
                'characteristics' => ['Этаж' => '1', 'Витрина' => 'Есть', 'Первая линия' => 'Да'],
                'latitude' => 56.3130500,
                'longitude' => 44.0074300,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговый блок в ЖК «Окский берег»',
                'slug' => 'torgovyy-blok-zhk-okskiy-bereg',
                'city' => 'Нижний Новгород',
                'address_line' => 'ул. Керченская, 16',
                'district' => 'Советский',
                'area_m2' => 71,
                'rent_monthly' => 99400,
                'rent_terms' => 'Арендные каникулы до 1 месяца.',
                'description' => '<p>Помещение на первом этаже нового ЖК. Форматы: ПВЗ, салон красоты, мини-маркет.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Потолки' => '3,3 м'],
                'latitude' => 56.2687400,
                'longitude' => 44.0456100,
                'featured_on_home' => false,
            ],

            // —— Чебоксары (10) ——
            [
                'title' => 'Торговое помещение на Красной площади',
                'slug' => 'torgovoe-pomeshchenie-krasnaya-ploshchad-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'Красная площадь, 3',
                'district' => 'Центр',
                'area_m2' => 110,
                'rent_monthly' => 198000,
                'rent_terms' => 'Эксплуатация включена.',
                'description' => '<p>Витринное помещение в центре Чебоксар. Высокий пешеходный трафик и узнаваемая локация.</p>',
                'characteristics' => ['Этаж' => '1', 'Витрина' => 'Есть', 'Вход' => 'Отдельный'],
                'latitude' => 56.1462100,
                'longitude' => 47.2478500,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Магазин на проспекте Ленина',
                'slug' => 'magazin-prospekt-lenina-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'проспект Ленина, 21',
                'district' => 'Калининский',
                'area_m2' => 95,
                'rent_monthly' => 152000,
                'rent_terms' => 'Залог — 1 месяц.',
                'description' => '<p>Первая линия проспекта Ленина. Подходит для fashion, электроники или салона услуг.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Мощность' => '25 кВт'],
                'latitude' => 56.1398400,
                'longitude' => 47.2471200,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Помещение под кафе на улице Карла Маркса',
                'slug' => 'pomeshchenie-kafe-karla-marksa-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Карла Маркса, 52',
                'district' => 'Центр',
                'area_m2' => 132,
                'rent_monthly' => 184800,
                'rent_terms' => 'Возможны каникулы на ремонт.',
                'description' => '<p>Помещение с вытяжкой и большим остеклением. Формат кафе, пекарни или casual dining.</p>',
                'characteristics' => ['Этаж' => '1', 'Вытяжка' => 'Есть', 'Мощность' => '40 кВт'],
                'latitude' => 56.1435600,
                'longitude' => 47.2513400,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл в Новочебоксарске у дома',
                'slug' => 'riteyl-u-doma-novocheboksarsk',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Советская, 44',
                'district' => 'Ленинский',
                'area_m2' => 64,
                'rent_monthly' => 76800,
                'rent_terms' => 'Коммуналка по счётчикам.',
                'description' => '<p>Небольшое помещение в жилом квартале. Идеально для ПВЗ, аптеки или мини-маркета.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Санузел' => 'Есть'],
                'latitude' => 56.1124500,
                'longitude' => 47.2641800,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговая площадь у ТЦ «Каскад»',
                'slug' => 'torgovaya-ploshchad-u-tc-kaskad',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Калинина, 74',
                'district' => 'Калининский',
                'area_m2' => 148,
                'rent_monthly' => 177600,
                'rent_terms' => 'Договор от 12 месяцев.',
                'description' => '<p>Просторный зал рядом с торговым кластером. Есть место для вывески и парковки клиентов.</p>',
                'characteristics' => ['Этаж' => '1', 'Парковка' => 'Есть', 'Потолки' => '3,6 м'],
                'latitude' => 56.1289700,
                'longitude' => 47.2684100,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Шоурум на улице Гагарина',
                'slug' => 'shourum-ulica-gagarina-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Гагарина, 19',
                'district' => 'Московский',
                'area_m2' => 170,
                'rent_monthly' => 204000,
                'rent_terms' => 'Эксплуатация включена.',
                'description' => '<p>Светлый шоурум с панорамными окнами. Подходит под мебель, автотовары или медицинский центр.</p>',
                'characteristics' => ['Этаж' => '1', 'Панорамные окна' => 'Да', 'Мощность' => '32 кВт'],
                'latitude' => 56.1356200,
                'longitude' => 47.2367500,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Магазин на улице Энтузиастов',
                'slug' => 'magazin-ulica-entuziastov-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Энтузиастов, 30',
                'district' => 'Московский',
                'area_m2' => 78,
                'rent_monthly' => 93600,
                'rent_terms' => 'Залог — 1 месяц.',
                'description' => '<p>Локальный ритейл в районе с плотной застройкой. Стабильный трафик жителей.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Витрина' => 'Есть'],
                'latitude' => 56.1213800,
                'longitude' => 47.2296400,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Помещение на улице Университетской',
                'slug' => 'pomeshchenie-ulica-universitetskaya-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Университетская, 8',
                'district' => 'Калининский',
                'area_m2' => 88,
                'rent_monthly' => 114400,
                'rent_terms' => 'Возможна субаренда части площади.',
                'description' => '<p>Рядом с вузами и общежитиями. Хорошо для кофейни, канцтоваров или сервиса.</p>',
                'characteristics' => ['Этаж' => '1', 'Мощность' => '20 кВт', 'Санузел' => 'Есть'],
                'latitude' => 56.1332100,
                'longitude' => 47.2745600,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговый угол на улице Ярославской',
                'slug' => 'torgovyy-ugol-yaroslavskaya-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'ул. Ярославская, 27',
                'district' => 'Ленинский',
                'area_m2' => 102,
                'rent_monthly' => 132600,
                'rent_terms' => 'Коммуналка отдельно.',
                'description' => '<p>Угловое помещение с двумя фасадами. Заметная точка для розницы и услуг.</p>',
                'characteristics' => ['Этаж' => '1', 'Угловое' => 'Да', 'Витрина' => '2 стороны'],
                'latitude' => 56.1487200,
                'longitude' => 47.2610900,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл у набережной',
                'slug' => 'riteyl-u-naberezhnoy-cheboksary',
                'city' => 'Чебоксары',
                'address_line' => 'бульвар Купца Ефремова, 1',
                'district' => 'Центр',
                'area_m2' => 90,
                'rent_monthly' => 162000,
                'rent_terms' => 'Договор от 2 лет.',
                'description' => '<p>Помещение у прогулочной зоны. Подходит для кафе, сувениров и lifestyle-ритейла.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Витрина' => 'Есть'],
                'latitude' => 56.1449800,
                'longitude' => 47.2423100,
                'featured_on_home' => false,
            ],

            // —— Кстово (6) ——
            [
                'title' => 'Торговое помещение на площади Ленина',
                'slug' => 'torgovoe-pomeshchenie-ploshchad-lenina-kstovo',
                'city' => 'Кстово',
                'address_line' => 'пл. Ленина, 5',
                'district' => 'Центр',
                'area_m2' => 120,
                'rent_monthly' => 108000,
                'rent_terms' => 'Эксплуатация включена.',
                'description' => '<p>Центральная локация Кстово с устойчивым потоком. Подходит для супермаркета у дома или аптеки.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Парковка' => 'Есть'],
                'latitude' => 56.1514200,
                'longitude' => 44.1956300,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Магазин на улице 40 лет Октября',
                'slug' => 'magazin-40-let-oktyabrya-kstovo',
                'city' => 'Кстово',
                'address_line' => 'ул. 40 лет Октября, 18',
                'district' => 'Центр',
                'area_m2' => 84,
                'rent_monthly' => 75600,
                'rent_terms' => 'Залог — 1 месяц.',
                'description' => '<p>Помещение в деловой и торговой части города. Удобно для розницы и бытовых услуг.</p>',
                'characteristics' => ['Этаж' => '1', 'Витрина' => 'Есть', 'Санузел' => 'Есть'],
                'latitude' => 56.1487600,
                'longitude' => 44.1912400,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Ритейл на проспекте Победы',
                'slug' => 'riteyl-prospekt-pobedy-kstovo',
                'city' => 'Кстово',
                'address_line' => 'проспект Победы, 11',
                'district' => 'Центр',
                'area_m2' => 150,
                'rent_monthly' => 120000,
                'rent_terms' => 'Коммуналка по счётчикам.',
                'description' => '<p>Большая площадь на первой линии. Под формат продуктов, зоотоваров или магазина стройматериалов.</p>',
                'characteristics' => ['Этаж' => '1', 'Первая линия' => 'Да', 'Мощность' => '35 кВт'],
                'latitude' => 56.1551800,
                'longitude' => 44.1988700,
                'featured_on_home' => true,
            ],
            [
                'title' => 'Помещение под кафе на улице Магистральной',
                'slug' => 'pomeshchenie-kafe-magistralnaya-kstovo',
                'city' => 'Кстово',
                'address_line' => 'ул. Магистральная, 3',
                'district' => 'Южный',
                'area_m2' => 96,
                'rent_monthly' => 86400,
                'rent_terms' => 'Возможны арендные каникулы.',
                'description' => '<p>Помещение у дороги с парковкой. Подходит для кафе, пекарни или автосервисной стойки заказов.</p>',
                'characteristics' => ['Этаж' => '1', 'Парковка' => 'Есть', 'Вытяжка' => 'Есть'],
                'latitude' => 56.1423500,
                'longitude' => 44.1825600,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Торговая точка в микрорайоне Южный',
                'slug' => 'torgovaya-tochka-mikrorayon-yuzhnyy-kstovo',
                'city' => 'Кстово',
                'address_line' => 'ул. Зелёная, 9',
                'district' => 'Южный',
                'area_m2' => 62,
                'rent_monthly' => 55800,
                'rent_terms' => 'Договор от 11 месяцев.',
                'description' => '<p>Небольшой формат в жилом микрорайоне. ПВЗ, продукты у дома, салон красоты.</p>',
                'characteristics' => ['Этаж' => '1', 'Вход' => 'Отдельный', 'Потолки' => '3,2 м'],
                'latitude' => 56.1399200,
                'longitude' => 44.2041100,
                'featured_on_home' => false,
            ],
            [
                'title' => 'Шоурум на улице Талалушкина',
                'slug' => 'shourum-ulica-talalushkina-kstovo',
                'city' => 'Кстово',
                'address_line' => 'ул. Талалушкина, 7',
                'district' => 'Центр',
                'area_m2' => 175,
                'rent_monthly' => 140000,
                'rent_terms' => 'Эксплуатация включена.',
                'description' => '<p>Просторный светлый зал для шоурума или сетевого ритейла. Удобный подъезд и место под вывеску.</p>',
                'characteristics' => ['Этаж' => '1', 'Панорамные окна' => 'Да', 'Парковка' => 'Есть'],
                'latitude' => 56.1536400,
                'longitude' => 44.1893500,
                'featured_on_home' => false,
            ],
        ];
    }

    /**
     * 3–5 фото торгового помещения на объект.
     *
     * @return list<string>
     */
    private function galleryPaths(int $propertyIndex): array
    {
        $count = 3 + (($propertyIndex - 1) % 3); // 3, 4 или 5
        $start = (($propertyIndex - 1) * 5) % 150;
        $paths = [];

        for ($i = 0; $i < $count; $i++) {
            $n = (($start + $i) % 150) + 1;
            $paths[] = sprintf('properties/gallery/seed-%03d.jpg', $n);
        }

        return $paths;
    }

    /**
     * @param list<string> $paths
     */
    private function seedMedia(array $paths): void
    {
        foreach ($paths as $path) {
            $source = database_path('seeders/assets/'.$path);
            $target = storage_path('app/public/'.$path);

            if (! is_file($source)) {
                continue;
            }

            $directory = dirname($target);
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            if (! is_file($target) || filesize($target) !== filesize($source) || md5_file($target) !== md5_file($source)) {
                copy($source, $target);
            }
        }
    }
}
