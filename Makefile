.PHONY: help up down build init init-apps logs shell-php shell-db hosts

help:
	@echo "A7 MVP — локальная разработка"
	@echo ""
	@echo "  make up          — поднять nginx, php, postgres, redis, mailpit"
	@echo "  make up-dev      — то же + Vite (profile frontend-dev)"
	@echo "  make down        — остановить стек"
	@echo "  make build       — пересобрать образ PHP"
	@echo "  make init        — первый запуск: build + init-apps + up"
	@echo "  make init-apps   — создать Laravel, Symfony, Vue (если папок нет)"
	@echo "  make logs        — логи всех сервисов"
	@echo "  make shell-php   — bash в контейнере PHP"
	@echo "  make shell-db    — psql в PostgreSQL"
	@echo "  make hosts       — подсказка для /etc/hosts"

up:
	docker compose --env-file .env up -d

up-dev:
	docker compose --env-file .env --profile frontend-dev up -d

down:
	docker compose --env-file .env --profile frontend-dev down

build:
	docker compose --env-file .env build php

init: build init-apps up
	@echo ""
	@echo "Готово. Добавьте в /etc/hosts (make hosts) и откройте:"
	@echo "  http://a7.local:18080          — фронт (после npm run build)"
	@echo "  http://admin.a7.local:18080    — админка Laravel"
	@echo "  http://api.a7.local:18080      — API Symfony"
	@echo "  http://localhost:15173         — Vite dev (make up-dev)"
	@echo "  http://localhost:18025         — Mailpit"

init-apps:
	./scripts/init-projects.sh

logs:
	docker compose --env-file .env logs -f

shell-php:
	docker compose --env-file .env exec php bash

shell-db:
	docker compose --env-file .env exec postgres psql -U $$(grep POSTGRES_USER .env 2>/dev/null | cut -d= -f2 || echo a7) -d $$(grep POSTGRES_DB .env 2>/dev/null | cut -d= -f2 || echo a7)

hosts:
	@echo "Добавьте в /etc/hosts:"
	@echo "127.0.0.1  a7.local www.a7.local api.a7.local admin.a7.local"
