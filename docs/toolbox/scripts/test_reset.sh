#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# CINEHAUS - tear down the quick Dev/Test stack and re-create it from scratch
#
# Usage: bash scripts/test_reset.sh [--clean | --with-demo]
#   Removes the containers AND the named volume (quickdev-db-data), then runs
#   scripts/test_setup.sh with the same mode.
#
# DESTRUCTIVE: all data in the quick-dev database volume is deleted.
# =============================================================================

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$PROJECT_ROOT/docker-compose.dev.yml"
MODE="${1:---clean}"

echo "[reset] stopping quick dev stack and removing volumes..."
docker compose -f "$COMPOSE_FILE" down -v

echo "[reset] re-creating fresh environment ($MODE)..."
exec bash "$PROJECT_ROOT/scripts/test_setup.sh" "$MODE"
