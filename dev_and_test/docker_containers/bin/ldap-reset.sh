#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – LDAP-Bootstrap neu aufsetzen (Rev. 40)
#
# Symptom:
#   docker compose up -d --build ... bricht ab mit
#   "dependency failed to start: container cinemagsys-ldap is unhealthy"
#
# Ursache in der Praxis: ein ldap_data-/ldap_config-Volume aus einem frueheren
# (abgebrochenen) Bootstrap. Das osixia-Image importiert die LDIFs NUR beim
# ersten Start (leeres Volume). Ist das Volume halb initialisiert, bleibt die
# Basis-Suche des Healthchecks (dc=cinehaus,dc=local) dauerhaft ohne Ergebnis
# (Exit 32) und der Container wird "unhealthy".
#
# Dieses Skript entfernt NUR die beiden LDAP-Volumes (reine Demo-Daten),
# rendert die LDIFs neu und startet ldap frisch. Es ist der dokumentierte
# Ersatz fuer:
#   docker compose rm -sf ldap &&
#   docker volume rm cinehaus-dev_ldap_data cinehaus-dev_ldap_config
#
# Aufruf:  bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes
# Ohne --yes wird nur angezeigt, was passieren wuerde.
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Rev. 92: compose project = cinemagsys-dev (compose `name:`), volume keys
# cinemagsys_ldap_data / cinemagsys_ldap_config -> docker prefixes them with
# the project name. (The former cinehaus-dev_ldap_* names were stale leftovers.)
PROJECT="cinemagsys-dev"
CONTAINER="cinemagsys-ldap"
VOLUMES=("${PROJECT}_cinemagsys_ldap_data" "${PROJECT}_cinemagsys_ldap_config")
BESTAETIGT=0

info() { printf '[ldap-reset] %s\n' "$*"; }
fehl() { printf '[ldap-reset] FEHLER: %s\n' "$*" >&2; exit 1; }

for arg in "$@"; do
    case "$arg" in
        --yes|-y) BESTAETIGT=1 ;;
        -h|--help)
            printf 'Aufruf: bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes\n'
            exit 0
            ;;
        *) fehl "unbekannte Option: $arg (erlaubt: --yes)" ;;
    esac
done

command -v docker >/dev/null 2>&1 || fehl "docker nicht im PATH"
[ -f "$DEV_DIR/.env" ] || fehl "$DEV_DIR/.env fehlt (cp .env.example .env)"
[ -f "$DEV_DIR/bin/ldap-render.sh" ] || fehl "$DEV_DIR/bin/ldap-render.sh fehlt"

if [ "$BESTAETIGT" -ne 1 ]; then
    info "Trockenlauf – es wird nichts veraendert. Ausfuehren mit: --yes"
    info "Entfernt: Container $CONTAINER und Volumes ${VOLUMES[*]}"
    info "Danach:   LDIF-Render + 'docker compose --profile identity up -d --build ldap'"
    exit 0
fi

cd "$DEV_DIR"

info "Entferne Container $CONTAINER ..."
docker compose --profile identity rm -sf ldap >/dev/null 2>&1 || true

for volume in "${VOLUMES[@]}"; do
    if docker volume inspect "$volume" >/dev/null 2>&1; then
        docker volume rm "$volume" >/dev/null
        info "Volume geloescht: $volume"
    else
        info "Volume nicht vorhanden: $volume"
    fi
done

info "Rendere LDIFs neu ..."
bash "$DEV_DIR/bin/ldap-render.sh"

info "Starte ldap neu (Bootstrap laeuft beim leeren Volume) ..."
docker compose --profile identity up -d --build ldap

info "Warte auf 'healthy' (max. 180 s) ..."
status=""
for ((i = 0; i < 60; i++)); do
    sleep 3
    status="$(docker inspect -f \
        '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' \
        "$CONTAINER" 2>/dev/null || echo missing)"
    [ "$status" = "healthy" ] && break
    if [ "$status" = "exited" ] || [ "$status" = "dead" ]; then
        break
    fi
done

if [ "$status" != "healthy" ]; then
    printf '%s\n' "[ldap-reset] FEHLER: ldap ist nicht healthy (Status: $status)." >&2
    printf '%s\n' "[ldap-reset] Letzte Logzeilen:" >&2
    docker compose logs --no-color --tail 80 ldap >&2 || true
    exit 1
fi

info "ldap ist healthy. Naechster Schritt:"
info "  cd dev_and_test/docker_containers && docker compose --profile identity up -d lam"
