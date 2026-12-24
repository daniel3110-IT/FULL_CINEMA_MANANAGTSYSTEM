# =============================================================================
# __PROJECT_NAME__ - developer commands (GNU Make >= 3.82)
# Recipes use ">" as prefix (.RECIPEPREFIX) so no literal tabs are required.
# =============================================================================
.RECIPEPREFIX = >
SHELL := /usr/bin/env bash

-include .env

APP_HTTP_PORT ?= 8081
COMPOSE := docker compose --env-file .env -f docker/dev/docker-compose.yml

.PHONY: help preflight up down reset ps logs migrate test lint audit shell

help:
> @echo "make up       build + start core stack (web, db) and wait for healthy"
> @echo "make migrate  apply database/migrations/*.sql (privileged) + DML-only grants"
> @echo "make test     smoke / core-only gate against http://localhost:$(APP_HTTP_PORT)"
> @echo "make lint     php -l (in container), bash -n, ruff (if installed)"
> @echo "make audit    tools/code_audit.py (if present)"
> @echo "make down     stop stack · make reset: stop + delete volumes"

preflight:
> @test -f .env || { echo "ERROR: .env missing - run bootstrap.sh or copy .env.example"; exit 1; }
> @if grep -q '__GENERATED__' .env; then echo "ERROR: .env still contains __GENERATED__"; exit 1; fi
> @test -f docker/dev/integrations.json || cp docker/dev/integrations.example.json docker/dev/integrations.json

up: preflight
> $(COMPOSE) up -d --build --wait

down:
> $(COMPOSE) down

reset:
> $(COMPOSE) down -v

ps:
> $(COMPOSE) ps

logs:
> $(COMPOSE) logs -f --tail=200

migrate: preflight
> $(COMPOSE) exec -T web php /var/www/app/cli/migrate.php

test:
> bash tests/e2e/smoke.sh "http://localhost:$(APP_HTTP_PORT)"

lint:
> $(COMPOSE) exec -T web sh -c 'find /var/www/app -name "*.php" -print0 | xargs -0 -n1 php -l > /dev/null'
> @for f in tests/e2e/*.sh; do bash -n "$$f"; done
> @if command -v ruff > /dev/null && [ -d tools ]; then ruff check tools tests; fi

audit:
> @if [ -f tools/code_audit.py ]; then python3 tools/code_audit.py; else echo "tools/code_audit.py not present"; fi

shell:
> $(COMPOSE) exec web bash
