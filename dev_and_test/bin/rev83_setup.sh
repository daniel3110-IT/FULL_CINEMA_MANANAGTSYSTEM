#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Rev. 83 ONE-COMMAND SETUP (dry-run by default; --yes executes)
#
#   bash dev_and_test/bin/rev83_setup.sh            # print plan only
#   bash dev_and_test/bin/rev83_setup.sh --yes      # execute all steps
#   options: --seed (demo data) · --skip-gates (no verification sweep)
#
# Idempotent steps:
#   1  dev DB container up (compose project cinehaus-dev ONLY — PROD GUARD)
#   2  schema import (app/sql/cinehausdb.sql — guarded; adds Rev. 83 Schicht)
#   3  DML-only grants for the app user (existing volumes)
#   4  Website-Admin account (cinewebadmin) from KINO_WEBADMIN_PASSWORD
#   5  optional demo seed (--seed)
#   6  automated verification sweep (dev_and_test/tests/verify_rev83.sh)
# =============================================================================
set -uo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DEV_DIR="$REPO_ROOT/dev_and_test/docker_containers"
ENV_FILE="$DEV_DIR/.env"
DB_CT="cinemagsys-db"
WEB_CT="cinemagsys-web"
DEV_PROJECT="cinehaus-dev"

YES=0
SEED=0
SKIP_GATES=0
for a in "$@"; do
    case "$a" in
        --yes|-y) YES=1 ;;
        --seed) SEED=1 ;;
        --skip-gates) SKIP_GATES=1 ;;
        *) echo "[rev83-setup] unknown option: $a" >&2; exit 2 ;;
    esac
done

info() { printf '[rev83-setup] %s\n' "$*"; }
fail() { printf '[rev83-setup] FEHLER: %s\n' "$*" >&2; exit 1; }
wert() { grep -E "^$1=" "$ENV_FILE" 2>/dev/null | head -1 | cut -d= -f2- || true; }

[ -f "$ENV_FILE" ] || fail "$ENV_FILE fehlt (cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env)"
command -v docker >/dev/null 2>&1 || fail "docker CLI nicht gefunden (Dev-Stack erforderlich)."

ROOT_PASS="$(wert MARIADB_ROOT_PASS)"
[ -n "$ROOT_PASS" ] || fail "MARIADB_ROOT_PASS fehlt in $ENV_FILE"

guard_project() {
    local proj
    proj="$(docker inspect -f '{{ index .Config.Labels "com.docker.compose.project" }}' "$DB_CT" 2>/dev/null || true)"
    [ "$proj" = "$DEV_PROJECT" ] || fail "Container $DB_CT gehoert zu '$proj' (erwartet '$DEV_PROJECT') – Abbruch (PROD-Schutz)."
}

# 1) DB container (dev only)
if docker ps --format '{{.Names}}' | grep -qx "$DB_CT"; then
    guard_project
    info "1/6 DB-Container laeuft (cinehaus-dev)."
elif [ "$YES" -eq 1 ]; then
    info "1/6 RUN: docker compose up -d db ..."
    (cd "$DEV_DIR" && docker compose up -d db) || fail "docker compose up -d db fehlgeschlagen"
    sleep 5
    guard_project
else
    info "1/6 PLAN: docker compose up -d db (in dev_and_test/docker_containers)"
fi

if [ "$YES" -eq 1 ]; then
    info "2/6 Schema-Import (guarded, idempotent) ..."
    docker exec -i -e MYSQL_PWD="$ROOT_PASS" "$DB_CT" mariadb --protocol=socket -u root \
        < "$REPO_ROOT/app/sql/cinehausdb.sql" || fail "Schema-Import fehlgeschlagen"

    info "3/6 DML-only Grants ..."
    bash "$DEV_DIR/bin/db-dml-grants.sh" || fail "db-dml-grants.sh fehlgeschlagen"

    WA_PW="$(wert KINO_WEBADMIN_PASSWORD)"
    WA_LOGIN="$(wert KINO_WEBADMIN_LOGIN)"
    WA_LOGIN="${WA_LOGIN:-cinewebadmin}"
    if [ -n "$WA_PW" ]; then
        info "4/6 Website-Admin-Konto ($WA_LOGIN) ..."
        if docker ps --format '{{.Names}}' | grep -qx "$WEB_CT"; then
            docker exec -e KINO_WEBADMIN_PASSWORD="$WA_PW" "$WEB_CT" \
                php cli/ensure_webadmin.php --login="$WA_LOGIN" || fail "ensure_webadmin.php fehlgeschlagen"
        else
            info "4/6 web-Container laeuft nicht – uebersprungen (spaeter: php dev_and_test/tes_seed/ensure_webadmin.php)."
        fi
    else
        info "4/6 uebersprungen: KINO_WEBADMIN_PASSWORD nicht in $ENV_FILE gesetzt."
    fi

    if [ "$SEED" -eq 1 ]; then
        info "5/6 Demo-Seed (demo.sh seed) ..."
        bash "$REPO_ROOT/dev_and_test/bin/demo.sh" seed || fail "demo.sh seed fehlgeschlagen"
    else
        info "5/6 kein Demo-Seed (--seed nicht gesetzt)."
    fi
else
    info "2/6 PLAN: Schema-Import · 3/6 PLAN: db-dml-grants.sh · 4/6 PLAN: ensure_webadmin.php (wenn KINO_WEBADMIN_PASSWORD gesetzt)"
    [ "$SEED" -eq 1 ] && info "5/6 PLAN: bash dev_and_test/bin/demo.sh seed"
fi

# 6) verification sweep
if [ "$SKIP_GATES" -eq 1 ]; then
    info "6/6 Gates uebersprungen (--skip-gates)."
elif [ "$YES" -eq 1 ]; then
    info "6/6 Verifikations-Sweep (verify_rev83.sh) ..."
    bash "$REPO_ROOT/dev_and_test/tests/verify_rev83.sh" || fail "Verifikations-Sweep rot"
else
    info "6/6 PLAN: bash dev_and_test/tests/verify_rev83.sh"
fi

info "Fertig."
