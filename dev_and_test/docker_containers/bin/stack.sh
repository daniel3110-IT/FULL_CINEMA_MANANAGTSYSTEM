#!/usr/bin/env bash
# =============================================================================
# CINEHAUS — all-in-one Dev/Test stack manager (Rev. 87)
#
# Usage:  bash dev_and_test/docker_containers/bin/stack.sh <start|stop|clean|status|help>
#
#   start   legacy cleanup + LDAP LDIF render + docker compose --profile sso
#           --profile nextcloud --profile erp up -d --build + post-start
#           bootstrap (blueprints + OpenLDAP login, Rev. 101) + status + HTTP
#           checks (:8081 :8098 :8099 :8100 :9000 :8080 :8092 :8093)
#   stop    docker compose --profile "*" down --remove-orphans     (volumes kept)
#   clean   docker compose --profile "*" down --remove-orphans -v  (WIPES volumes)
#   status  docker compose ps                                      (read-only)
#   help    this text
#
# The script resolves dev_and_test/docker_containers from its own location
# (BASH_SOURCE[0]) — it works from any cwd, after repo moves or folder renames.
# Dev/Test only. Strict lifecycle: mutations only via docker compose.
# =============================================================================
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DEV_DIR="$(cd "$SCRIPT_DIR/.." && pwd)"
SCRIPT_NAME="$(basename "${BASH_SOURCE[0]}")"

# --- helpers -----------------------------------------------------------------
info() { printf '[stack] %s\n' "$*"; }
warn() { printf '[stack] WARN: %s\n' "$*" >&2; }

usage() {
    cat <<EOF
CINEHAUS stack manager — ${DEV_DIR}

Usage: bash ${SCRIPT_NAME} <command>

Commands:
  start    Clean up legacy cinehaus-apps orphans + legacy 'web', render LDAP
           LDIFs (bin/preflight.sh), docker compose --profile sso
           --profile nextcloud --profile erp up -d --build, print docker
           compose ps and HTTP checks (:8081 :8098 :8099 :8100 :9000
           :8080 :8092 Dolibarr :8093 Invoice Ninja).
  core     Rev. 123: Core Only — start ONLY the profile-free core services
           (db, core-api, public-web, admin-suite, pos-kiosk, cinema-control,
           kiosk-display) without sso/nextcloud/erp/mail/sim. COMPOSE_PROFILES
           is cleared for this invocation + explicit service names.
  stop     docker compose --profile "*" down --remove-orphans
           (containers + networks removed; volumes KEPT).
  clean    docker compose --profile "*" down --remove-orphans -v
           (containers + networks + volumes removed — DESTRUCTIVE).
  status   docker compose ps (read-only).
  help     Show this help.

Examples:
  bash dev_and_test/docker_containers/bin/stack.sh start
  bash dev_and_test/docker_containers/bin/stack.sh core
  bash dev_and_test/docker_containers/bin/stack.sh stop
  bash dev_and_test/docker_containers/bin/stack.sh clean
  bash dev_and_test/docker_containers/bin/stack.sh status
EOF
}

require_docker() {
    if ! command -v docker >/dev/null 2>&1; then
        warn "docker CLI not found in PATH."
        exit 1
    fi
    if ! docker compose version >/dev/null 2>&1; then
        warn "docker compose plugin not available."
        exit 1
    fi
}

