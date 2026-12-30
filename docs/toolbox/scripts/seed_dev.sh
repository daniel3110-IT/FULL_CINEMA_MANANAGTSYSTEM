#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# CINEHAUS - seed Dev/Test demo data into the RUNNING quick Docker stack
#
# Usage: bash scripts/seed_dev.sh [--synthetic]
#   --synthetic   additionally run seed_synthetic.php (+40 rows per module,
#                 ID band 50000-79999)
#
# Idempotent (fixed ID bands). Never run against production data.
# Full seeder chain: dev_and_test/tes_seed/seed_all.php (see database/seeds/dev_test/README.md).
# =============================================================================

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
COMPOSE_FILE="$PROJECT_ROOT/docker-compose.dev.yml"

EXTRA=()
if [[ "${1:-}" == "--synthetic" ]]; then
    EXTRA=(--mit-synthetic)
fi

docker compose -f "$COMPOSE_FILE" exec -T web php cli/seed_all.php "${EXTRA[@]}"
echo "[seed] Dev/Test demo data applied (php cli/seed_all.php)."
