#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — one-command bootstrap (Rev. 123, F-183)
#
# stack + seed + sims + smoke test (Dev/Test only, no production touch).
# Usage:  bash dev_and_test/bootstrap.sh
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

step() { printf '\n[bootstrap] %s\n' "$*"; }

step "1/5 preflight"
bash dev_and_test/docker_containers/bin/preflight.sh

step "2/5 stack up (COMPOSE_PROFILES from .env: sso,nextcloud,erp)"
( cd dev_and_test/docker_containers && docker compose up -d --build )

step "3/5 seed (idempotent seed_all.php in the admin suite container)"
for _ in $(seq 1 30); do
    if docker exec cinemagsys-admin-suite true >/dev/null 2>&1; then
        break
    fi
    sleep 5
done
docker exec cinemagsys-admin-suite php cli/seed_all.php

step "4/5 simulation fleet up (profile sim -> 11 bundles)"
bash dev_and_test/simulations/simctl.sh fleet up all

step "5/5 smoke test (public web :8081) + sim mode status"
sleep 15
bash dev_and_test/tests/smoke.sh http://localhost:8081
bash dev_and_test/simulations/simctl.sh mode-status

printf '\n[bootstrap] complete — stack, seed, sim fleet and smoke verified.\n'
