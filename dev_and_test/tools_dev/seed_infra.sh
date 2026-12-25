#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Infrastruktur-Seeding (Rev. 33): Nextcloud-Groupware-Apps,
# user_ldap, Wiki-.md-Dokumente, Kalenderevents, Aufgaben (VTODO).
# Läuft auf dem HOST, ist IDEMPOTENT und nutzt dieselben Pfade in lokaler
# Entwicklung und Docker-Testumgebung (gleicher Dev-Stack).
#
# Env (Beispiel: export NEXTCLOUD_SEED_USER=admin NEXTCLOUD_SEED_PASS=<apppw>):
#   NEXTCLOUD_SEED_USER / NEXTCLOUD_SEED_PASS  Pflicht für NC-Teilschritte
#                                              (LDAP-Konto + App-Passwort)
#   NEXTCLOUD_URL        Default http://localhost:8080
#
# Aufruf:  bash dev_and_test/tools_dev/seed_infra.sh
# =============================================================================
set -euo pipefail
cd "$(dirname "$0")/.." || exit 1          # -> dev_and_test/ (kanonischer Baum, Rev. 46)

# Rev. 46: dev-Compose-Verzeichnis – kanonisch ist dev_and_test/docker_containers
# (cwd ist dev_and_test/); CINEHAUS_COMPOSE_DIR überschreibt den Pfad.
DEV_DIR="${CINEHAUS_COMPOSE_DIR:-}"
if [ -z "$DEV_DIR" ]; then
    for cand in docker_containers; do
        if [ -d "$cand" ]; then DEV_DIR="$cand"; break; fi
    done
fi
[ -n "$DEV_DIR" ] || { echo "FEHLER: dev-Compose-Verzeichnis nicht gefunden – CINEHAUS_COMPOSE_DIR setzen." >&2; exit 1; }
COMPOSE="docker compose -f $DEV_DIR/docker-compose.yml"
BASE_NC="${NEXTCLOUD_URL:-http://localhost:8080}"
OK=0
WARN=0

log()  { echo "[seed_infra] $*"; }
ok()   { log "OK: $*"; OK=$((OK + 1)); }
warn() { log "ÜBERSPRUNGEN: $*"; WARN=$((WARN + 1)); }

# --- 1) Stacks prüfen --------------------------------------------------------
if ! $COMPOSE ps --status running web 2>/dev/null | grep -q web; then
    echo "FEHLER: Dev-Stack läuft nicht. Start: cd $DEV_DIR && docker compose up -d --build" >&2
    exit 1
fi
ok "Dev-Stack (web/db) läuft"
$COMPOSE ps --status running ldap 2>/dev/null | grep -q ldap \
    && ok "OpenLDAP läuft (Testkonten via LDIF-Bootstrap, $DEV_DIR/ldap/generated/)" \
    || warn "ldap läuft nicht – Testkonten erst mit '--profile identity up -d'"

# --- 2) Nextcloud-Apps + user_ldap (offizielles Provisioning-Skript) ---------
if $COMPOSE ps nextcloud 2>/dev/null | grep -q running; then
    bash "$DEV_DIR/bin/nc-provision.sh" \
        && ok "Nextcloud-Apps + user_ldap provisioniert" \
        || warn "nc-provision.sh meldete Fehler (siehe Ausgabe oben)"
else
    warn "nextcloud läuft nicht – Groupware-Seeding übersprungen"
fi

# --- Helper: PUT mit HTTP-Code-Prüfung (201/204 = Erfolg) ---------------------
put_code() {  # put_code <url> <content-type> <datei->
    local url="$1" ctype="$2" src="$3"
    curl -s -o /dev/null -w '%{http_code}' \
        -u "$NEXTCLOUD_SEED_USER:$NEXTCLOUD_SEED_PASS" -X PUT \
        -H "Content-Type: $ctype" --data-binary "@$src" "$url"
}

# --- 3) Nextcloud: Ordner + Wiki-.md (WebDAV) ---------------------------------
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

if [ -n "${NEXTCLOUD_SEED_USER:-}" ] && [ -n "${NEXTCLOUD_SEED_PASS:-}" ]; then
    for ordner in "Cinehaus" "Cinehaus/SOPs" "Cinehaus/Schichtplaene" "Cinehaus/Handbuecher"; do
        # MKCOL ist idempotent (405 bei Existenz ignorieren)
        curl -s -o /dev/null -u "$NEXTCLOUD_SEED_USER:$NEXTCLOUD_SEED_PASS" \
            -X MKCOL "$BASE_NC/remote.php/dav/files/$NEXTCLOUD_SEED_USER/$ordner" || true
    done

    cat > "$TMP_DIR/sop.md" <<'EOF'
# SOP: Öffnung & Abschluss (Rev. 33 Seeding)

