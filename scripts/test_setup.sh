#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# CINEHAUS - one-command Dev/Test environment setup (quick Docker stack)
#
# Usage: bash scripts/test_setup.sh [--clean | --with-demo]
#   --clean      (default) schema + initial website admin only (NO demo data)
#   --with-demo  + full Dev/Test demo dataset (php dev_and_test/tes_seed/seed_all.php)
#
# Stack: docker-compose.dev.yml  (web :8081  +  db, project cinemagsys-quickdev)
# Env:   repo-root .env (gitignored) - KINO_DB_PASS + KINO_DB_ROOT_PASS required.
#        --clean also uses KINO_ADMIN_LOGIN (default: admin) and
#        KINO_ADMIN_PASSWORD (default: Admin#2026! - change after first login).
# =============================================================================

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$PROJECT_ROOT/docker-compose.dev.yml"
MODE="${1:---clean}"

if [[ "$MODE" != "--clean" && "$MODE" != "--with-demo" ]]; then
    echo "Usage: bash scripts/test_setup.sh [--clean | --with-demo]" >&2
    exit 2
fi

dc() { docker compose -f "$COMPOSE_FILE" "$@"; }

if ! command -v docker >/dev/null 2>&1; then
    echo "[setup] docker not found - install Docker first." >&2
    exit 1
fi

if [[ ! -f "$PROJECT_ROOT/.env" ]]; then
    echo "[setup] .env not found - copying .env.example -> .env"
    cp "$PROJECT_ROOT/.env.example" "$PROJECT_ROOT/.env"
    echo "[setup] EDIT .env: set KINO_DB_PASS and KINO_DB_ROOT_PASS, then re-run." >&2
    exit 1
fi

set -a
# shellcheck disable=SC1091
source "$PROJECT_ROOT/.env"
set +a

: "${KINO_DB_PASS:?KINO_DB_PASS missing in .env (see .env.example)}"
: "${KINO_DB_ROOT_PASS:?KINO_DB_ROOT_PASS missing in .env (see .env.example)}"

echo "[setup] starting containers: docker compose -f docker-compose.dev.yml up -d --build"
dc up -d --build

echo "[setup] waiting for the database..."
for i in $(seq 1 60); do
    if dc exec -T db healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
        break
    fi
    sleep 2
    if [[ "$i" -eq 60 ]]; then
        echo "[setup] database not ready after 120s" >&2
        dc logs db >&2 || true
        exit 1
    fi
done

if [[ "$MODE" == "--clean" ]]; then
    echo "[setup] clean mode: dropping database + install_clean.php (schema, demo rows skipped, admin only)"
    dc exec -T db mariadb -uroot -p"$KINO_DB_ROOT_PASS" -e 'DROP DATABASE IF EXISTS `cinemagsys`;'
    ADMIN_LOGIN="${KINO_ADMIN_LOGIN:-admin}"
    ADMIN_PASS="${KINO_ADMIN_PASSWORD:-Admin#2026!}"
    dc exec -T \
        -e KINO_DB_ROOT_USER=root \
        -e KINO_DB_ROOT_PASS="$KINO_DB_ROOT_PASS" \
        -e KINO_ADMIN_LOGIN="$ADMIN_LOGIN" \
        -e KINO_ADMIN_PASSWORD="$ADMIN_PASS" \
        web php cli/install_clean.php
else
    echo "[setup] demo mode: seeding Dev/Test data (php cli/seed_all.php)"
    dc exec -T web php cli/seed_all.php
fi

CODE="$(curl -s -o /dev/null -w '%{http_code}' 'http://127.0.0.1:8081/index.php?seite=home' || true)"
if [[ "$CODE" != "200" ]]; then
    echo "[setup] homepage returned HTTP ${CODE:-?} - aborting" >&2
    dc logs web >&2 || true
    exit 1
fi

echo ""
echo "============================================"
echo "  CINEHAUS Dev/Test setup complete ($MODE)"
echo "============================================"
echo "  Web:        http://localhost:8081   (POS: ?seite=admin_pos)"
echo "  phpMyAdmin: docker compose -f docker-compose.dev.yml --profile tools up -d -> :8082"
echo "  Tear down:  bash scripts/test_reset.sh $MODE"
echo "============================================"
