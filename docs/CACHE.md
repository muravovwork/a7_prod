# Кэширование MVP (без Redis)

**Хостинг:** shared REG.RU (без Redis / без Varnish).  
**Цель:** закрыть NFR-PERF-01…04 и AC-10 без выделенного in-memory store.

---

## 1. Выбранный стек

| Слой | Инструмент | Что кэширует | Где работает |
|------|------------|--------------|--------------|
| **A. HTTP-кэш API** | Заголовки Symfony (`Cache-Control`, `ETag`, 304) | Ответы публичных `GET /api/*` | Браузер, прокси, опционально Cloudflare |
| **B. Прикладной кэш API** | Symfony `FilesystemAdapter` (`var/cache/…`) | Тяжёлые выборки: каталог, facets, карточки, новости, партнёры, main-page | Диск хоста API |
| **C. Статика фронта** | `.htaccess` / веб-сервер: `Cache-Control` на `js/css/woff2/webp/…` | Сборка Vue (`frontend/dist`) | Каталог сайта |
| **D. Изображения** | `.htaccess` на `storage` + длинный `max-age` | Фото объектов, новостей, партнёров, FAB | `admin…/storage` |
| **E. Edge (опционально)** | **Cloudflare Free** перед доменом | HTML/API/статика/картинки на edge | DNS Заказчика — **не обязателен** для MVP |
| **F. Админка Laravel** | `CACHE_STORE=file` | Служебный кэш Filament/конфиг | Диск админки |
| **G. Почта лидов** | Messenger `sync://` | Очередь не нужна | Письмо в том же HTTP-запросе |

**Redis на проде не используется и не требуется.**  
В Docker для локальной разработки контейнер Redis может оставаться (опционально), но прод-конфиг — filesystem / sync / file.

---

## 2. Почему так (и что отвергли)

| Вариант | Вердикт для REG.RU shared |
|---------|---------------------------|
| Redis / Memcached | Недоступны или отдельная услуга — **вне MVP** |
| Varnish / nginx microcache | Нужен свой nginx/VPS |
| Платный object storage + CDN | Вне scope договора (п. 1.4 / КП §7.2) |
| **Filesystem + HTTP headers** | Работает на PHP shared «из коробки» |
| **Cloudflare Free** | Лучший опциональный апгрейд для картинок и HTML без кода Redis |

---

## 3. TTL и заголовки (чек-лист AC-10)

### 3.1. Публичный API

| Эндпоинт | `Cache-Control` | Прикладной TTL | Примечание |
|----------|-----------------|----------------|------------|
| `GET /api/facets` | `public, max-age=300` + `ETag` | 300 с | |
| `GET /api/partners` | `public, max-age=300` + `ETag` | 300 с | |
| `GET /api/pages/{slug}` | `public, max-age=300` + `ETag` | 300 с | |
| `GET /api/news`, `/api/news/{slug}` | `public, max-age=300` + `ETag` | 300 с | |
| `GET /api/properties` | `public, max-age=600` + `ETag` | 300–600 с | |
| `GET /api/properties/{slug}` | `public, max-age=300` + `ETag` | 300 с | |
| `GET /api/main-page` | `public, max-age=600` + `ETag` | 300–600 с | |
| `GET /api/health` | без публичного кэша | — | |
| `POST /api/leads` | без кэша | — | |

Повторный GET с `If-None-Match` = текущий ETag → **304**.

### 3.2. Статика и изображения

| Тип | Рекомендуемый заголовок |
|-----|-------------------------|
| JS/CSS/шрифты (с хэшем в имени файла Vite) | `public, max-age=31536000, immutable` |
| Изображения `/storage/…` (jpg/png/webp/svg) | `public, max-age=604800` (7 дней) |
| `index.html` SPA | `no-cache` или короткий max-age (чтобы подтянуть новый билд) |

Реализация: `.htaccess` (Apache/LiteSpeed на REG.RU) в `frontend/dist` и рядом с раздачей `storage`.

### 3.3. Инвалидация без Redis

1. **Базовый режим (обязательный):** истечение TTL — данные обновляются не позже TTL после правки в админке.  
2. **Усиленный режим (рекомендуется):** админка вызывает защищённый endpoint API  
   `POST /api/internal/cache/invalidate` с заголовком `X-Cache-Purge-Token`  
   (shared secret `CACHE_PURGE_TOKEN` / `API_CACHE_PURGE_TOKEN`) → сброс filesystem-кэша API.  
   При удалении/правке объекта сбрасываются каталог, facets **и** `main-page` (featured).  
3. Смена файла изображения с **новым именем/путём** (как при upload Filament) автоматически обходит долгий HTTP-кэш картинок.

Проверка AC-10:

- [ ] GET facets/properties/partners отдают `Cache-Control: public` и `ETag`  
- [ ] Повтор с `If-None-Match` → 304  
- [ ] После правки объекта: либо сразу после invalidate, либо ≤ TTL ответ API содержит новые данные  
- [ ] Картинка из `/storage/…` отдаёт `Cache-Control` с max-age ≥ 1 дня  

---

## 4. Связь с кодом

| Компонент | Путь |
|-----------|------|
| HTTP-заголовки API | `api/src/EventSubscriber/HttpCacheSubscriber.php` |
| Filesystem cache API | `api/src/Infrastructure/Cache/ApiCacheService.php` |
| Инвалидация из админки | `admin/app/Services/ApiCacheInvalidator.php` → HTTP purge (не Redis) |
| Медиа URL | `VITE_MEDIA_BASE_URL` → `admin…/storage` |

---

## 5. Локальная разработка

Docker Compose может поднимать Redis для удобства, но **целевая прод-схема — без него**.  
Для проверки «как на REG.RU»: API `cache.adapter.filesystem`, Messenger `sync://`, Laravel `CACHE_STORE=file`, `API_CACHE_INVALIDATION` через HTTP или TTL-only.
