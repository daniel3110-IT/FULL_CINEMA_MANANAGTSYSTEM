#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Dev-Stack Preflight (Rev. 39, Task T-109 / AUDIT §5.2)
#
# Was dieses Skript tut (idempotent, mehrfach ausführbar):
#   1) dev_and_test/docker_containers/.env anlegen (aus .env.example) und Pflichtwerte prüfen
#   2) dev_and_test/docker_containers/integrations.json anlegen (aus integrations.example.json)
#      → verhindert, dass Docker beim Mount ein VERZEICHNIS anlegt (R-09)
#   3) Host-Ports prüfen (belegt = Warnung, kein Abbruch)
#   4) Kurzbericht + nächste Schritte ausgeben
#
# Aufruf:   bash dev_and_test/docker_containers/bin/preflight.sh
# Rückgabe: 0 = ok, 1 = Pflichtwert fehlt (Stack würde fehlschlagen)
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$DEV_DIR"

FEHLER=0
WARNUNGEN=0

info()  { printf '[preflight] %s\n' "$*"; }
warn()  { printf '[preflight] WARNUNG: %s\n' "$*" >&2; WARNUNGEN=$((WARNUNGEN + 1)); }
fehl()  { printf '[preflight] FEHLER: %s\n' "$*" >&2; FEHLER=$((FEHLER + 1)); }

# --- 1) .env ----------------------------------------------------------------
if [ ! -f .env ]; then
    cp .env.example .env
    info ".env aus .env.example erzeugt – bitte Passwörter anpassen."
else
    info ".env vorhanden (wird nicht überschrieben)."
fi

# Pflichtschlüssel: ohne sie startet der Stack nicht bzw. die App bekommt
# keine DB-Verbindung. Platzhalter ("changeme…") werden nur gewarnt.
PFLICHT=(MARIADB_ROOT_PASS KINO_DB_PASS KINO_DB_NAME KINO_DB_USER)
for key in "${PFLICHT[@]}"; do
    wert="$(grep -E "^${key}=" .env | head -1 | cut -d= -f2- || true)"
    if [ -z "${wert}" ]; then
        fehl "${key} fehlt/ist leer in dev_and_test/docker_containers/.env"
    elif printf '%s' "$wert" | grep -q 'changeme'; then
        warn "${key} nutzt noch den Platzhalterwert (nur für lokale Tests ok)"
    fi
done

# Rev. 87: Authentik (profile sso) — empty secrets made server/worker exit at
# boot ("variable is not set. Defaulting to a blank string"). Warn early.
for key in AUTHENTIK_SECRET_KEY AUTHENTIK_POSTGRES_PASS; do
    wert="$(grep -E "^${key}=" .env | head -1 | cut -d= -f2- || true)"
    if [ -z "${wert}" ]; then
        warn "${key} fehlt in dev_and_test/docker_containers/.env – der sso-Profil-Start (Authentik) wuerde mit leerem Secret scheitern."
    fi
done

# --- 1b) LDAP-Bootstrap rendern (Rev. 39, F-08/L-2) --------------------------
if [ -f bin/ldap-render.sh ]; then
    bash bin/ldap-render.sh || fehl "LDIF-Rendering fehlgeschlagen"
else
    warn "bin/ldap-render.sh fehlt – LDAP-Bootstrap wird nicht erzeugt."
fi

# --- 2) integrations.json ----------------------------------------------------
if [ -d integrations.json ]; then
    # Docker hat hier bereits ein Verzeichnis angelegt (R-09) – entfernen.
    if rmdir integrations.json 2>/dev/null; then
        warn "integrations.json war ein leeres VERZEICHNIS (Docker-Mount) – entfernt."
    else
        fehl "integrations.json ist ein Verzeichnis mit Inhalt – bitte manuell prüfen."
    fi
fi
if [ ! -f integrations.json ]; then
    cp integrations.example.json integrations.json
    info "integrations.json aus integrations.example.json erzeugt."
else
    info "integrations.json vorhanden."
fi

# --- 2b) Gemeinsames Integrations-Netz (Rev. 40) -----------------------------
# ch_integration ist in docker-compose.yml `external` (geteiltes
# Integrations-Netz). Compose legt es deshalb NICHT mehr an.
if command -v docker >/dev/null 2>&1; then
    if docker network inspect cinemagsys_integration >/dev/null 2>&1; then
        info "Netzwerk cinemagsys_integration vorhanden."
    elif docker network create cinemagsys_integration >/dev/null 2>&1; then
        info "Netzwerk cinemagsys_integration angelegt (geteiltes Integrations-Netz)."
    else
        warn "Netzwerk cinemagsys_integration konnte nicht angelegt werden."
    fi
else
    warn "docker nicht verfuegbar – Netzwerk cinemagsys_integration nicht geprueft."
fi

