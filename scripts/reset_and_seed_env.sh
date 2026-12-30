#!/usr/bin/env bash
# =============================================================================
# CINEHAUS Master-Plan: Reset & Seed einer Umgebung (dev | test)
#
# Usage: ./scripts/reset_and_seed_env.sh [dev|test]
#   dev  -> Images ziehen, Container aktualisieren, Volumes erhalten
#   test -> Container UND Volumes verwerfen (down -v), komplett neu befüllen
#
# Danach laufen: generate_templates.py, seed_nextcloud_data.py,
# seed_dolibarr_products.py, simulate_dolibarr_orders.py (15 Bestellungen).
# Docker wird nativ oder über die Flatpak-Sandbox-Bridge (flatpak-spawn) genutzt.
# =============================================================================
set -euo pipefail

ENV_NAME="${1:-dev}"
case "$ENV_NAME" in
  dev|test) ;;
  *) echo "Usage: $0 [dev|test]"; exit 2 ;;
esac

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(dirname "$SCRIPT_DIR")"
cd "$PROJECT_ROOT"
export CINEMA_ENV="$ENV_NAME"
export PYTHONUNBUFFERED=1

echo "=== CINEHAUS reset_and_seed_env: ENV=$ENV_NAME ==="

# --- Docker-Binary (nativ oder Flatpak-Bridge) --------------------------------
if [ -n "${CINEMA_DOCKER:-}" ]; then
  read -r -a DOCKER <<< "$CINEMA_DOCKER"
elif command -v docker >/dev/null 2>&1 && docker info >/dev/null 2>&1; then
  DOCKER=(docker)
elif command -v flatpak-spawn >/dev/null 2>&1; then
  DOCKER=(flatpak-spawn --host docker)
else
  echo "ERROR: kein docker gefunden (auch keine flatpak-spawn-Bridge)"; exit 1
fi

# --- Compose-Datei aus config_env.py ------------------------------------------
COMPOSE_FILE="${CINEMA_COMPOSE_FILE:-$(python3 - <<'PY'
import sys
sys.path.insert(0, "scripts")
from config_env import CFG
print(CFG["compose_file"])
PY
)}"
if [ ! -f "$COMPOSE_FILE" ]; then
  echo "WARN: $COMPOSE_FILE nicht gefunden – nutze docker-compose.dev.yml"
  COMPOSE_FILE="docker-compose.dev.yml"
fi
echo "--- Compose-Datei: $COMPOSE_FILE"

if [ "$ENV_NAME" = "test" ]; then
  echo "--- TEST: Container und Volumes verwerfen (down -v)"
  "${DOCKER[@]}" compose -f "$COMPOSE_FILE" down -v || true
else
  echo "--- DEV: Images aktualisieren, persistente Volumes bleiben erhalten"
  "${DOCKER[@]}" compose -f "$COMPOSE_FILE" pull --ignore-pull-failures || true
fi

echo "--- Container starten / aktualisieren"
"${DOCKER[@]}" compose -f "$COMPOSE_FILE" up -d --build

echo "--- Phase 1: Templates (Branding + 80 Abteilungsdateien)"
python3 scripts/generate_templates.py

echo "--- Phase 3: Nextcloud (Talk / Deck / Mail, 100% Deutsch)"
python3 scripts/seed_nextcloud_data.py

echo "--- Phase 2b: Nextcloud Team-Ordner (Team Folders) + 3 Fachdateien/Gruppe"
python3 scripts/setup_nextcloud_teamfolders.py

echo "--- Phase 4a: Dolibarr Produktkatalog (4 Kategorien)"
python3 scripts/seed_dolibarr_products.py

echo "--- Phase 4b: Dolibarr Misch-Simulator (15 Testbestellungen)"
python3 scripts/simulate_dolibarr_orders.py --orders 15

echo "=== FERTIG: Umgebung $ENV_NAME neu befüllt (100% Deutsch) ==="
