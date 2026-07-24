#!/usr/bin/env bash
# Управление локальным стеком A7 (Docker Compose).
# Использование: ./app.sh up | down | up-dev | status | logs | ...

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
      'chown -R www-data:www-data /var/www/admin/storage /var/www/admin/bootstrap/cache && chmod -R ug+rwX /var/www/admin/storage /var/www/admin/bootstrap/cache'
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
