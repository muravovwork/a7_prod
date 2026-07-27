# Backend A7 MVP — документация

Монорепозиторий: общая **PostgreSQL**.  
**Прод/staging (REG.RU): без Redis** — файловый кэш API, HTTP-заголовки, почта синхронно.  
Подробности: [`CACHE.md`](CACHE.md).

| Приложение | Путь | URL (локально) |
|------------|------|----------------|
| Публичный API | `api/` | http://api.a7.local:18080/api |
| Админка | `admin/` | http://admin.a7.local:18080/admin |
| Миграции БД | `admin/database/migrations/` | — |

Symfony **читает** те же таблицы, что создаёт Laravel. Источник схемы — миграции Laravel.

---

## Быстрый старт

```bash
./app.sh up          # nginx, php, postgres, redis*, mailpit, messenger, queue
```

\* Контейнер Redis в Docker — **только для локальной разработки** (опционально). На REG.RU не используется.

Первый раз (миграции + демо-данные):

```bash
docker compose --env-file .env exec php bash -lc "cd /var/www/admin && php artisan migrate --force && php artisan db:seed --force"
docker compose --env-file .env exec php bash -lc "cd /var/www/api && composer install && php bin/console cache:clear"
```

**Демо-вход в админку**

| Роль | Email | Пароль |
|------|-------|--------|
| Администратор | admin@a7.local | password |
| Менеджер | manager@a7.local | password |

---

## Переменные окружения

### Корень (`/.env`) — Docker

См. `.env.example`: порты, `POSTGRES_*`.

### Admin (`admin/.env`)

| Переменная | Назначение |
|------------|------------|
| `DB_*` | PostgreSQL (`DB_HOST=postgres` в Docker) |
| `CACHE_STORE` | **Прод:** `file`. Локально допустим `redis` |
| `QUEUE_CONNECTION` | **Прод:** `sync` или `database`. Локально допустим `redis` |
| `API_CACHE_INVALIDATION_ENABLED` | Вкл. HTTP-инвалидации кэша API (см. `CACHE.md`) |
| `API_CACHE_PURGE_URL` / `API_CACHE_PURGE_TOKEN` | URL и секрет purge-endpoint API (когда включён) |
| `GEOCODER_URL` | URL Nominatim (по умолчанию OpenStreetMap) |

### API (`api/.env`)

| Переменная | Назначение |
|------------|------------|
| `DATABASE_URL` | PostgreSQL (та же БД `a7`) |
| `MESSENGER_TRANSPORT_DSN` | **Прод:** `sync://`. Локально допустим Redis |
| `CORS_ALLOW_ORIGINS` | CSV origins (фронт, админка) |
| `LEAD_NOTIFICATION_EMAILS` | CSV получателей писем по лидам |
| `MAILER_DSN` | SMTP (`smtp://mailpit:1025` локально) |
| `CACHE_PURGE_TOKEN` | Секрет для `POST /api/internal/cache/invalidate` (совпадает с `API_CACHE_PURGE_TOKEN` в админке) |

---

## Публичный API (Symfony 7.4)

Базовый префикс: **`/api`**.

| Метод | Путь | Описание |
|-------|------|----------|
| GET | `/api/health` | БД (и служебные проверки) |
| GET | `/api/properties` | Каталог (фильтры, пагинация, сортировка) |
| GET | `/api/properties/{slug}` | Карточка + `similar` |
| GET | `/api/facets` | Агрегаты фильтров |
| GET | `/api/news` | Список новостей |
| GET | `/api/news/{slug}` | Новость |
| GET | `/api/partners` | Партнёры |
| GET | `/api/pages/{slug}` | about, contacts, privacy |
| GET | `/api/main-page` | Блоки главной + FAB |
| POST | `/api/leads` | Создание обращения |

### Безопасность и устойчивость

