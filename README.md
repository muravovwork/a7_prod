# A7 — портал аренды коммерческой недвижимости (MVP)

Репозиторий: [github.com/muravovwork/a7_prod](https://github.com/muravovwork/a7_prod)

Монорепозиторий: **Vue 3** (публичный сайт), **Symfony** (API), **Laravel + Filament** (админка).

## Локальная разработка (Docker)

Стек изолирован от других Docker-проектов:

| Параметр | Значение |
|----------|----------|
| Имя проекта Compose | `a7_prod` |
| Имена контейнеров | `a7_prod_*` |
| Сеть | `a7_prod_net` |
| HTTP | **18080** (не 80) |
| PostgreSQL | **54321** (не 5432) |
| Redis | **16379** (не 6379) |
| Vite | **15173** (не 5173) |
| Mailpit UI | **18025** |

### Клонирование

```bash
git clone https://github.com/muravovwork/a7_prod.git
cd a7_prod
cp .env.example .env
```

### Быстрый старт

```bash
# без make: ./scripts/init-projects.sh && docker compose --env-file .env up -d
cp .env.example .env
make init   # или: ./scripts/init-projects.sh && docker compose up -d
```

Добавьте в `/etc/hosts`:

```
127.0.0.1  a7.local www.a7.local api.a7.local admin.a7.local
```

| URL | Назначение |
|-----|------------|
| http://admin.a7.local:18080 | Админка (Laravel + Filament) |
| http://api.a7.local:18080 | Публичный API (Symfony) |
| http://localhost:15173 | Фронт в dev-режиме (`make up-dev`) |
| http://localhost:18025 | Почта (Mailpit) |

### Команды

```bash
make up          # nginx + php + postgres + redis + mailpit
make up-dev      # + Vite (profile frontend-dev)
make down
make shell-php   # shell в PHP-контейнере
make shell-db    # psql
make init-apps   # только переустановка приложений (если папки пустые)
```

## Структура

```
admin/      — Laravel + Filament
api/        — Symfony (публичный REST API)
frontend/   — Vue 3 + TypeScript (Vite)
docker/     — образы и конфиги nginx/php
scripts/    — init-projects.sh
```

Общая БД **PostgreSQL** (`a7`) — Laravel и Symfony подключаются к одному инстансу (схема/таблицы согласуются на этапе проектирования по ТЗ).

## Релиз на REG.RU

На shared-хостинге REG.RU обычно **нет Docker** — выкладываются три PHP-приложения и собранный статический фронт:

| Прод | Локально | REG.RU (типично) |
|------|----------|------------------|
| `domain.ru` | `a7.local:18080` | `public_html` или поддомен → `frontend/dist` |
| `api.domain.ru` | `api.a7.local:18080` | отдельная папка / поддомен → `api/public` |
| `admin.domain.ru` | `admin.a7.local:18080` | отдельная папка → `admin/public` |

Рекомендации:

- **VPS / Cloud REG.RU** — можно повторить nginx + PHP-FPM + PostgreSQL по аналогии с `docker/`, либо разнести сервисы вручную.
- **Shared hosting** — PHP 8.2+, расширения `pdo_pgsql`, `redis`, `intl`, `zip`; MySQL допустим, если смените драйвер в `.env` (в MVP заложен PostgreSQL).
- Фронт: `cd frontend && npm ci && npm run build` → загрузить содержимое `dist/` на основной домен.
- Redis и SMTP — из панели REG.RU или внешние сервисы; в Docker для dev используется Mailpit.

Переменные продакшена задаются в `.env` каждого приложения (не коммитить секреты).

## Документация проекта

- [ТЗ](KP_TZ_domain_business.md)
- [КП](KP_commercial_proposal_domain_business.md)
- [Договор / план](Dogovor_razrabotka_portal_MVP.md)
