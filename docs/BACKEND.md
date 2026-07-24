# Backend A7 MVP — документация

Монорепозиторий: общая **PostgreSQL**, кеш и очереди в **Redis**.

| Приложение | Путь | URL (локально) |
|------------|------|----------------|
| Публичный API | `api/` | http://api.a7.local:18080/api |
| Админка | `admin/` | http://admin.a7.local:18080/admin |
| Миграции БД | `admin/database/migrations/` | — |

Symfony **читает** те же таблицы, что создаёт Laravel. Источник схемы — миграции Laravel.

---

## Быстрый старт

```bash
./app.sh up          # nginx, php, postgres, redis, mailpit, messenger, queue
```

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
| `REDIS_HOST` | `redis` в Docker |
| `QUEUE_CONNECTION` | `redis` |
| `CACHE_STORE` | `redis` |
| `LEAD_NOTIFICATION_EMAILS` | CSV e-mail для лидов (дублирует Symfony) |
| `GEOCODER_URL` | URL Nominatim (по умолчанию OpenStreetMap) |

### API (`api/.env`)

| Переменная | Назначение |
|------------|------------|
| `DATABASE_URL` | PostgreSQL (та же БД `a7`) |
| `REDIS_URL` | `redis://redis:6379` |
| `MESSENGER_TRANSPORT_DSN` | `redis://redis:6379/messages` |
| `CORS_ALLOW_ORIGINS` | CSV origins (фронт, админка) |
| `LEAD_NOTIFICATION_EMAILS` | CSV получателей писем по лидам |
| `MAILER_DSN` | SMTP (`smtp://mailpit:1025` локально) |

---

## Публичный API (Symfony 7.4)

Базовый префикс: **`/api`**.

| Метод | Путь | Описание |
|-------|------|----------|
| GET | `/api/health` | БД, Redis, очередь |
| GET | `/api/properties` | Каталог (фильтры, пагинация, сортировка) |
| GET | `/api/properties/{slug}` | Карточка + `similar` |
| GET | `/api/facets` | Агрегаты фильтров |
| GET | `/api/news` | Список новостей |
| GET | `/api/news/{slug}` | Новость |
| GET | `/api/partners` | Партнёры |
| GET | `/api/pages/{slug}` | about, contacts, privacy |
| GET | `/api/main-page` | Главная (hero, подборка, партнёры, FAB, преимущества) |
| POST | `/api/leads` | Создание лида |

### Формат ответа

Успех:

```json
{ "data": { ... }, "meta": { "page": 1, "per_page": 12, "total": 42 } }
```

Ошибка:

```json
{ "error": "Сообщение", "errors": { "field": ["..."] } }
```

### Безопасность

- **CORS** — белый список `CORS_ALLOW_ORIGINS`.
- **Rate limit**: чтение API — 60 req/min/IP; `POST /api/leads` — 5 req/min/IP.
- API **stateless** (без сессий).
- Валидация через Symfony Validator (`LeadCreateDto` и др.).

### Кеширование

1. **Redis** (`a7:*`) — результаты сервисов/репозиториев, TTL 300 с (каталог/facets/карточки).
2. **HTTP** — `Cache-Control: public`, `max-age=300` (600 для каталога и main-page), **ETag**, поддержка **304** при `If-None-Match`.
3. **Инвалидация** — при CRUD в Filament (`ApiCacheInvalidator`) сбрасываются ключи `properties:list*`, `property:{slug}`, `properties:facets`, `news:*`, `partners`, `pages:*`, `main-page`.

### Лиды и почта

1. `POST /api/leads` → запись в БД → **201** `{ "data": { "id": 1 } }`.
2. Письмо — **асинхронно** (`SendLeadEmailMessage` → Redis Messenger).
3. Воркер: контейнер `a7_prod_messenger`.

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

При сохранении объекта: если есть адрес и нет координат — запрос к Nominatim, результат кешируется в Redis на 24 ч.

### Очереди Laravel

Контейнер `a7_prod_queue` — `php artisan queue:work redis` (задачи админки при необходимости).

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
- PostgreSQL и Redis — услуги хостинга или VPS.
- Воркеры: systemd/supervisor для `messenger:consume` и `queue:work`.
- HTTPS обязателен для админки.
- Секреты только в `.env` на сервере, не в Git.

---

## Структура кода

```
api/src/
  Controller/Api/     # HTTP
  Entity/             # Doctrine (read/write leads)
  Service/            # Бизнес-логика + кеш
  Message/            # Messenger
  EventSubscriber/    # HTTP cache, rate limit, errors

admin/app/
  Filament/Resources/
  Models/
  Policies/
  Services/           # ApiCacheInvalidator, GeocoderService
```