- **CORS** — белый список `CORS_ALLOW_ORIGINS`.
- **Rate limit**: чтение API — 60 req/min/IP; `POST /api/leads` — 5 req/min/IP.
- API **stateless** (без сессий).
- Валидация через Symfony Validator (`LeadCreateDto` и др.).

### Кеширование (прод без Redis)

1. **Filesystem** — прикладной кэш ответов/выборок (`ApiCacheService`), TTL ~300 с.
2. **HTTP** — `Cache-Control: public`, `max-age=300` (600 для каталога и main-page), **ETag**, **304**.
3. **Инвалидация** — TTL и/или HTTP purge из Filament (`ApiCacheInvalidator` → внутренний endpoint API).
4. **Изображения / статика** — долгоживущий `Cache-Control` через `.htaccess` на хостинге.

Полный чек-лист AC-10: [`CACHE.md`](CACHE.md).

### Лиды и почта

1. `POST /api/leads` → запись в БД → **201** `{ "data": { "id": 1 } }`.
2. Письмо — **синхронно** на проде (`MESSENGER_TRANSPORT_DSN=sync://`); запись в БД приоритетнее SMTP.
3. Локально допустим async через Redis Messenger + контейнер `a7_prod_messenger`.

### «Похожие» (BR-04)

1. Тот же район + город.  
2. Тот же город.  
3. Радиус 5 → 15 → 30 км по координатам.  
4. Текущий объект исключается; только опубликованные.

---

## Админка (Laravel 11 + Filament 3)

### Роли

| Действие | Администратор | Менеджер |
|----------|---------------|----------|
| Публикация объектов/новостей | ✅ | ❌ (кнопки скрыты) |
| CRUD объекты/новости (черновик) | ✅ | ✅ свои черновики |
| Партнёры, FAB, страницы, пользователи | ✅ | ❌ |
| Обращения (просмотр) | ✅ | ✅ |

### Геокодирование

При сохранении объекта: если есть адрес и нет координат — запрос к Nominatim; результат кешируется **файловым** кэшем Laravel (`CACHE_STORE=file`) на 24 ч.

### Очереди Laravel

На проде — `sync` (или `database` при необходимости).  
Локально контейнер `a7_prod_queue` может использовать Redis — только для dev.

---

## Сущности БД

`users`, `properties`, `property_images`, `news`, `partners`, `fab_settings`, `pages`, `leads`, `main_page_settings` — см. миграцию `2026_06_01_100000_create_domain_schema.php`.

---

## Проверка (acceptance)

```bash
# Health
curl -s http://api.a7.local:18080/api/health | jq

# Каталог
curl -s "http://api.a7.local:18080/api/properties?page=1" | jq

# Facets
curl -s http://api.a7.local:18080/api/facets | jq

# Лид (после rate limit осторожно)
curl -s -X POST http://api.a7.local:18080/api/leads \
  -H 'Content-Type: application/json' \
  -d '{"name":"Test","phone":"+79001234567","email":"t@t.ru","source":"contacts","page_url":"/contacts","consent":true}'
```

Повторный GET с заголовком `If-None-Match` из ответа → **304**.

---

## REG.RU (прод)

- Три PHP-приложения: `api/public`, `admin/public`, статика фронта.
- **PostgreSQL** — услуга хостинга / внешняя БД. **Redis не требуется.**
- Почта: SMTP из панели REG.RU; Messenger `sync://` (воркер не обязателен).
- HTTPS обязателен для админки.
- Секреты только в `.env` на сервере, не в Git.
- Кэш страниц и картинок — см. [`CACHE.md`](CACHE.md). Опционально Заказчик может включить Cloudflare Free перед доменом.

---

## Структура кода

```
api/src/
  Controller/Api/     # HTTP
  Entity/             # Doctrine
  Service/            # бизнес-логика
  Infrastructure/     # Cache, Mail, …
  EventSubscriber/    # HTTP cache, rate limit, errors
  MessageHandler/     # лиды / почта
```
