#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – natives LAMP-Setup auf Ubuntu (Rev. 36: PHP 8.5)
#
# Installiert & härtet: Apache2 (mod_rewrite/headers/deflate), MariaDB
# (Server + Client), PHP 8.5 (CLI + mod_php) mit allen für CINEHAUS nötigen
# Modulen sowie imagick (apt, sonst PECL-Fallback).
#
#Aufruf:   bash tools/install_lamp_ubuntu.sh
# Hinweis: benötigt sudo-Rechte; niemals mit secrets in globalen Env-Dateien –
#          Projekt-Secrets gehören ausschliesslich in .env (repo-root).
# =============================================================================
set -euo pipefail

PHP_VER="8.5"          # CINEHAUS läuft durchgehend auf PHP 8.5 (Rev. 36)
SURY_PPA="ppa:ondrej/php"   # offizielle PHP-PPA – PHP 8.5 ist darin

log()  { printf '\n\033[1;32m==>\033[0m %s\n' "$*"; }
warn() { printf '\n\033[1;33m[!]\033[0m %s\n' "$*"; }

if [[ $EUID -ne 0 ]]; then
    SUDO="sudo"
else
    SUDO=""
fi

# ---------------------------------------------------------------- 1) PPA --
log "Sury-PPA einbinden (PHP ${PHP_VER} ist nicht in den Ubuntu-Repos)"
$SUDO apt-get update -y
$SUDO apt-get install -y software-properties-common ca-certificates curl gnupg
if ! apt-cache policy "php${PHP_VER}-cli" 2>/dev/null | grep -q Candidate; then
    $SUDO add-apt-repository -y "$SURY_PPA"
    $SUDO apt-get update -y
fi

# ------------------------------------------------- 2) Apache + MariaDB --
log "Apache2, MariaDB-Server/-Client und PHP ${PHP_VER} installieren"
$SUDO apt-get install -y \
    apache2 \
    mariadb-server mariadb-client \
    "libapache2-mod-php${PHP_VER}" \
    "php${PHP_VER}-cli" "php${PHP_VER}-mysql" "php${PHP_VER}-mysqli" \
    "php${PHP_VER}-curl" "php${PHP_VER}-mbstring" "php${PHP_VER}-xml" \
    "php${PHP_VER}-gd" "php${PHP_VER}-zip" "php${PHP_VER}-intl" \
    "php${PHP_VER}-ldap" "php${PHP_VER}-bcmath" "php${PHP_VER}-opcache"

# ------------------------------------------------------- 3) Apache-Mods --
log "Apache-Module aktivieren (rewrite, headers, deflate)"
$SUDO a2enmod rewrite headers deflate
$SUDO apachectl configtest

# ----------------------------------------------------------- 4) imagick --
log "imagick installieren (apt-Variante, sonst PECL-Fallback)"
if $SUDO apt-get install -y "php${PHP_VER}-imagick" 2>/dev/null; then
    log "imagick via apt installiert."
else
    warn "php${PHP_VER}-imagick nicht in den Repos – baue via PECL."
    $SUDO apt-get install -y "php${PHP_VER}-dev" build-essential \
        libmagickwand-dev file
    printf '\n' | $SUDO pecl install imagick || {
        warn "PECL-Build fehlgeschlagen – imagick übersprungen (optional)."
        exit 0
    }
    $SUDO phpenmod imagick
fi

# ----------------------------------------------------------- 5) Härtung --
log "Grund-Härtung: ServerSignature/Options, MariaDB-Bound-Check"
# Apache: Signatur + Directory-Listing global aus
if $SUDO grep -rq 'ServerSignature Off' /etc/apache2/ 2>/dev/null; then
    log "Härtung schon vorhanden – übersprungen."
else
    $SUDO tee /etc/apache2/conf-available/cinehaus-hardening.conf >/dev/null <<'EOF'
# CINEHAUS-Härtung (lokal) – Rev. 36
ServerTokens Prod
ServerSignature Off
<Directory />
    Options -Indexes -FollowSymLinks
    AllowOverride None
    Require all denied
</Directory>
EOF
    $SUDO a2enconf cinehaus-hardening
    $SUDO apachectl configtest
fi

# MariaDB: nur Localhost-Lauschen (falls nicht schon konfiguriert)
if ! $SUDO grep -rq '127.0.0.1' /etc/mysql/mariadb.conf.d/ 2>/dev/null; then
    warn "MariaDB bindet evtl. alle Interfaces – bitte 'bind-address = 127.0.0.1'"
    warn "in /etc/mysql/mariadb.conf.d/50-server.cnf prüfen (manuell)."
fi

# ------------------------------------------------------------- 6) Dienst --
log "Dienste starten/neustarten"
$SUDO systemctl enable --now mariadb
$SUDO systemctl restart apache2

# ------------------------------------------------------------- 7) Verify --
log "Verifikation"
php -v | head -n1
php -m | grep -Ei 'mysqli|curl|mbstring|gd|zip|intl|ldap|imagick|opcache' \
    | sort | tr '\n' ' '; echo
$SUDO apache2ctl -M 2>/dev/null | grep -E 'rewrite|headers|deflate|php' || true

log "Fertig. CINEHAUS-DB einspielen:  sudo mariadb < app/sql/cinehausdb.sql"