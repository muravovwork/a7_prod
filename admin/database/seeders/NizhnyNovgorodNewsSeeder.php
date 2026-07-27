<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;

class NizhnyNovgorodNewsSeeder extends Seeder
{
    public function run(): void
    {
        $creatorId = User::query()->where('email', 'admin@a7.local')->value('id');

        News::query()->whereIn('slug', [
            'novye-ofisy-v-istoricheskom-centre',
            'kak-vybrat-ofis-ryadom-s-metro-gorkovskaya',
            'v-kataloge-poyavilis-sklady-s-logistikoy',
            'chto-proverit-pered-arendoy-skladskogo-pomeshcheniya',
            'ofis-u-nizhegorodskoy-yarmarki-v-kataloge',
            'kak-podgotovit-biznes-k-pereezdu-v-novyy-ofis',
            'sklad-s-ofisom-kogda-eto-vygodno',
        ])->delete();

        foreach ([
            [
                'title' => 'Торговые помещения на Большой Покровской: что важно учесть',
                'slug' => 'torgovye-pomeshcheniya-na-bolshoy-pokrovskoy',
                'excerpt' => 'Первая линия, витрины и поток посетителей — ключевые параметры для бизнеса на главной пешеходной улице города.',
                'body' => '<p>Для торгового помещения важны заметный фасад, понятный вход и возможность оформить витрину. На пешеходной улице также стоит заранее оценить график поставок и условия размещения вывески.</p><p>В подборке есть помещение на Большой Покровской с отдельным входом и витринным остеклением.</p>',
                'cover_path' => 'properties/nn-retail-pokrovskaya.jpg',
                'published_at' => now()->subDays(7),
            ],
            [
                'title' => 'Помещение под кафе на Рождественской',
                'slug' => 'pomeshchenie-pod-kafe-na-rozhdestvenskoy',
                'excerpt' => 'В новом предложении есть отдельный вход, вытяжка и возможность разместить летнюю веранду.',
                'body' => '<p>В исторической части города доступно помещение для кафе или ресторана. Оно подойдёт проектам, которым важны прогулочный маршрут и близость к туристическим локациям.</p><p>Перед заключением договора советуем проверить технические параметры, требования к вентиляции и согласование вывески.</p>',
                'cover_path' => 'properties/nn-cafe-rozhdestvenskaya.jpg',
                'published_at' => now()->subDays(15),
            ],
            [
                'title' => 'Шоурум на проспекте Гагарина: новое предложение',
                'slug' => 'shourum-na-prospekte-gagarina',
                'excerpt' => 'Пространство с панорамными окнами на первой линии подойдёт для магазина, шоурума или медицинского центра.',
                'body' => '<p>В каталог добавлено помещение на проспекте Гагарина площадью 165 м². Панорамные окна и расположение на первой линии делают его заметным для проходящего и автомобильного потока.</p><p>Объект можно рассмотреть под розничный бизнес или выставочное пространство.</p>',
                'cover_path' => 'properties/nn-showroom-gagarina.jpg',
                'published_at' => now()->subDays(23),
            ],
            [
                'title' => 'Коммерческие помещения в жилых кварталах',
                'slug' => 'kommercheskie-pomeshcheniya-v-zhilyh-kvartalah',
                'excerpt' => 'Первый этаж в ЖК может стать удобной точкой для магазина, салона, кофейни или пункта выдачи.',
                'body' => '<p>Помещения в жилых комплексах рассчитаны на ежедневный спрос жителей. Для такого формата особенно важны отдельный вход, понятная навигация и удобный подход с улицы.</p><p>В каталоге есть угловое помещение в ЖК «Цветы», подходящее для сервисного или розничного бизнеса.</p>',
                'cover_path' => 'properties/nn-retail-tsvety.jpg',
                'published_at' => now()->subDays(28),
            ],
            [
                'title' => 'Как оценить торговое помещение перед просмотром',
                'slug' => 'kak-ocenit-kommercheskoe-pomeshchenie-pered-prosmotrom',
                'excerpt' => 'Площадь — не единственный критерий. Собрали вопросы, которые помогут сравнить подходящие варианты.',
                'body' => '<p>Перед просмотром определите обязательные требования: бюджет, нужную мощность, режим доступа, витрину и транспортную доступность.</p><p>На встрече с менеджером уточните состав платежей, срок договора, возможности адаптации пространства и условия размещения рекламы.</p>',
                'cover_path' => 'properties/nn-retail-pokrovskaya.jpg',
                'published_at' => now()->subDays(48),
            ],
        ] as $news) {
            News::query()->updateOrCreate(
                ['slug' => $news['slug']],
                [
                    ...$news,
                    'meta_title' => $news['title'].' — А7',
                    'meta_description' => $news['excerpt'],
                    'created_by' => $creatorId,
                ],
            );
        }
    }
}
