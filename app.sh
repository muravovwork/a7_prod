#!/usr/bin/env bash
# Управление локальным стеком A7 (Docker Compose).
# Использование: ./app.sh up | down | up-dev | deploy | status | logs | ...

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

ENV_FILE="${ROOT}/.env"
COMPOSE=(docker compose --env-file "$ENV_FILE")
PROFILE_FRONTEND=(--profile frontend-dev)

ensure_env() {
  if [[ ! -f "$ENV_FILE" ]]; then
    if [[ -f "${ROOT}/.env.example" ]]; then
      cp "${ROOT}/.env.example" "$ENV_FILE"
      echo "Создан .env из .env.example"
    else
      echo "Ошибка: нет файла .env" >&2
      exit 1
    fi
  fi
}

fix_admin_storage() {
  if docker ps --format '{{.Names}}' | grep -qx 'a7_prod_php'; then
    echo "==> Права storage/bootstrap (Laravel)..."
    docker exec a7_prod_php sh -c \
      'chown -R www-data:www-data /var/www/admin/storage /var/www/admin/bootstrap/cache && chmod -R ug+rwX /var/www/admin/storage /var/www/admin/bootstrap/cache && mkdir -p /var/www/admin/storage/app/public/fab /var/www/admin/storage/app/private/livewire-tmp && chown -R www-data:www-data /var/www/admin/storage/app/public/fab /var/www/admin/storage/app/private/livewire-tmp'
    echo "==> Симлинк public/storage (медиа)..."
    docker exec a7_prod_php bash -lc 'cd /var/www/admin && php artisan storage:link --force 2>/dev/null || php artisan storage:link'
  fi
}

cmd_up() {
  local with_frontend=false
  if [[ "${1:-}" == "--dev" ]] || [[ "${1:-}" == "dev" ]]; then
    with_frontend=true
  fi

  ensure_env
  echo "==> Сборка PHP-образа (при необходимости)..."
  "${COMPOSE[@]}" build php

  if $with_frontend; then
    echo "==> Запуск: nginx, php, postgres, redis, mailpit, messenger, queue, vite..."
    "${COMPOSE[@]}" "${PROFILE_FRONTEND[@]}" up -d
  else
    echo "==> Запуск: nginx, php, postgres, redis, mailpit, messenger, queue..."
    "${COMPOSE[@]}" up -d
  fi

  fix_admin_storage
  print_urls "$with_frontend"
}

cmd_down() {
  ensure_env
  echo "==> Остановка всех сервисов A7..."
  "${COMPOSE[@]}" "${PROFILE_FRONTEND[@]}" down
  echo "Готово."
}

cmd_restart() {
  cmd_down
  cmd_up "${1:-}"
}

cmd_status() {
  ensure_env
  "${COMPOSE[@]}" "${PROFILE_FRONTEND[@]}" ps
}

cmd_logs() {
  ensure_env
  "${COMPOSE[@]}" "${PROFILE_FRONTEND[@]}" logs -f "${@}"
}

cmd_build() {
  ensure_env
  "${COMPOSE[@]}" build "${@}"
}

cmd_frontend_build() {
  ensure_env
  echo "==> Сборка фронта (frontend/dist)..."
  (cd "${ROOT}/frontend" && npm run build)
  echo "==> Перезапуск nginx (обновить bind-mount после пересоздания dist/)..."
  "${COMPOSE[@]}" restart nginx
  echo "Готово: http://a7.local:${A7_HTTP_PORT:-18080}"
}

cmd_init() {
  ensure_env
  "${COMPOSE[@]}" build php
  "${ROOT}/scripts/init-projects.sh"
  cmd_up "${1:-}"
}

