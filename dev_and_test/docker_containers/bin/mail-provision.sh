#!/usr/bin/env bash
# =============================================================================
# mail-provision.sh — Rev. 106g: Nextcloud Mail ↔ Stalwart auto-provisioning
#
#   - enables the Nextcloud `mail` app
#   - creates the mail-account provisioning config for cinehaus.local
#     (IMAP/SMTP → stalwart-mail container) so every user gets the Stalwart
#     mailbox automatically when opening Mail
#   - runs mail:provisioning:apply to provision all existing users right away
#
# Verified occ API (nextcloud/mail, lib/Command/CreateProvisioning.php):
#   occ mail:provisioning:create --provisioning-domain=… --email-template=…
#       --imap-user=… --imap-host=… --imap-port=993 --imap-ssl-mode=ssl
#       --smtp-user=… --smtp-host=… --smtp-port=465 --smtp-ssl-mode=ssl
#       [--no-sieve] [--no-ldap-aliases] [--no-master-password]
#   occ mail:provisioning:apply  → provisions all users immediately
#
# Without a master password the user's Nextcloud login password is used for
# IMAP/SMTP (stored/updated whenever the user opens Mail). Users who only sign
# in via OIDC SSO have no Nextcloud password → Mail provisioning needs a
# Nextcloud/LDAP login (or a master password) for those accounts.
#
# Usage (host, idempotent, Dev/Test):  bash dev_and_test/docker_containers/bin/mail-provision.sh
# =============================================================================
set -uo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CONTAINER="${NC_CONTAINER:-cinemagsys-nextcloud}"
MAIL_DOMAIN="${MAIL_DOMAIN:-cinehaus.local}"
IMAP_HOST="${MAIL_IMAP_HOST:-stalwart-mail}"
IMAP_PORT="${MAIL_IMAP_PORT:-993}"
SMTP_HOST="${MAIL_SMTP_HOST:-stalwart-mail}"
SMTP_PORT="${MAIL_SMTP_PORT:-465}"

log() { printf '[mail-provision] %s\n' "$*"; }

occ() { docker exec -u www-data "${CONTAINER}" php occ "$@"; }

if ! docker inspect "${CONTAINER}" >/dev/null 2>&1; then
    log "Nextcloud container not running – skipped."
    exit 0
fi

log "Enabling Nextcloud mail app …"
occ app:enable mail >/dev/null 2>&1 || true

if ! occ list mail 2>/dev/null | grep -q 'mail:provisioning:create'; then
    log "mail:provisioning:create not available (older Mail app) – skipped."
    exit 0
fi

PROV_ARGS=(
    --provisioning-domain="${MAIL_DOMAIN}"
    --email-template='%EMAIL%'
    --imap-user='%EMAIL%'
    --imap-host="${IMAP_HOST}" --imap-port="${IMAP_PORT}" --imap-ssl-mode=ssl
    --smtp-user='%EMAIL%'
    --smtp-host="${SMTP_HOST}" --smtp-port="${SMTP_PORT}" --smtp-ssl-mode=ssl
    --no-sieve --no-ldap-aliases --no-master-password
)

log "Creating provisioning config (${MAIL_DOMAIN} → ${IMAP_HOST}:${IMAP_PORT} / ${SMTP_HOST}:${SMTP_PORT}) …"
if occ mail:provisioning:create "${PROV_ARGS[@]}" >/dev/null 2>&1; then
    log "Provisioning config created."
else
    log "Create reported an error (config may already exist) – trying update …"
    occ mail:provisioning:update "${PROV_ARGS[@]}" >/dev/null 2>&1 \
        || log "NOTE: provisioning config already present or update needs an id – see 'occ mail:provisioning:update --help'."
fi

log "Applying provisioning to all users (mail:provisioning:apply) …"
occ mail:provisioning:apply 2>&1 | tail -2 || log "WARN: mail:provisioning:apply reported errors"
log "Done. Nextcloud → Mail should now show the Stalwart account for cinehaus.local users."
