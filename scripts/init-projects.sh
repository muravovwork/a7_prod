#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ ! -f .env ]]; then
  cp .env.example .env
  echo "Создан .env из .env.example"
fi

# shellcheck disable=SC1091
source .env 2>/dev/null || true

COMPOSE="docker compose --env-file .env"
PG_USER="${POSTGRES_USER:-a7}"
PG_PASS="${POSTGRES_PASSWORD:-a7secret}"
PG_DB="${POSTGRES_DB:-a7}"
DB_URL="postgresql://${PG_USER}:${PG_PASS}@postgres:5432/${PG_DB}?serverVersion=16&charset=utf8"

echo "==> Сборка образа PHP..."
$COMPOSE build php

echo "==> Запуск postgres и redis..."
$COMPOSE up -d postgres redis
sleep 3

run_php() {
  $COMPOSE run --rm \
    -u "$(id -u):$(id -g)" \
    -e COMPOSER_MEMORY_LIMIT=-1 \
    php "$@"
}

# --- Laravel + Filament (admin) ---
if [[ ! -f admin/composer.json ]]; then
  echo "==> Создание Laravel (admin/)..."
  run_php composer create-project laravel/laravel:^11.0 /var/www/admin --no-interaction
  run_php bash -lc "cd /var/www/admin && php artisan key:generate --force"
else
  echo "==> admin/ уже существует, пропуск Laravel"
fi

if [[ -f admin/composer.json ]] && ! grep -q filament/filament admin/composer.json 2>/dev/null; then
  echo "==> Установка Filament..."
  run_php bash -lc "cd /var/www/admin && composer config --no-plugins allow-plugins.composer/installers true && composer require filament/filament:\"^3.3\" -W --no-interaction"
  run_php bash -lc "cd /var/www/admin && php artisan filament:install --panels --no-interaction" || true
fi

# --- Symfony API ---
if [[ ! -f api/composer.json ]]; then
  echo "==> Создание Symfony API (api/)..."
  run_php bash -lc "composer create-project symfony/skeleton /var/www/api --no-interaction"
  run_php bash -lc "cd /var/www/api && composer require symfony/orm-pack symfony/maker-bundle --no-interaction"
  run_php bash -lc "cd /var/www/api && composer require doctrine/doctrine-bundle doctrine/doctrine-migrations-bundle --no-interaction"
else
  echo "==> api/ уже существует, пропуск Symfony"
fi

# --- Vue 3 frontend ---
if [[ ! -f frontend/package.json ]]; then
  echo "==> Создание Vue 3 (frontend/)..."
  rm -rf "$ROOT/frontend"
  docker run --rm -u "$(id -u):$(id -g)" \
    -v "$ROOT:/work" \
    -w /work \
    node:22-alpine \
    sh -c "npm create vite@latest frontend -- --template vue-ts && cd frontend && npm install"
else
  echo "==> frontend/ уже существует, пропуск Vue"
fi

patch_laravel_env() {
  local f="$ROOT/admin/.env"
  [[ -f "$f" ]] || return 0
  sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=pgsql/' "$f" 2>/dev/null || \
    sed -i '' 's/^DB_CONNECTION=.*/DB_CONNECTION=pgsql/' "$f"
  for key in DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD; do
    local val
    case "$key" in
      DB_HOST) val=postgres ;;
      DB_PORT) val=5432 ;;
      DB_DATABASE) val="${PG_DB}" ;;
      DB_USERNAME) val="${PG_USER}" ;;
      DB_PASSWORD) val="${PG_PASS}" ;;
    esac
    if grep -q "^${key}=" "$f"; then
      sed -i "s|^${key}=.*|${key}=${val}|" "$f" 2>/dev/null || sed -i '' "s|^${key}=.*|${key}=${val}|" "$f"
    elif grep -q "^# ${key}=" "$f"; then
      sed -i "s|^# ${key}=.*|${key}=${val}|" "$f" 2>/dev/null || sed -i '' "s|^# ${key}=.*|${key}=${val}|" "$f"
    else
      echo "${key}=${val}" >> "$f"
    fi
  done
  grep -q '^REDIS_HOST=' "$f" && sed -i 's/^REDIS_HOST=.*/REDIS_HOST=redis/' "$f" || echo 'REDIS_HOST=redis' >> "$f"
  grep -q '^MAIL_HOST=' "$f" && sed -i 's/^MAIL_HOST=.*/MAIL_HOST=mailpit/' "$f" || echo 'MAIL_HOST=mailpit' >> "$f"
  grep -q '^MAIL_PORT=' "$f" && sed -i 's/^MAIL_PORT=.*/MAIL_PORT=1025/' "$f" || echo 'MAIL_PORT=1025' >> "$f"
  grep -q '^APP_URL=' "$f" && sed -i 's|^APP_URL=.*|APP_URL=http://admin.a7.local:18080|' "$f" || echo 'APP_URL=http://admin.a7.local:18080' >> "$f"
}

patch_symfony_env() {
  local f="$ROOT/api/.env"
  [[ -f "$f" ]] || return 0
  if grep -q '^DATABASE_URL=' "$f"; then
    sed -i "s|^DATABASE_URL=.*|DATABASE_URL=\"${DB_URL}\"|" "$f" 2>/dev/null || \
      sed -i '' "s|^DATABASE_URL=.*|DATABASE_URL=\"${DB_URL}\"|" "$f"
  else
    echo "DATABASE_URL=\"${DB_URL}\"" >> "$f"
  fi
  grep -q '^REDIS_URL=' "$f" || echo 'REDIS_URL=redis://redis:6379' >> "$f"
  grep -q '^MAILER_DSN=' "$f" || echo 'MAILER_DSN=smtp://mailpit:1025' >> "$f"
}

patch_laravel_env
patch_symfony_env

if [[ -f admin/artisan ]]; then
  echo "==> Laravel: migrate (если есть миграции)..."
  run_php bash -lc "cd /var/www/admin && php artisan migrate --force --no-interaction" 2>/dev/null || true
fi

echo ""
echo "Инициализация приложений завершена."