ensure_deploy_env() {
  local deploy_env="${ROOT}/.deploy.env"

  if [[ ! -f "$deploy_env" ]]; then
    echo "Ошибка: создайте ${deploy_env} из .deploy.env.example" >&2
    exit 1
  fi

  # shellcheck disable=SC1090
  source "$deploy_env"

  : "${DEPLOY_SSH_HOST:?Укажите DEPLOY_SSH_HOST в .deploy.env}"
  : "${DEPLOY_SSH_USER:?Укажите DEPLOY_SSH_USER в .deploy.env}"
  : "${DEPLOY_REMOTE_ROOT:?Укажите DEPLOY_REMOTE_ROOT в .deploy.env}"

  DEPLOY_SSH_PORT="${DEPLOY_SSH_PORT:-22}"
  DEPLOY_PHP_BIN="${DEPLOY_PHP_BIN:-/opt/php/8.3/bin/php}"
  DEPLOY_APP_ROOT="${DEPLOY_APP_ROOT:-${DEPLOY_REMOTE_ROOT}/apps/neirohero}"
  DEPLOY_SITE_ROOT="${DEPLOY_SITE_ROOT:-${DEPLOY_REMOTE_ROOT}/www/neirohero.ru}"
  DEPLOY_API_ROOT="${DEPLOY_API_ROOT:-${DEPLOY_REMOTE_ROOT}/www/api.neirohero.ru}"
  DEPLOY_ADMIN_ROOT="${DEPLOY_ADMIN_ROOT:-${DEPLOY_REMOTE_ROOT}/www/admin.neirohero.ru}"

  DEPLOY_SSH=(ssh -p "$DEPLOY_SSH_PORT" -o BatchMode=yes)
  if [[ -n "${DEPLOY_SSH_KEY:-}" ]]; then
    DEPLOY_SSH+=(-i "$DEPLOY_SSH_KEY")
  fi
  DEPLOY_TARGET="${DEPLOY_SSH_USER}@${DEPLOY_SSH_HOST}"
}

cmd_deploy() {
  ensure_deploy_env

  command -v rsync >/dev/null || {
    echo "Ошибка: для deploy нужен rsync." >&2
    exit 1
  }
  command -v npm >/dev/null || {
    echo "Ошибка: для deploy нужен npm." >&2
    exit 1
  }
  command -v curl >/dev/null || {
    echo "Ошибка: для deploy нужен curl." >&2
    exit 1
  }

  echo "==> Проверка SSH-доступа..."
  "${DEPLOY_SSH[@]}" "$DEPLOY_TARGET" \
    "test -d '${DEPLOY_REMOTE_ROOT}' && command -v rsync >/dev/null && command -v curl >/dev/null"

  echo "==> Сборка production-фронтенда..."
  VITE_API_BASE_URL="${VITE_API_BASE_URL:-https://api.neirohero.ru/api}" \
  VITE_MEDIA_BASE_URL="${VITE_MEDIA_BASE_URL:-https://admin.neirohero.ru/storage}" \
  VITE_SITE_URL="${VITE_SITE_URL:-https://neirohero.ru}" \
    npm --prefix "${ROOT}/frontend" run build

  echo "==> Синхронизация приложений..."
  local rsync_ssh
  rsync_ssh="${DEPLOY_SSH[*]}"
  rsync -az --delete -e "$rsync_ssh" \
    --exclude='.env' --exclude='.env.*' --exclude='vendor/' --exclude='node_modules/' \
    --exclude='storage/logs/' --exclude='storage/framework/' --exclude='storage/app/public/' \
    --exclude='bootstrap/cache/' --exclude='public/storage' \
    "${ROOT}/admin/" "${DEPLOY_TARGET}:${DEPLOY_APP_ROOT}/admin/"
  rsync -az --delete -e "$rsync_ssh" \
    --exclude='.env' --exclude='.env.*' --exclude='vendor/' --exclude='var/' \
    "${ROOT}/api/" "${DEPLOY_TARGET}:${DEPLOY_APP_ROOT}/api/"
  rsync -az --delete -e "$rsync_ssh" \
    "${ROOT}/frontend/dist/" "${DEPLOY_TARGET}:${DEPLOY_SITE_ROOT}/"

  echo "==> Установка зависимостей и миграции..."
  "${DEPLOY_SSH[@]}" "$DEPLOY_TARGET" \
    "DEPLOY_APP_ROOT='${DEPLOY_APP_ROOT}' DEPLOY_API_ROOT='${DEPLOY_API_ROOT}' DEPLOY_ADMIN_ROOT='${DEPLOY_ADMIN_ROOT}' DEPLOY_PHP_BIN='${DEPLOY_PHP_BIN}' bash -s" <<'REMOTE'
set -euo pipefail

composer_phar="${DEPLOY_APP_ROOT}/.composer.phar"
if [[ ! -f "$composer_phar" ]]; then
  curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$composer_phar"
fi

"$DEPLOY_PHP_BIN" "$composer_phar" --working-dir="${DEPLOY_APP_ROOT}/admin" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
"$DEPLOY_PHP_BIN" "$composer_phar" --working-dir="${DEPLOY_APP_ROOT}/api" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts

chmod -R ug+rw "${DEPLOY_APP_ROOT}/admin/storage" "${DEPLOY_APP_ROOT}/admin/bootstrap/cache" "${DEPLOY_APP_ROOT}/api/var"
rm -f "${DEPLOY_APP_ROOT}/admin/bootstrap/cache/"*.php

cd "${DEPLOY_APP_ROOT}/admin"
"$DEPLOY_PHP_BIN" artisan package:discover --ansi
"$DEPLOY_PHP_BIN" artisan migrate --force
"$DEPLOY_PHP_BIN" artisan config:cache

cd "${DEPLOY_APP_ROOT}/api"
"$DEPLOY_PHP_BIN" bin/console cache:clear --env=prod --no-debug

cp -a "${DEPLOY_APP_ROOT}/api/public/.htaccess" "${DEPLOY_API_ROOT}/.htaccess"
rm -rf "${DEPLOY_ADMIN_ROOT}/css"
cp -a "${DEPLOY_APP_ROOT}/admin/public/css" "${DEPLOY_ADMIN_ROOT}/css"
rm -rf "${DEPLOY_ADMIN_ROOT}/js"
cp -a "${DEPLOY_APP_ROOT}/admin/public/js" "${DEPLOY_ADMIN_ROOT}/js"
cp -a "${DEPLOY_APP_ROOT}/admin/public/robots.txt" "${DEPLOY_ADMIN_ROOT}/robots.txt"
REMOTE

  echo "==> Проверка production API..."
  curl --fail --silent --show-error "https://api.neirohero.ru/api/health" >/dev/null
  echo "Релиз завершён."
}

