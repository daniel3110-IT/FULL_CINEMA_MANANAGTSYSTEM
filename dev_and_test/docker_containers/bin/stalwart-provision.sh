#!/usr/bin/env bash
# =============================================================================
# stalwart-provision.sh — Rev. 106l: wizard-less Stalwart v1.3 provisioning
#
# Stalwart v1.3 keeps its configuration in the data store and normally needs
# the setup wizard on first start (bootstrap mode, temporary admin password in
# the container log). This script performs that setup automatically:
#
#   1) seeds /etc/stalwart/config.json in the stalwart_config volume
#      (RocksDB data store at /var/lib/stalwart/)
#   2) starts the container in recovery mode (STALWART_RECOVERY_MODE=1) with
#      the pinned recovery administrator admin:<STALWART_RECOVERY_ADMIN_PASS>
#   3) applies the declarative plan stalwart/plan.ndjson with stalwart-cli:
#        - Directory "Ldap" → OpenLDAP (all cinehaus.local employees, bind auth;
#          bind password via env LDAP_BIND_PASSWORD = LDAP_ADMIN_PASS)
#        - Authentication.directoryId → that directory
#        - Domain cinehaus.local (manual cert/DNS, automatic DKIM)
#        - SystemSettings.defaultDomainId + defaultHostname mail.cinehaus.local
#        - NetworkListeners: smtp :25, submission :587, smtps :465, imaps :993,
#          http :8080 (healthz / management)
#   4) restarts in normal mode → SMTP/IMAP are live (host 8025/8587/8465/8993)
#
# Idempotent: skips the bootstrap when config.json already exists in the volume.
# The stalwart-cli binary is downloaded once to stalwart/.cache/ (official
# GitHub release, pinned version).
#
# Usage (host, needs docker):  bash dev_and_test/docker_containers/bin/stalwart-provision.sh
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STACK_DIR="$(cd "${SCRIPT_DIR}/.." && pwd)"
ENV_FILE="${STACK_DIR}/.env"
PLAN_FILE="${STACK_DIR}/stalwart/plan.ndjson"
CONFIG_SRC="${STACK_DIR}/stalwart/config.json"
CACHE_DIR="${STACK_DIR}/stalwart/.cache"
CLI_VERSION="${STALWART_CLI_VERSION:-v1.0.14}"
HTTP_PORT="${STALWART_HTTP_HOST_PORT:-8091}"

log() { printf '[stalwart-provision] %s\n' "$*"; }

cd "${STACK_DIR}" || exit 1
if [[ -f "${ENV_FILE}" ]]; then
    # shellcheck disable=SC1090
    set -a; source "${ENV_FILE}"; set +a
fi

ADMIN_PASS="${STALWART_RECOVERY_ADMIN_PASS:-}"
if [[ -z "${ADMIN_PASS}" ]]; then
    log "STALWART_RECOVERY_ADMIN_PASS fehlt in .env – übersprungen."
    exit 0
fi
if ! command -v docker >/dev/null 2>&1; then
    log "docker nicht verfügbar – übersprungen."
    exit 0
fi

COMPOSE=(docker compose --profile mail)

ensure_cli() {
    [[ -x "${CACHE_DIR}/stalwart-cli" ]] && return 0
    local arch="x86_64"
    case "$(uname -m)" in aarch64|arm64) arch="aarch64" ;; esac
    mkdir -p "${CACHE_DIR}"
    local url="https://github.com/stalwartlabs/cli/releases/download/${CLI_VERSION}/stalwart-cli-${arch}-unknown-linux-gnu.tar.xz"
    log "Lade stalwart-cli ${CLI_VERSION} (${arch}) …"
    curl -fsSL "${url}" -o "${CACHE_DIR}/cli.txz" || return 1
    tar -xJf "${CACHE_DIR}/cli.txz" -C "${CACHE_DIR}" || return 1
    local bin
    bin="$(find "${CACHE_DIR}" -maxdepth 2 -type f -name stalwart-cli | head -1)"
    [[ -n "${bin}" ]] || return 1
    chmod +x "${bin}" && ln -sf "${bin}" "${CACHE_DIR}/stalwart-cli"
}

wait_http() {
    local i
    for i in $(seq 1 60); do
        if curl -fsS -m 3 "http://127.0.0.1:${HTTP_PORT}/healthz/live" >/dev/null 2>&1; then
            return 0
        fi
        sleep 2
    done
    return 1
}

