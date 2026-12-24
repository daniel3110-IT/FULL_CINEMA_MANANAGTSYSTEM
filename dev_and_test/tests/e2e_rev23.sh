#!/usr/bin/env bash
# E2E-Test Rev. 23: „System → Allgemein" (KI-Toggle inkl. Chat-Status,
# RSS-Master + Quellen-CRUD). Muster wie dev_and_test/tests/e2e_rev16.sh (Demo-Passwort
# wie in test_credentials.md; keine echten Secrets im Repo).
set -u
BASE="${1:-${BASE:-http://localhost:8081}}"
JAR=$(mktemp)

login_als() {   # $1=jar  $2=benutzer/email  $3=passwort
  local jar=$1 user=$2 pass=$3
  local page token
  page=$(curl -s -c "$jar" "$BASE/index.php?seite=login")
  token=$(printf '%s' "$page" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | grep -o '[a-f0-9]\{64\}')
  curl -s -b "$jar" -c "$jar" -o /dev/null \
    --data-urlencode "csrf_token=$token" \
    --data-urlencode "email=$user" \
    --data-urlencode "passwort=$pass" \
    "$BASE/index.php?seite=login"
}

token_aus() {   # $1=html-Datei → erstes csrf_token
  grep -o 'name="csrf_token" value="[a-f0-9]*"' "$1" | head -1 | grep -o '[a-f0-9]\{64\}'
}

echo "=== mgmt-Login ==="
login_als "$JAR" "eva.testadmin@example.org" "Kunde#2026x"

echo "--- Seite lädt ---"
curl -s -b "$JAR" -o /tmp/_sys23.html -w 'admin_system: %{http_code}\n' "$BASE/index.php?seite=admin_system"
grep -c 'KI &amp; Chat-Icon' /tmp/_sys23.html | sed 's/^/KI-Abschnitt: /'
grep -c 'RSS-News-Feed' /tmp/_sys23.html | sed 's/^/RSS-Abschnitt: /'
grep -c 'Neue Feed-Quelle hinzufügen' /tmp/_sys23.html | sed 's/^/Quellen-Formular: /'

T=$(token_aus /tmp/_sys23.html)

echo "--- KI-Toggle: aus → chat_status aktiv=false → wieder an ---"
curl -s -b "$JAR" -o /dev/null -w 'ki_toggle(aus): %{http_code}\n' \
  --data-urlencode "csrf_token=$T" --data-urlencode "aktion=ki_toggle" \
  "$BASE/index.php?seite=admin_system"
curl -s "$BASE/index.php?seite=chat_status"; echo '   <- erwartet: aktiv:false'
curl -s -b "$JAR" -o /tmp/_sys23b.html "$BASE/index.php?seite=admin_system"
T=$(token_aus /tmp/_sys23b.html)
curl -s -b "$JAR" -o /dev/null -w 'ki_toggle(an): %{http_code}\n' \
  --data-urlencode "csrf_token=$T" --data-urlencode "aktion=ki_toggle" \
  "$BASE/index.php?seite=admin_system"
curl -s "$BASE/index.php?seite=chat_status"; echo '   <- erwartet: aktiv:true (zurückgesetzt)'

echo "--- RSS-Quelle: hinzufügen → sichtbar → löschen ---"
curl -s -b "$JAR" -o /dev/null -w 'quelle_hinzufuegen: %{http_code}\n' \
  --data-urlencode "csrf_token=$T" --data-urlencode "aktion=rss_quelle_speichern" \
  --data-urlencode "name=E2E-Test-Feed" --data-urlencode "url=https://example.org/feed.xml" \
  --data-urlencode "aktiv=1" "$BASE/index.php?seite=admin_system"
curl -s -b "$JAR" -o /tmp/_sys23c.html "$BASE/index.php?seite=admin_system"
grep -c 'E2E-Test-Feed' /tmp/_sys23c.html | sed 's/^/Quelle in Liste: /'
QID=$(grep -o 'name="quelle_id" value="[0-9]*"' /tmp/_sys23c.html | tail -1 | grep -o '[0-9]*')
curl -s -b "$JAR" -o /dev/null -w 'quelle_loeschen(#'"${QID:-?}"'): %{http_code}\n' \
  --data-urlencode "csrf_token=$T" --data-urlencode "aktion=rss_quelle_loeschen" \
  --data-urlencode "quelle_id=${QID:-0}" "$BASE/index.php?seite=admin_system"
curl -s -b "$JAR" -o /tmp/_sys23d.html "$BASE/index.php?seite=admin_system"
echo "Rest-Erwähnungen 'E2E-Test-Feed' (erwartet 0): $(grep -c 'E2E-Test-Feed' /tmp/_sys23d.html)"

echo "--- Unangemeldet: 403erwartung ---"
curl -s -o /dev/null -w 'admin_system ohne Login: %{http_code}\n' "$BASE/index.php?seite=admin_system"

echo "--- KI-Not-Aus-Wanderung (Rev. 23 Nachtrag) ---"
curl -s -b "$JAR" -o /tmp/_ki23.html "$BASE/index.php?seite=admin_ai"
echo "Checkbox 'ki_aktiv' in admin_ai (erwartet 0): $(grep -c 'name="ki_aktiv"' /tmp/_ki23.html)"
grep -c 'globaler Schalter / Not-Aus' /tmp/_sys23.html | sed 's/^/Großer Not-Aus-Schalter in admin_system: /'
rm -f /tmp/_ki23.html

rm -f "$JAR" /tmp/_sys23*.html
echo "FERTIG"