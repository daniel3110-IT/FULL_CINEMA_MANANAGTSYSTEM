#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — PROD 5-container preflight (Rev. 83) — READ-ONLY, human-operated
#
# Checks the VM prerequisites and the .env.prod before the production stack is
# started (AGENTS.md §2e: production is executed by humans, never by an AI).
#
# Usage: bash scripts/prod_5container_preflight.sh [env-file]   (default: .env.prod)
# Exit code 0 = ready; any [FAIL] = fix before starting.
# =============================================================================
set -uo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${1:-$REPO_ROOT/.env.prod}"
COMPOSE_FILE="$REPO_ROOT/docker-compose.prod.apps.yml"
FAIL=0

ok() { printf '  [OK]   %s\n' "$*"; }
bad() { printf '  [FAIL] %s\n' "$*"; FAIL=$((FAIL + 1)); }
wert() { grep -E "^$1=" "$ENV_FILE" 2>/dev/null | head -1 | cut -d= -f2- || true; }

echo "== CINEHAUS prod 5-container preflight =="

if command -v docker >/dev/null 2>&1; then ok "docker CLI"; else bad "docker CLI missing"; fi
if docker compose version >/dev/null 2>&1; then ok "docker compose v2"; else bad "docker compose v2 missing"; fi
if [ -f "$COMPOSE_FILE" ]; then ok "compose file: docker-compose.prod.apps.yml"; else bad "compose file missing"; fi

if [ -f "$ENV_FILE" ]; then
    ok "env file: $ENV_FILE"
    for k in KINO_DB_ROOT_PASS KINO_DB_PASS KINO_SECRET_KEY KINO_API_TOKEN \
             KINO_WEBADMIN_LOGIN KINO_WEBADMIN_PASSWORD CINEHAUS_SERVICE_TOKENS \
             CINEHAUS_SERVICE_TOKEN_PUBLIC CINEHAUS_SERVICE_TOKEN_ADMIN \
             CINEHAUS_SERVICE_TOKEN_POS CINEHAUS_SERVICE_TOKEN_CONTROL; do
        v="$(wert "$k")"
        if [ -n "$v" ]; then ok "env $k set"; else bad "env $k missing/empty"; fi
    done
    pw="$(wert KINO_WEBADMIN_PASSWORD)"
    if [ -n "$pw" ] && [ "${#pw}" -lt 10 ]; then
        bad "KINO_WEBADMIN_PASSWORD shorter than 10 chars"
    fi
else
    bad "env file missing: $ENV_FILE (cp .env.example $ENV_FILE)"
fi

if command -v ss >/dev/null 2>&1; then
    for port in 8090 8091 8092 8093 8094; do
        if ss -ltn 2>/dev/null | grep -q "127.0.0.1:$port "; then
            bad "port 127.0.0.1:$port already in use"
        else
            ok "port 127.0.0.1:$port free"
        fi
    done
else
    ok "ss not installed — port check skipped"
fi

if [ -f "$COMPOSE_FILE" ] && docker compose version >/dev/null 2>&1 && [ -f "$ENV_FILE" ]; then
    if ( cd "$REPO_ROOT" && docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" config >/dev/null 2>&1 ); then
        ok "compose config valid"
    else
        bad "compose config invalid (inspect: docker compose --env-file $ENV_FILE -f $COMPOSE_FILE config)"
    fi
fi

echo "-- preflight: FAIL=$FAIL --"
[ "$FAIL" -eq 0 ]