# --- commands -----------------------------------------------------------------
cmd_start() {
    require_docker
    cd "$DEV_DIR"

    # 1) Rev. 87 migration cleanup: the old apps-split project (cinehaus-apps)
    #    used the same container names — remove those orphans via compose.
    info "Cleaning up legacy cinehaus-apps orphan containers (if any) ..."
    local tmp_compose
    tmp_compose="$(mktemp "${TMPDIR:-/tmp}/cinehaus-empty-compose.XXXXXX")"
    printf 'services: {}\n' > "$tmp_compose"
    if docker compose -p cinehaus-apps -f "$tmp_compose" down --remove-orphans \
        >/dev/null 2>&1; then
        info "Legacy cinehaus-apps containers removed."
    else
        info "No legacy cinehaus-apps containers to remove (ok)."
    fi
    rm -f "$tmp_compose"

    # 2) stop the legacy monolith (profile legacy-web) if it is still running
    info "Stopping legacy monolith 'web' (profile legacy-web) if present ..."
    docker compose --profile legacy-web stop web >/dev/null 2>&1 \
        || info "legacy 'web' is not running (ok)."

    # 3) preflight: renders the LDAP bootstrap LDIFs (needed for the ldap build)
    info "Running preflight (LDAP LDIF render + env checks) ..."
    if ! bash "$SCRIPT_DIR/preflight.sh"; then
        warn "preflight.sh failed — fix the reported issues and re-run 'start'."
        exit 1
    fi

    # 4) start / rebuild the full stack: db -> ldap + 5 apps split + authentik x4
    # Rev. 94: NEXTCLOUD (:8080) and ERP (erp-db + Dolibarr :8092 + Invoice
    # Ninja :8093) profiles are started too — previously only `sso` was passed,
    # so Dolibarr/Invoice Ninja stayed unreachable after a fresh start
    # (ERR_CONNECTION_REFUSED on :8092/:8093).
    info "docker compose --profile sso --profile nextcloud --profile erp --profile mail up -d --build"
    docker compose --profile sso --profile nextcloud --profile erp --profile mail up -d --build

    # 4b) Rev. 101: automatic post-start bootstrap — identical to the
    #     ContainerControl hook: Authentik blueprints re-applied + OpenLDAP
    #     login settings (Nextcloud user_ldap, Dolibarr LDAP + users, Invoice
    #     Ninja OIDC pointer, /etc/hosts). Idempotent; the script waits for the
    #     containers' readiness itself. Skip with CINEHAUS_SKIP_POST_BOOTSTRAP=1.
    if [ "${CINEHAUS_SKIP_POST_BOOTSTRAP:-0}" != "1" ]; then
        info "Post-start bootstrap (blueprints + OpenLDAP login) ..."
        bash "$SCRIPT_DIR/ldap-login-provision.sh" \
            || warn "post-start bootstrap returned non-zero (details above)."
    else
        info "Post-start bootstrap skipped (CINEHAUS_SKIP_POST_BOOTSTRAP=1)."
    fi

    # 5) read-only status
    docker compose ps

    # 6) HTTP checks
    info "HTTP checks:"
    if command -v curl >/dev/null 2>&1; then
        local url line
        for url in \
            "http://localhost:8081/" \
            "http://localhost:8098/" \
            "http://localhost:8099/" \
            "http://localhost:8100/" \
            "http://localhost:9000/-/health/live/" \
            "http://localhost:8080/status.php" \
            "http://localhost:8092/" \
            "http://localhost:8093/"; do
            line="$(curl -sI --max-time 5 "$url" 2>/dev/null | head -1 || true)"
            if [ -n "$line" ]; then
                printf '  %-42s %s\n' "$url" "$line"
            else
                printf '  %-42s (no response)\n' "$url"
            fi
        done
    else
        info "curl not found — skipping HTTP checks."
    fi
    info "Done."
}

cmd_stop() {
    require_docker
    cd "$DEV_DIR"
    info "Stopping and removing containers + networks (all profiles, volumes KEPT) ..."
    docker compose --profile "*" down --remove-orphans
}

# --- core-only (Rev. 123): start ONLY the profile-free core services ----------
# Core independence: the 7 core services carry NO profiles and depend ONLY on
# db (service_healthy). An empty COMPOSE_PROFILES overrides the .env default
# (sso,nextcloud,erp,mail) for this invocation, and the explicit service list
# guarantees no other container starts.
cmd_core() {
    require_docker
    cd "$DEV_DIR"

    info "Running preflight (env checks + integration network) ..."
    if ! bash "$SCRIPT_DIR/preflight.sh"; then
        warn "preflight.sh failed — fix the reported issues and re-run 'core'."
        exit 1
    fi

    info "docker compose up -d --build (Core Only — no sso/nextcloud/erp/mail/sim)"
    COMPOSE_PROFILES= docker compose up -d --build \
        db core-api public-web admin-suite pos-kiosk cinema-control kiosk-display

    docker compose ps
    info "Core Only is up: :8081 :8097 :8098 :8099 :8100 :8101 (db internal)."
}

cmd_clean() {
    require_docker
    cd "$DEV_DIR"
    info "FULL RESET: containers + networks + VOLUMES (all profiles) ..."
    docker compose --profile "*" down --remove-orphans -v
}

cmd_status() {
    require_docker
    cd "$DEV_DIR"
    docker compose ps
}

# --- dispatch -----------------------------------------------------------------
case "${1:-help}" in
    start)          cmd_start ;;
    core)           cmd_core ;;
    stop)           cmd_stop ;;
    clean)          cmd_clean ;;
    status)         cmd_status ;;
    help|-h|--help) usage ;;
    *)
        warn "Unknown command: ${1:-}"
        usage
        exit 2
        ;;
esac
