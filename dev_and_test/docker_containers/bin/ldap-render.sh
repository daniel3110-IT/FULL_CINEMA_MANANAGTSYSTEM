#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – LDIF template renderer (Rev. 39, T-105 / AUDIT L-2)
#
# Rendert dev_and_test/docker_containers/ldap/templates/*.ldif.tpl mit den Werten aus
# dev_and_test/docker_containers/.env nach dev_and_test/docker_containers/ldap/generated/.
# Der Compose-Mount zeigt auf generated/ – so ist .env die EINZIGE Quelle
# für Service-Passwörter (F-08: vorher stand Webapp#2026x hart im LDIF).
#
# Platzhalter-Syntax: {{ VAR }} → Wert von $VAR aus .env (Pflicht, kein Default
# für Service-Konten; fehlt der Wert, bricht das Skript ab).
#
# Aufruf:  bash dev_and_test/docker_containers/bin/ldap-render.sh
# Idempotent: überschreibt generated/ bei jedem Lauf (Verzeichnis ist gitignored).
# =============================================================================
set -euo pipefail

DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="$DEV_DIR/.env"
TPL_DIR="$DEV_DIR/ldap/templates"
OUT_DIR="$DEV_DIR/ldap/generated"

info() { printf '[ldap-render] %s\n' "$*"; }
fehl() { printf '[ldap-render] FEHLER: %s\n' "$*" >&2; exit 1; }

[ -f "$ENV_FILE" ] || fehl "$ENV_FILE fehlt – zuerst: cp dev_and_test/docker_containers/.env.example dev_and_test/docker_containers/.env"
[ -d "$TPL_DIR" ]  || fehl "$TPL_DIR fehlt"

# .env einlesen (nur KEY=VALUE, keine Expansion von Werten).
set -a
# shellcheck disable=SC1090
. "$ENV_FILE"
set +a

# Pflichtwerte für die Service-Konten.
for var in LDAP_BIND_PASS LDAP_NC_BIND_PASS \
           LDAP_ADMIN_USER_PASS LDAP_TEST_USER_PASS; do
    if [ -z "${!var:-}" ]; then
        fehl "$var fehlt in dev_and_test/docker_containers/.env (siehe .env.example)"
    fi
done

mkdir -p "$OUT_DIR" 2>/dev/null || true
if [ ! -w "$OUT_DIR" ]; then
    printf '[ldap-render] FEHLER: %s ist nicht beschreibbar (meist von Docker/root als Mount-Ziel angelegt).\n' "$OUT_DIR" >&2
    fehl "Fix: sudo rm -rf '$OUT_DIR' && bash dev_and_test/docker_containers/bin/ldap-render.sh"
fi
shopt -s nullglob
for tpl in "$TPL_DIR"/*.ldif.tpl; do
    ziel="$OUT_DIR/$(basename "${tpl%.tpl}")"
    rendered="$(cat "$tpl")"
    # Alle {{ VAR }} ersetzen; unbekannte Platzhalter sind ein Fehler.
    while IFS= read -r match; do
        name="$(printf '%s' "$match" | sed -E 's/^\{\{ *([A-Z_]+) *\}\}$/\1/')"
        if [ -z "${!name:-}" ]; then
            fehl "Platzhalter {{ $name }} in $(basename "$tpl") ist nicht gesetzt"
        fi
        # Wert escapen für sed-Ersetzung ( & \ / ).
        wert="$(printf '%s' "${!name}" | sed -e 's/[\/&\\]/\\&/g')"
        rendered="$(printf '%s' "$rendered" | sed "s|{{ *${name} *}}|${wert}|g")"
    done < <(printf '%s' "$rendered" | grep -oE '\{\{ *[A-Z_]+ *\}\}' | sort -u)
    printf '%s\n' "$rendered" > "$ziel"
    # Rev. 40: 0644 statt 0600 – die gerenderten LDIFs gehen als Build-Context
    # (./ldap/Dockerfile: COPY generated/) durch Docker/virtiofs; ein 0600-File
    # mit fremder UID ist dort nicht lesbar (Build-Abbruch). dev_and_test/docker_containers/.env
    # selbst ist ebenfalls 0644 (Secrets-Policy: projektlokale .env, gitignored).
    chmod 644 "$ziel"
    info "gerendert: $(basename "$ziel")"
done

info "fertig – Bootstrap-Quelle: $OUT_DIR"
info "Hinweis: Bei bestehendem ldap_data-/ldap_config-Volume greifen neue LDIFs"
info "         erst nach 'bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes' (entfernt beide"
info "         Demo-Volumes und bootstrappt ldap neu)."
