#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — Rev. 108: demo seeding for the external services
#
# One command to seed realistic demo data into the dev stack services:
#   1) Nextcloud  — clean the old demo band + seed ~75 objects
#                   (8 folders · 40 files · 15 Talk messages · 12 mails)
#   2) Dolibarr   — vertical master data (company, products, contacts, warehouse)
#   3) Invoice Ninja — 50 demo invoices (DEMO-2026-0001 … DEMO-2026-0050)
#
# Each step is idempotent. Requires the services to be running
# (docker compose --profile nextcloud --profile erp --profile mail up -d).
#
# Usage:  bash dev_and_test/docker_containers/bin/seed_demo_services.sh [--no-mail]
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
TOOLS_DIR="$(cd "${STACK_DIR}/../tools_dev" && pwd)"
log() { printf '[seed-demo-services] %s\n' "$*"; }

command -v python3 >/dev/null 2>&1 || { log "FEHLER: python3 fehlt."; exit 1; }

log "1/3 Nextcloud (Cleanup + ~75 Objekte mit echten Inhalten) ..."
python3 "${TOOLS_DIR}/seed_nextcloud_demo.py" "$@" || log "WARN: Nextcloud-Seed meldete einen Fehler."

log "2/3 Dolibarr (Firma, Produkte, Kontakte, Lager) ..."
python3 "${TOOLS_DIR}/seed_dolibarr_demo.py" || log "WARN: Dolibarr-Seed meldete einen Fehler."

log "3/3 Invoice Ninja (50 Rechnungen) ..."
python3 "${TOOLS_DIR}/seed_invoiceninja_demo.py" || log "WARN: Invoice-Ninja-Seed meldete einen Fehler."

log "Fertig. Zusammenfassung siehe Ausgabe oben."
