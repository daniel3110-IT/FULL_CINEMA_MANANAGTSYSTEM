#!/usr/bin/env bash
# ============================================================================
# CINEHAUS Smoke-Tests (Rev. 10)
#
# Aufruf (auf dem System mit laufendem Apache + MariaDB):
#   bash dev_and_test/tests/smoke.sh [BASE_URL]
# Beispiel:
#   bash dev_and_test/tests/smoke.sh http://localhost:8081
#
# Prüft:
#   1) HTTP-Status + Inhalts-Marker aller öffentlichen Routen (inkl. 404/403),
#      Rev. 9/10: Chat-Endpunkt chat_status + Admin-Seiten KI/Wissen/API (403)
#      + REST-API ohne Token (401/503)
#   2) Statische Assets: 6 SVG-Saalpläne, Icon-Sprite, Poster, lokale Fonts
#   3) Falls mariadb-Client vorhanden: Seed-Verifikation (Benutzer, Buchungen,
#      Gutscheine, Snacks, Specials, Filme, Wissensartikel, KI-Defaults)
#      & Saal-Kapazität/Pärchensitze
#
# Exit-Code: 0 = alles OK, 1 = mindestens ein Fehler.
# Ergebnisse in Test_Analyse.md festhalten.
# ============================================================================
set -u
BASE="${1:-http://localhost:8081}"
PASS=0
FAIL=0
TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT

# pruefe <Name> <URL> <erwarteter Status> [Marker oder leer]
pruefe() {
    local name="$1" url="$2" erwartet="$3" marker="${4:-}"
    local status
    status=$(curl -s -o "$TMP" -w '%{http_code}' --max-time 10 "$url" || echo "000")
    local ok=1
    [ "$status" = "$erwartet" ] || ok=0
    if [ -n "$marker" ] && ! grep -q "$marker" "$TMP"; then ok=0; fi
    if [ "$ok" -eq 1 ]; then
        PASS=$((PASS + 1))
        printf 'OK      %-42s (%s)\n' "$name" "$status"
    else
        FAIL=$((FAIL + 1))
        printf 'FEHLER  %-42s (Status %s, erwartet %s%s)\n' \
            "$name" "$status" "$erwartet" "${marker:+, Marker '$marker' fehlt}"
    fi
}

echo "== 1) Öffentliche Routen (HTTP-Status + Inhalts-Marker) =="
pruefe "Home"                     "$BASE/index.php?seite=home"             200 "CINEHAUS"
pruefe "Programm"                 "$BASE/index.php?seite=program"     200 "Programm"
pruefe "Specials"                 "$BASE/index.php?seite=specials"         200 "Specials"
pruefe "Deals"                    "$BASE/index.php?seite=deals"            200 "Deals"
pruefe "Gutscheine"               "$BASE/index.php?seite=vouchers"       200 "Gutscheine"
pruefe "Snacks & Getränke"        "$BASE/index.php?seite=snacks"           200 "Snacks"
pruefe "Kombi-Builder"            "$BASE/index.php?seite=combo"            200 "Kombi-Builder"
pruefe "Filmdetails (Film 10)"    "$BASE/index.php?seite=film&film=10"     200 "Avatar"
pruefe "Saalplan"                 "$BASE/index.php?seite=seating_chart"         200 "halls"
pruefe "Login"                    "$BASE/index.php?seite=login"            200 "Anmelden"
pruefe "Registrieren"             "$BASE/index.php?seite=register"     200 "Registrier"
pruefe "Rezensionen lesen"        "$BASE/index.php?seite=reviews"  200 "Rezension"
pruefe "Impressum"                "$BASE/index.php?seite=imprint"        200 "Impressum"
pruefe "Datenschutz"              "$BASE/index.php?seite=privacy"      200 "Datenschutz"
pruefe "accessibility"         "$BASE/index.php?seite=accessibility" 200 "accessibility"
# Rev. 48.2: single language toggle (DE<->EN)
pruefe "Sprachumschalter (DE/EN vorhanden)" "$BASE/index.php?seite=home" 200 "ch-lang-toggle"
# Rev. 48 (M1): Fotogalerie + legacy alias + admin guard
pruefe "Fotogalerie"              "$BASE/index.php?seite=gallery"          200 "Fotogalerie"
pruefe "Fotogalerie (Alias)"      "$BASE/index.php?seite=galerie"          200 "Fotogalerie"
# Phase "Split" (2026-12-31): admin routes live on the admin surface (:8098) —
# without a session they answer 302 → login. If the admin surface is not
# reachable (public-only / core-only setups) the guard checks are skipped.
ADMIN_BASE="${ADMIN_BASE:-http://localhost:8098}"
if [ "$(curl -s -o /dev/null -w '%{http_code}' --max-time 3 "$ADMIN_BASE/index.php?seite=login" || echo 000)" != "000" ]; then
    pruefe "Admin Galerie ohne Login (302→Login)" "$ADMIN_BASE/index.php?seite=admin_gallery" 302 ""
    pruefe "Admin Filmarchiv ohne Login (302→Login)" "$ADMIN_BASE/index.php?seite=admin_films_archive" 302 ""
    pruefe "Admin ohne Login (302→Login)"   "$ADMIN_BASE/index.php?seite=admin_films" 302 ""
    pruefe "Admin KI ohne Login (302→Login)" "$ADMIN_BASE/index.php?seite=admin_ai" 302 ""
    pruefe "Admin Wissen ohne Login (302→Login)" "$ADMIN_BASE/index.php?seite=admin_knowledge" 302 ""
    pruefe "Admin API ohne Login (302→Login)" "$ADMIN_BASE/index.php?seite=admin_api" 302 ""