wait_smtp() {
    local i
    for i in $(seq 1 45); do
        if (exec 3<>/dev/tcp/127.0.0.1/8025) 2>/dev/null; then
            exec 3>&- 3<&- 2>/dev/null || true
            return 0
        fi
        sleep 2
    done
    return 1
}

# --- welcome-mail seeding: provisions ALL LDAP mailboxes (JIT on delivery) ----
# Stalwart creates a local account + mailbox the first time a message arrives
# for an LDAP address. seed_stalwart_mailboxes.py sends one welcome mail per
# OpenLDAP employee via submission (8587) → every account exists afterwards.
seed_welcome() {
    [[ "${STALWART_SKIP_WELCOME:-0}" == "1" ]] && return 0
    local tool="${STACK_DIR}/../tools_dev/seed_stalwart_mailboxes.py"
    command -v python3 >/dev/null 2>&1 || return 0
    [[ -f "${tool}" ]] || return 0
    mkdir -p "${CACHE_DIR}"
    log "Welcome-Mail-Seeding (alle LDAP-Postfächer) läuft im Hintergrund → stalwart/.cache/welcome-seed.log"
    nohup python3 "${tool}" >> "${CACHE_DIR}/welcome-seed.log" 2>&1 &
}

# --- 0) already configured? --------------------------------------------------
if "${COMPOSE[@]}" run --rm -T --no-deps --entrypoint sh stalwart-mail \
        -c 'test -f /etc/stalwart/config.json' >/dev/null 2>&1; then
    log "Bereits initialisiert (config.json vorhanden) – stelle Betrieb sicher."
    "${COMPOSE[@]}" up -d stalwart-mail >/dev/null 2>&1 \
        || log "WARN: 'docker compose up -d stalwart-mail' meldete einen Fehler."
    seed_welcome
    exit 0
fi

# --- 1) seed config.json -----------------------------------------------------
# /etc/stalwart does not exist in the image (the volume mount creates it as
# root:root), so write as root once and hand the directories to the service
# user "stalwart" (the server runs as USER stalwart).
log "1/4 config.json in den Volume cinemagsys_stalwart_config schreiben …"
"${COMPOSE[@]}" run --rm -T --no-deps --user 0:0 --entrypoint sh stalwart-mail \
    -c 'cat > /etc/stalwart/config.json && chown stalwart:stalwart /etc/stalwart /etc/stalwart/config.json && chown -R stalwart:stalwart /var/lib/stalwart' \
    < "${CONFIG_SRC}" \
    || { log "FEHLER: config.json konnte nicht geschrieben werden."; exit 1; }

# --- 2) start in recovery mode ------------------------------------------------
log "2/4 Recovery-Modus starten (STALWART_RECOVERY_MODE=1) …"
STALWART_RECOVERY_MODE=1 "${COMPOSE[@]}" up -d stalwart-mail >/dev/null 2>&1 \
    || { log "FEHLER: Start im Recovery-Modus fehlgeschlagen."; exit 1; }
if ! wait_http; then
    log "FEHLER: Recovery-Listener antwortet nicht auf 127.0.0.1:${HTTP_PORT}."
    exit 1
fi

ensure_cli || { log "FEHLER: stalwart-cli konnte nicht geladen werden."; exit 1; }

# --- 3) apply the declarative plan --------------------------------------------
log "3/4 Deklarativen Plan anwenden (stalwart/plan.ndjson) …"
"${CACHE_DIR}/stalwart-cli" --url "http://127.0.0.1:${HTTP_PORT}" \
    --user admin --password "${ADMIN_PASS}" \
    apply --file "${PLAN_FILE}" \
    || { log "FEHLER: stalwart-cli apply schlug fehl (siehe Ausgabe oben)."; exit 1; }

# --- 4) restart in normal mode ------------------------------------------------
log "4/4 Neustart im Normalbetrieb …"
STALWART_RECOVERY_MODE=0 "${COMPOSE[@]}" up -d stalwart-mail >/dev/null 2>&1 || true
if wait_smtp; then
    log "Stalwart läuft: SMTP 8025 · Submission 8587 · SMTPS 8465 · IMAPS 8993 · HTTP 8091."
else
    log "WARN: SMTP 8025 antwortet noch nicht (Erststart braucht ggf. ~30 s)."
fi
seed_welcome
log "Fertig."