## Öffnung (60 Min vor erster Vorstellung)
1. Licht & Ton in Saal 1–5 testen
2. Kassensystem hochfahren, Schichtübergabe im Buch
3. Snacks/Theke auffüllen

## Abschluss
1. Saalrundgang nach letztem Gast (Fremdkörper/Verlust)
2. Projektor-Stundenstand notieren
3. Kassenabschluss + Einzahlungen an die Buchhaltung
EOF
    code=$(put_code "$BASE_NC/remote.php/dav/files/$NEXTCLOUD_SEED_USER/Cinehaus/SOPs/SOP_oeffnung_und_abschluss.md" \
             "text/markdown" "$TMP_DIR/sop.md")
    [ "$code" = "201" ] || [ "$code" = "204" ] \
        && ok "Wiki: SOP_oeffnung_und_abschluss.md" || warn "SOP-PUT (HTTP $code)"

    cat > "$TMP_DIR/schicht.md" <<'EOF'
# Schichtplan KW 51/2026 (Seeding-Beispiel)

| Tag | Frühdienst         | Spätdienst        | Technik      |
|-----|--------------------|-------------------|--------------|
| Mo  | Lena Bergmann      | Miriam Schultz    | Tim Rauber   |
| Di  | Jonathan Krueger   | Lena Bergmann     | Robert Kuhn  |
| FR  | Miriam Schultz     | Evelyn Sommer     | Tim Rauber   |
EOF
    code=$(put_code "$BASE_NC/remote.php/dav/files/$NEXTCLOUD_SEED_USER/Cinehaus/Schichtplaene/schichtplan_2026-W51.md" \
             "text/markdown" "$TMP_DIR/schicht.md")
    [ "$code" = "201" ] || [ "$code" = "204" ] \
        && ok "Wiki: schichtplan_2026-W51.md" || warn "Schichtplan-PUT (HTTP $code)"

    # --- 4) Kalenderevent (Sondervorstellung) via CalDAV ----------------------
    CAL="cinehaus-events"
    curl -s -o /dev/null -u "$NEXTCLOUD_SEED_USER:$NEXTCLOUD_SEED_PASS" \
        -X MKCALENDAR "$BASE_NC/remote.php/dav/calendars/$NEXTCLOUD_SEED_USER/$CAL/" || true
    DT_START="$(date -d '+3 days' +%Y%m%d 2>/dev/null || date -v+3d +%Y%m%d)"
    cat > "$TMP_DIR/event.ics" <<EOF
BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//CINEHAUS//Seeding Rev33//DE
BEGIN:VEVENT
UID:seed-vorstellung-1@cinehaus.local
DTSTAMP:20261213T120000Z
DTSTART:${DT_START}T193000
DTEND:${DT_START}T220000
SUMMARY:Sondervorstellung: IMAX-Preview (Seeding)
DESCRIPTION:Automatisch via dev_and_test/tools_dev/seed_infra.sh angelegtes Test-Event.
LOCATION:Saal 1 (IMAX)
END:VEVENT
END:VCALENDAR
EOF
    code=$(put_code "$BASE_NC/remote.php/dav/calendars/$NEXTCLOUD_SEED_USER/$CAL/seed-vorstellung-1.ics" \
             "text/calendar" "$TMP_DIR/event.ics")
    [ "$code" = "201" ] || [ "$code" = "204" ] \
        && ok "Kalender: Sondervorstellung $DT_START" || warn "Kalenderevent (HTTP $code)"

    # --- 5) Aufgabe (VTODO → Tasks-App, gleiches CalDAV-Backend) ---------------
    cat > "$TMP_DIR/task.ics" <<EOF
BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//CINEHAUS//Seeding Rev33//DE
BEGIN:VTODO
UID:seed-aufgabe-1@cinehaus.local
DTSTAMP:20261213T120000Z
DUE:${DT_START}T180000
SUMMARY:Projektor Saal 2 Wartung (Seeding-Task)
PRIORITY:5
STATUS:NEEDS-ACTION
END:VTODO
END:VCALENDAR
EOF
    code=$(put_code "$BASE_NC/remote.php/dav/calendars/$NEXTCLOUD_SEED_USER/$CAL/seed-aufgabe-1.ics" \
             "text/calendar" "$TMP_DIR/task.ics")
    [ "$code" = "201" ] || [ "$code" = "204" ] \
        && ok "Tasks: Wartungs-Aufgabe" || warn "Task-PUT (HTTP $code)"
else
    warn "NEXTCLOUD_SEED_USER/PASS unset – NC-Dateien/Kalender/Tasks übersprungen"
fi

# Rev. 49: Mailcow-Postfach-Seeding entfernt (Mailcow komplett entfernt).

log "Fertig: $OK OK · $WARN übersprungen/Warnungen."