else
    echo "HINWEIS  Admin-Oberflaeche ($ADMIN_BASE) nicht erreichbar – 6 Guard-Checks uebersprungen."
fi
pruefe "Unbekannte Route (404)"   "$BASE/index.php?seite=xyz-gibts-nicht"  404 "404"
# Rev. 9/10: KI-Management-Interface-Seiten + Chat-Endpunkt + REST-API
pruefe "Chat-Status (JSON)"            "$BASE/index.php?seite=chat_status"  200 "aktiv"
pruefe "Chat-Kontakt GET (405)"        "$BASE/index.php?seite=chat_kontakt" 405 "POST"
# Rev. 52 (B-06): die Prompt-Chips des Chat-Widgets waren 404 (Route fehlte).
pruefe "Chat-Vorschlaege (JSON)"       "$BASE/index.php?seite=chat_vorschlaege" 200 "vorschlaege"
# Rev. 52 (B-02): Archivseite braucht FilmReihe/Archiv-Spalten aus cinehausdb.sql.
pruefe "Filmarchiv"                    "$BASE/index.php?seite=archive"        200 "Archiv"
# REST-API ohne Token: 401 (Token-Env gesetzt) oder 503 (Env fehlt) – beides OK.
api_status=$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 \
    "$BASE/api/index.php?endpunkt=health" || echo "000")
if [ "$api_status" = "401" ] || [ "$api_status" = "503" ]; then
    PASS=$((PASS + 1))
    printf 'OK      %-42s (%s)\n' "REST-API ohne Token (erwartet)" "$api_status"
else
    FAIL=$((FAIL + 1))
    printf 'FEHLER  %-42s (Status %s, erwartet 401 oder 503)\n' "REST-API ohne Token" "$api_status"
fi

echo
# Rev. 48.2: negative header checks (old hint text, dual-flag switcher, public Archiv link)
home_html="$(curl -s --max-time 10 "$BASE/index.php?seite=home" || true)"
if printf '%s' "$home_html" | grep -q 'ch-nav__sprach-hinweis\|Sprache wechseln ℹ'; then
    FAIL=$((FAIL + 1)); printf 'FEHLER  %-42s (alter Sprachhinweis vorhanden)\n' "Header: kein alter Sprachhinweis"
else
    PASS=$((PASS + 1)); printf 'OK      %-42s (nein)\n' "Header: kein alter Sprachhinweis"
fi
if printf '%s' "$home_html" | grep -q 'seite=archive'; then
    FAIL=$((FAIL + 1)); printf 'FEHLER  %-42s (Archiv-Link oeffentlich)\n' "Header: kein oeffentlicher Archiv-Link"
else
    PASS=$((PASS + 1)); printf 'OK      %-42s (nein)\n' "Header: kein oeffentlicher Archiv-Link"
fi

echo "== 2) Statische Assets (SVG-Saalpläne, Sprite, Poster, Fonts) =="
for i in 1 2 3 4 5 6; do
    pruefe "Saalplan-SVG saal_$i.svg" "$BASE/media/cinema_assets/halls/hall_$i.svg" 200 "<svg"
done
pruefe "Icon-Sprite (popcorn)"   "$BASE/assets/img/icons/sprite.svg"    200 "icon-popcorn"
# Rev. 45: Poster-Namenskonvention = <slug>_original.<ext> / <slug>_placeholder.svg (film_<ID> nur noch Legacy).
pruefe "Poster Avatar (Original)"  "$BASE/media/movies/poster/Avatar_Fire_and_Ash_original.jpg" 200 ""
pruefe "Poster Avatar (Platzhalter)" "$BASE/media/movies/placeholderposter/Avatar_Fire_and_Ash_placeholder.svg" 200 "<svg"
pruefe "Font OpenSans.ttf"       "$BASE/assets/fonts/OpenSans.ttf"      200 ""