# --- 2c) Docker credential helper (Rev. 48) ---------------------------------
# Docker Desktop for Linux writes "credsStore": "desktop" into
# ~/.docker/config.json. Once Desktop is uninstalled the helper binary is gone
# and EVERY registry lookup fails with:
#   error getting credentials - err: exec: "docker-credential-desktop":
#   executable file not found in $PATH
# `compose up --build` then dies while resolving the php base image, although
# the pull is anonymous. Catch it here instead of during the build.
DOCKER_CONFIG_FILE="${DOCKER_CONFIG:-$HOME/.docker}/config.json"
if [ -f "$DOCKER_CONFIG_FILE" ]; then
    cred_store="$(sed -nE 's/.*"credsStore"[[:space:]]*:[[:space:]]*"([^"]+)".*/\1/p' \
        "$DOCKER_CONFIG_FILE" | head -1 || true)"
    if [ -n "$cred_store" ] && ! command -v "docker-credential-$cred_store" >/dev/null 2>&1; then
        fehl "docker-credential-$cred_store fehlt ($DOCKER_CONFIG_FILE: credsStore=$cred_store)
       'docker compose up --build' bricht mit 'error getting credentials' ab.
       Fix: \"credsStore\" aus $DOCKER_CONFIG_FILE entfernen (\"auths\" bleibt erhalten)."
    fi
fi

# --- 2d) Compose-Datei validieren (Rev. 46, H-11) ---------------------------
# Faengt YAML-/Profil-Fehler VOR dem eigentlichen 'compose up'.
if command -v docker >/dev/null 2>&1 && [ -f docker-compose.yml ]; then
    if docker compose config -q >/dev/null 2>&1; then
        info "docker compose config: gueltig."
    else
        fehl "docker compose config meldet Fehler in docker-compose.yml."
    fi
else
    info "docker compose config: uebersprungen (docker oder docker-compose.yml fehlt)."
fi

# --- 2e) Container inventory (Rev. 123, F-182) -------------------------------
# Every compose service counts: system stack + sim bundles. Hard budget:
# <= 15 simulation containers (SIMULATION_CONTROLLER_PROTOCOL.md §5).
if command -v python3 >/dev/null 2>&1 && [ -f docker-compose.yml ]; then
    if python3 - <<'PY'
import os
import re
import sys


def count_services(text: str) -> int:
    count, in_services = 0, False
    for line in text.splitlines():
        if line.strip() == "services:":
            in_services = True
            continue
        if not in_services:
            continue
        if re.match(r"^  [a-z0-9][a-z0-9-]*:\s*$", line):
            count += 1
        elif line and not line.startswith(" ") and ":" in line:
            in_services = False
    return count


system = count_services(open("docker-compose.yml", encoding="utf-8").read())
sim = 0
sim_file = "docker-compose.sim-bundles.yml"
if os.path.isfile(sim_file):
    sim = count_services(open(sim_file, encoding="utf-8").read())
print(f"[preflight] container inventory: {system} system + {sim} sim bundles = {system + sim} containers")
if sim > 15:
    print(f"[preflight] FEHLER: simulation container budget exceeded ({sim} > 15)")
    sys.exit(1)
print("[preflight] simulation container budget ok (<= 15)")
PY
    then
        :
    else
        fehl "Container-Inventar ungueltig (Sim-Budget ueberschritten oder Compose unlesbar)."
    fi
else
    info "Container-Inventar uebersprungen (python3 oder docker-compose.yml fehlt)."
fi

# --- 3) Host-Ports ----------------------------------------------------------
# 8081 web · 8082 phpMyAdmin · 8080 Nextcloud · 8085 phpLDAPadmin
# 8181-8183 Zahlungs-Simulatoren · 8184 Mail-Simulator
# Rev. 50: 8091 Stalwart Web-Admin · 25/465/587/993 Stalwart SMTP/IMAP (Loopback)
# Rev. 123 (F-182): sim bundle health ports 9006-9037 + payment 9090 checked too.
PRUEF_PORTS=(8080 8081 8082 8085 8091 8181 8182 8183 8184 9000 25 465 587 993 9006 9012 9013 9017 9022 9033 9034 9035 9090)
if command -v ss >/dev/null 2>&1; then
    for port in "${PRUEF_PORTS[@]}"; do
        if ss -ltnH "sport = :${port}" 2>/dev/null | grep -q .; then
            warn "Host-Port ${port} ist bereits belegt (anderer Prozess/Container?)."
        fi
    done
else
    warn "ss nicht verfügbar – Portprüfung übersprungen."
fi

# --- 4) Bericht -------------------------------------------------------------
echo
info "Zusammenfassung: ${FEHLER} Fehler, ${WARNUNGEN} Warnungen."
echo "[preflight] Nächste Schritte:"
echo "  cd dev_and_test/docker_containers && docker compose up -d --build   # web + db (Rev. 46)"
echo "  # (compat: der alte Pfad dev_and_test/docker_containers ist ein Symlink auf dev_and_test/docker_containers)"
echo "  docker compose --profile tools up -d               # + phpMyAdmin (:8082)"
echo "  docker compose --profile identity up -d            # + OpenLDAP/phpLDAPadmin"
echo "  bash bin/authentik-provision.sh                    # Rev. 82: + Authentik SSO IdP (:9000)"
echo "  bash bin/db-ensure-schema.sh                        # Rev. 40: Schema in bestehendem db_dataVolume prüfen/nachimportieren"
echo "  docker exec cinemagsys-web php cli/seed_all.php      # Testdaten (oder: bash dev_and_test/bin/demo.sh seed)"
echo "  bash dev_and_test/tests/smoke.sh http://localhost:8081   # Smoke-Tests (compat: bash dev_and_test/tests/smoke.sh)"
echo "  bash dev_and_test/tests/e2e_core_only.sh            # Core-only Gate (S0)"

[ "$FEHLER" -eq 0 ] || exit 1
exit 0