print_urls() {
  local with_frontend=${1:-false}
  # shellcheck disable=SC1091
  source "$ENV_FILE" 2>/dev/null || true
  local http_port="${A7_HTTP_PORT:-18080}"
  local vite_port="${A7_VITE_PORT:-15173}"
  local mailpit_port="${A7_MAILPIT_UI_PORT:-18025}"

  echo ""
  echo "Стек запущен. Проверьте /etc/hosts (./app.sh hosts):"
  echo "  http://admin.a7.local:${http_port}/admin  — админка"
  echo "  http://api.a7.local:${http_port}          — API"
  echo "  http://a7.local:${http_port}              — фронт (после npm run build)"
  echo "  http://localhost:${mailpit_port}          — Mailpit"
  if $with_frontend; then
    echo "  http://localhost:${vite_port}             — Vite dev"
  else
    echo ""
    echo "Фронт в dev-режиме: ./app.sh up-dev"
  fi
}

cmd_hosts() {
  echo "Добавьте в /etc/hosts:"
  echo "127.0.0.1  a7.local www.a7.local api.a7.local admin.a7.local"
}

usage() {
  cat <<'EOF'
A7 — управление Docker-стеком

  ./app.sh up              поднять backend (nginx, php, postgres, redis, mailpit)
  ./app.sh up-dev          то же + Vite (frontend-dev)
  ./app.sh down            остановить всё
  ./app.sh restart         down + up
  ./app.sh restart-dev     down + up-dev
  ./app.sh status          docker compose ps
  ./app.sh logs [сервис]   логи (-f)
  ./app.sh build           пересобрать образы
  ./app.sh frontend-build  npm run build + restart nginx (для a7.local)
  ./app.sh deploy          собрать и опубликовать production-релиз (нужен .deploy.env)
  ./app.sh fix-storage     права admin/storage (если 500 Permission denied)
  ./app.sh init            первичная установка (init-projects.sh + up)
  ./app.sh init-dev        init + up-dev
  ./app.sh hosts           подсказка для /etc/hosts

EOF
}

main() {
  local cmd="${1:-}"
  shift || true

  case "$cmd" in
    up)       cmd_up "" ;;
    up-dev)   cmd_up "dev" ;;
    down)     cmd_down ;;
    restart)      cmd_restart "" ;;
    restart-dev)  cmd_restart "dev" ;;
    status|ps)    cmd_status ;;
    logs)     cmd_logs "$@" ;;
    build)    cmd_build "$@" ;;
    frontend-build) cmd_frontend_build ;;
    deploy)    cmd_deploy ;;
    fix-storage) fix_admin_storage ;;
    init)     cmd_init "" ;;
    init-dev) cmd_init "dev" ;;
    hosts)    cmd_hosts ;;
    help|-h|--help|"") usage ;;
    *)
      echo "Неизвестная команда: $cmd" >&2
      usage
      exit 1
      ;;
  esac
}

main "$@"