echo
echo "== 3) Seed-Verifikation & Saal-Kapazität (mariadb-Client) =="
# Rev. 19: .env laden, falls KINO_DB_PASS nicht schon gesetzt ist
# (Werte siehe test_credentials.md; .env steht in .gitignore).
# Rev. 46: Script lives in dev_and_test/tests/ now (old path dev_and_test/tests/ stays a symlink)
# -> resolve the physical script dir so BOTH invocation styles find the repo root.
SMOKE_DIR="$(cd "$(dirname "$0")" && pwd -P)"
SMOKE_ROOT="$(cd "$SMOKE_DIR/../.." && pwd)"
SMOKE_ENV_DATEI="$SMOKE_ROOT/.env"
if [ -z "${KINO_DB_PASS:-}" ] && [ -f "$SMOKE_ENV_DATEI" ]; then
    set -a
    # shellcheck disable=SC1090
    . "$SMOKE_ENV_DATEI"
    set +a
fi
# Phase "Split" (2026-12-31): the DB runs inside the docker dev stack; a host
# client often cannot reach 127.0.0.1:3306. Prefer `docker exec cinemagsys-db
# mariadb` (docker stack credentials), fall back to a reachable local client.
SMOKE_DOCKER_ENV="$SMOKE_ROOT/dev_and_test/docker_containers/.env"
SMOKE_DB_MODE=""
DB_USER="${KINO_DB_USER:-cinehaus_app}"
DB_PASS="${KINO_DB_PASS:-}"
# Rev. 52 (N-05): Der Client braucht Host+Port. Vorher verband er sich
# immer mit dem lokalen Socket -> im Docker-Dev-Stack waren alle 16
# Seed-Checks falsch "LEER" (nur weil 2>/dev/null den Fehler verschluckte).
DB_HOST="${KINO_DB_HOST:-127.0.0.1}"
DB_PORT="${KINO_DB_PORT:-3306}"
if command -v docker >/dev/null 2>&1 && [ -f "$SMOKE_DOCKER_ENV" ]; then
    set -a
    # shellcheck disable=SC1090
    . "$SMOKE_DOCKER_ENV"
    set +a
    DB_USER="${KINO_DB_USER:-$DB_USER}"
    DB_PASS="${KINO_DB_PASS:-$DB_PASS}"
    if docker exec cinemagsys-db mariadb -h 127.0.0.1 -u "$DB_USER" -p"$DB_PASS" \
         cinemagsys -N -B -e "SELECT 1" >/dev/null 2>&1; then
        SMOKE_DB_MODE="docker"
    fi
fi
if [ -z "$SMOKE_DB_MODE" ] && command -v mariadb >/dev/null 2>&1 && [ -n "$DB_PASS" ] \
   && mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" cinemagsys \
        -N -B -e "SELECT 1" >/dev/null 2>&1; then
    SMOKE_DB_MODE="local"
