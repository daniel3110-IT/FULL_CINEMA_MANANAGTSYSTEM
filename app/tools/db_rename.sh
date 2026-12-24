#!/usr/bin/env bash
# ============================================================================
# CINEHAUS – Datenbank-Umbenennung: `kino` → `cinodamenDB` (Rev. 8)
#
# Aufruf AUF DEM DB-SERVER als root (unix_socket, ohne Passwort):
#   sudo bash app/tools/db_rename.sh [alterName] [neuerName]
# Defaults: alt = kino, neu = cinodamenDB  (Umbenennung + Aktualisierung)
#
# Sonderfall – Namen BEHALTEN, nur vor Ort aktualisieren (in place):
#   sudo bash app/tools/db_rename.sh kino kino
#
# Ablauf (NICHT-destruktiv – die alte DB bleibt bis zum manuellen Drop erhalten):
#   1. Prüfen, dass die alte DB existiert und die neue NICHT existiert
#   2. Neue DB anlegen (utf8mb4) + alle Daten per mariadb-dump kopieren
#   3. sql/cinehausdb.sql oben drauf importieren (bringt Schema auf Stand + Seeds,
#      idempotent – inkl. aller Rev. 8-Erweiterungen)
#   4. App-Rechte (cinehaus_app) auf die neue DB umhängen
#   5. Verifikation (Tabellen, Filme/Sitze/Snacks)
#
# Danach in app/config.php prüfen (steht bereits auf 'cinodamenDB' bzw.
# Env KINO_DB_NAME) und die APP normal weiterlaufen lassen.
# ============================================================================
set -euo pipefail

ALT="${1:-kino}"
NEU="${2:-cinodamenDB}"
SKRIPT_VERZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"   # → app/
GESAMT_SQL="$SKRIPT_VERZ/sql/cinehausdb.sql"

if [ "$(id -u)" -ne 0 ]; then
    echo "Bitte als root ausführen: sudo bash $0" >&2
    exit 1
fi
if [ ! -f "$GESAMT_SQL" ]; then
    echo "cinehausdb.sql nicht gefunden: $GESAMT_SQL" >&2
    exit 1
fi

echo "== 1) Prüfung =="
if ! mariadb -u root -N -B -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$ALT'" | grep -q '^1$'; then
    echo "Datenbank '$ALT' existiert nicht – nichts zu tun (fertig?)." >&2
    exit 1
fi
if [ "$ALT" != "$NEU" ]; then
    if mariadb -u root -N -B -e "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$NEU'" | grep -q '^1$'; then
        echo "Ziel-Datenbank '$NEU' existiert bereits – Abbruch." >&2
        echo "Entweder manuell umziehen oder '$NEU' zuerst verwerfen (DROP DATABASE)." >&2
        exit 1
    fi
fi
if [ "$ALT" = "$NEU" ]; then
    echo "   OK: '$ALT' vorhanden – Modus 'vor Ort aktualisieren' (Name bleibt)."
else
    echo "   OK: '$ALT' vorhanden, '$NEU' frei."
fi

# cinehausdb.sql ist fest auf 'cinodamenDB' vorkonfiguriert. Fuer jedes andere
# Ziel (z. B. Bestandsfall 'kino' oder ein eigener Name) wird zur Laufzeit
# eine temporäre Kopie mit dem Zielnamen erzeugt (Backticks + Quotes).
TMP_SQL="$(mktemp /tmp/gesamt_aktualisiert.XXXXXX.sql)"
trap 'rm -f "$TMP_SQL"' EXIT
sed "s/\`cinodamenDB\`/\`$NEU\`/g; s/'cinodamenDB'/'$NEU'/g" "$GESAMT_SQL" > "$TMP_SQL"

if [ "$ALT" = "$NEU" ]; then
    echo "== 2+3) '$ALT' vor Ort aktualisieren (cinehausdb.sql, idempotent)"
    mariadb -u root < "$TMP_SQL" > /dev/null
    echo "   Import abgeschlossen."
else
    echo "== 2) '$NEU' anlegen und Daten kopieren"
    mariadb -u root -e "CREATE DATABASE \`$NEU\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mariadb-dump -u root --single-transaction --routines --events "$ALT" | mariadb -u root "$NEU"
    echo "   Kopie abgeschlossen."

    echo "== 3) Schema aktualisieren (cinehausdb.sql – idempotent)"
    mariadb -u root < "$TMP_SQL" > /dev/null
    echo "   Import abgeschlossen."
fi

echo "== 4) App-Rechte umhängen"
if [ "$ALT" != "$NEU" ]; then
    if mariadb -u root -N -B -e "SELECT COUNT(*) FROM mysql.user WHERE User='cinehaus_app'" | grep -qv '^0$'; then
        mariadb -u root -e "
            GRANT SELECT, INSERT, UPDATE, DELETE ON \`$NEU\`.* TO 'cinehaus_app'@'localhost';
            REVOKE SELECT, INSERT, UPDATE, DELETE ON \`$ALT\`.* FROM 'cinehaus_app'@'localhost';
            FLUSH PRIVILEGES;"
        echo "   cinehaus_app hat jetzt Rechte auf '$NEU' (nicht mehr auf '$ALT')."
    else
        echo "   Benutzer 'cinehaus_app' nicht gefunden – Rechte übersprungen."
        echo "   (Anlegen laut GUIDE_Test_Environment.md Abschnitt 2, aber auf '$NEU'.)"
    fi
else
    echo "   Name unverändert – Rechte bleiben wie sie sind (keine Änderung nötig)."
fi

echo "== 5) Verifikation"
TABLEN=$(mariadb -u root -N -B "$NEU" -e 'SHOW TABLES;' | wc -l)
mariadb -u root -N -B "$NEU" -e "
    SELECT CONCAT('   Tabellen:      ', $TABLEN);
    SELECT CONCAT('   Filme:         ', COUNT(*)) FROM Film;
    SELECT CONCAT('   Sitze:         ', COUNT(*)) FROM Platz;
    SELECT CONCAT('   Snacks:        ', COUNT(*)) FROM Snack;
    SELECT CONCAT('   Specials/Deals:', COUNT(*)) FROM Special;
    SELECT CONCAT('   Testbenutzer:  ', COUNT(*)) FROM Benutzer WHERE ID_Benutzer BETWEEN 101 AND 105;"

echo
echo "FERTIG. App-Verbindung testen:"
echo "  mariadb -u cinehaus_app -p'<passwort>' $NEU -e 'SELECT 1;'"
echo
echo "Die ALT-Datenbank '$ALT' wurde NICHT angefasst. Nach erfolgreicher"
echo "Prüfung manuell verwerfen:"
echo "  sudo mariadb -u root -e 'DROP DATABASE \`$ALT\`;'"