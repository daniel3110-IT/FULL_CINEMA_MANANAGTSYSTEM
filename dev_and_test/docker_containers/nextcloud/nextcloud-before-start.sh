#!/bin/bash
# CINEHAUS – Nextcloud zero-touch provisioning hook (Rev. 51)
# Runs in /docker-entrypoint-hooks.d/before-starting/ on every container start.
# Idempotent: safe for repeated restarts.
set -uo pipefail
OCC="php occ"
log() { echo "[cinehaus-nc-hook] $*"; }

# Wait for Nextcloud to be installed/configured
if ! $OCC status >/dev/null 2>&1; then
  log "Nextcloud not installed yet – skipping provisioning."
  exit 0
fi

# --- Apps: install + enable idempotently ------------------------------------
for app in mail richdocuments deck; do
  if $OCC app:list 2>/dev/null | grep -q "^  - $app:"; then
    $OCC app:enable "$app" >/dev/null 2>&1 || true
  else
    $OCC app:install "$app" >/dev/null 2>&1 || true
    $OCC app:enable "$app" >/dev/null 2>&1 || true
    log "installed+enabled app: $app"
  fi
done

# --- richdocuments (Collabora on internal :9980) ---------------------------
$OCC config:app:set richdocuments wopi_url --value="http://collabora:9980" >/dev/null 2>&1 || true   # dev: no SSL on collabora
$OCC config:app:set richdocuments public_wopi_url --value="http://localhost:9980" >/dev/null 2>&1 || true
log "richdocuments wopi_url -> http://collabora:9980 (dev, no SSL)"

# --- Memcache: APCu local + Redis distributed/locking ----------------------
$OCC config:system:set memcache.local --value='\OC\Memcache\APCu' >/dev/null 2>&1 || true
$OCC config:system:set memcache.distributed --value='\OC\Memcache\Redis' >/dev/null 2>&1 || true
$OCC config:system:set memcache.locking --value='\OC\Memcache\Redis' >/dev/null 2>&1 || true
log "memcache local=APCu distributed/locking=Redis"

# --- 7-warnings hardening (idempotent) --------------------------------------
$OCC config:system:set default_phone_region --value="DE" >/dev/null 2>&1 || true
$OCC config:system:set maintenance_window_start --type=integer --value=1 >/dev/null 2>&1 || true
$OCC config:system:set overwriteprotocol --value="http"   # dev loopback (prod hinter TLS-Proxy: https) >/dev/null 2>&1 || true
$OCC config:system:set overwritehost --value="localhost:8080" >/dev/null 2>&1 || true
$OCC config:system:set trusted_proxies 0 --value="127.0.0.1" >/dev/null 2>&1 || true
# SMTP -> Stalwart Mail on new >8000 port (8025)
$OCC config:system:set mail_smtpmode --value="smtp" >/dev/null 2>&1 || true
$OCC config:system:set mail_smtphost --value="stalwart-mail" >/dev/null 2>&1 || true
$OCC config:system:set mail_smtpport --value="8025" >/dev/null 2>&1 || true
$OCC config:system:set mail_smtpauth --type=boolean --value=false >/dev/null 2>&1 || true
$OCC config:system:delete mail_smtpauthtype >/dev/null 2>&1 || true
$OCC config:system:set mail_from_address --value="nextcloud" >/dev/null 2>&1 || true
$OCC config:system:set mail_domain --value="cinehaus.local" >/dev/null 2>&1 || true
log "mail -> smtp stalwart-mail:8025, phone DE, maintenance 01:00 UTC, http overwrite (dev)"

# --- HSTS header (mounted Apache conf: /etc/apache2/conf-enabled/cinehaus-hsts.conf)
log "HSTS header provided by mounted Apache conf (apache-hsts.conf)"

# --- Rev. 106l: Nextcloud Mail ↔ Stalwart (dev self-signed TLS) --------------
# The Stalwart plan uses a self-signed certificate (no ACME in Dev), so the
# Mail app must not verify TLS peers. Both IMAP/SMTP factories honour
# app.mail.verify-tls-peer (documented NC Mail setting, default true).
$OCC config:system:set app.mail.verify-tls-peer --type=boolean --value=false >/dev/null 2>&1 || true
log "app.mail.verify-tls-peer=false (dev: Stalwart self-signed)"

log "zero-touch provisioning complete"