fi
if [ -n "$SMOKE_DB_MODE" ]; then
    DB_FEHLER_GEMELDET=0

    # erwarte <Name> <SQL mit JA/NEIN-Ausgabe>
    erwarte() {
        local name="$1" sql="$2"
        local wert err
        err="$(mktemp)"
        wert=$(mariadb -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" \
               cinemagsys -N -B -e "$sql" 2>"$err")
        if [ "$SMOKE_DB_MODE" = "docker" ]; then
            wert=$(docker exec cinemagsys-db mariadb -h 127.0.0.1 -u "$DB_USER" -p"$DB_PASS" \
                   cinemagsys -N -B -e "$sql" 2>"$err")
        fi
        if [ -s "$err" ] && [ -z "$wert" ] && [ "${DB_FEHLER_GEMELDET:-0}" = "0" ]; then
            printf 'HINWEIS  DB nicht erreichbar (%s:%s): %s\n' "$DB_HOST" "$DB_PORT" \
                   "$(head -1 "$err")"
            printf '         -> KINO_DB_HOST/KINO_DB_PORT setzen (Docker: 127.0.0.1:3306)\n'
            DB_FEHLER_GEMELDET=1
        fi
        rm -f "$err"
        if [ "$wert" = "JA" ]; then
            PASS=$((PASS + 1))
            printf 'OK      %-42s (JA)\n' "$name"
        else
            FAIL=$((FAIL + 1))
            printf 'FEHLER  %-42s (Erwartung JA, erhalten: %s)\n' "$name" "${wert:-LEER}"
        fi
    }

    erwarte "Seed: 5 Testbenutzer (101–105)" \
        "SELECT IF(COUNT(*) = 5, 'JA', 'NEIN') FROM members WHERE member_id BETWEEN 101 AND 105"
    erwarte "Seed: simulierte Buchungen (9001–9099)" \
        "SELECT IF(COUNT(*) >= 6, 'JA', 'NEIN') FROM reservations WHERE reservation_id BETWEEN 9001 AND 9099"
    erwarte "Seed: 3 Test-Gutscheine (8001–8003)" \
        "SELECT IF(COUNT(*) = 3, 'JA', 'NEIN') FROM vouchers WHERE ID BETWEEN 8001 AND 8003"
    erwarte "Seed: offener Gutschein CH-TEST03-OFFEN" \
        "SELECT IF(COUNT(*) = 1, 'JA', 'NEIN') FROM vouchers WHERE code = 'CH-TEST03-OFFEN' AND status = 'offen'"
    erwarte "Seed: Snacks-Sortiment (>= 50)" \
        "SELECT IF(COUNT(*) >= 50, 'JA', 'NEIN') FROM snacks"
    erwarte "Seed: Specials/Deals (>= 6)" \
        "SELECT IF(COUNT(*) >= 6, 'JA', 'NEIN') FROM specials"
    erwarte "Seed: Filme (>= 10)" \
        "SELECT IF(COUNT(*) >= 10, 'JA', 'NEIN') FROM films"
    erwarte "Seed: Gästebuch-Rezensionen (>= 3)" \
        "SELECT IF(COUNT(*) >= 3, 'JA', 'NEIN') FROM reviews WHERE id BETWEEN 7001 AND 7099"
    # Rev. 45: 9 Säle – 80/80/80/30/30/30/30/25/25 (config_check.php Erwartung).
    erwarte "Kapazität: Großer Saal 1 = 80 Sitze" \
        "SELECT IF(COUNT(*) = 80, 'JA', 'NEIN') FROM seats WHERE hall_id = 1"
    erwarte "Kapazität: Kleiner Saal 3 = 30 Sitze" \
        "SELECT IF(COUNT(*) = 30, 'JA', 'NEIN') FROM seats WHERE hall_id = 3"
    # Rev. 45: Paar-Gruppen à 2 Sitze – Säle 1/2/7: 4 Gruppen, Säle 3/4/5/6: 1 Gruppe (16 Gruppen = 32 Sitze).
    erwarte "Pärchensitze: 16 Paar-Gruppen à 2 = 32 Sitze" \
        "SELECT IF(COUNT(*) = 16 AND MIN(n) = 2 AND MAX(n) = 2, 'JA', 'NEIN') FROM (SELECT hall_id, pair_group, COUNT(*) AS n FROM seats WHERE seat_type = 'paar' GROUP BY hall_id, pair_group) t"
    erwarte "Pärchenzuschlag in Konfiguration" \
        "SELECT IF(COUNT(*) = 1, 'JA', 'NEIN') FROM configurations WHERE key_name = 'paar_zuschlag'"
    # Rev. 9/10: Wissensbasis + KI-/API-Defaults + Sync-Tabellen
    erwarte "Seed: Wissensartikel (>= 4)" \
        "SELECT IF(COUNT(*) >= 4, 'JA', 'NEIN') FROM wiki_articles"
    erwarte "Konfiguration: ki_aktiv-Default vorhanden" \
        "SELECT IF(COUNT(*) = 1, 'JA', 'NEIN') FROM configurations WHERE key_name = 'ki_aktiv'"
    erwarte "Konfiguration: api_token_env-Default vorhanden" \
        "SELECT IF(COUNT(*) = 1, 'JA', 'NEIN') FROM configurations WHERE key_name = 'api_token_env'"
    erwarte "Tabelle KiLog existiert (Migration)" \
        "SELECT IF(COUNT(*) > 0, 'JA', 'NEIN') FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'ai_logs'"
    erwarte "Tabelle Webhook existiert (Migration)" \
        "SELECT IF(COUNT(*) > 0, 'JA', 'NEIN') FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'cinemagsys' AND TABLE_NAME = 'webhooks'"
else
    echo "ÜBERSPRUNGEN (DB nicht erreichbar – weder lokaler mariadb-Client noch"
    echo "               docker-Container cinemagsys-db; Teil 3 ausgelassen)."
fi

echo
echo "== Ergebnis: $PASS OK, $FAIL Fehler =="
[ "$FAIL" -eq 0 ] || exit 1
exit 0