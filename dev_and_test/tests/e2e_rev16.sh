#!/usr/bin/env bash
# E2E-Test Rev. 16: Login „Test/test“ (Kunde) + mgmt-Login für Admin-Seiten.
set -u
BASE="${1:-${BASE:-http://localhost:8081}}"
JAR_KUNDE=$(mktemp)
JAR_MGMT=$(mktemp)

login_als() {   # $1=jar  $2=benutzer/email  $3=passwort
  local jar=$1 user=$2 pass=$3
  local page token
  page=$(curl -s -c "$jar" "$BASE/index.php?seite=login")
  token=$(printf '%s' "$page" | grep -o 'name="csrf_token" value="[a-f0-9]*"' | head -1 | grep -o '[a-f0-9]\{64\}')
  curl -s -b "$jar" -c "$jar" -o /dev/null \
    -w "login $user: %{http_code} redirect=%{redirect_url}\n" \
    --data-urlencode "csrf_token=$token" \
    --data-urlencode "email=$user" \
    --data-urlencode "passwort=$pass" \
    "$BASE/index.php?seite=login"
}

echo "=== Kunde: Test/test ==="
login_als "$JAR_KUNDE" "Test" "Kunde#2026x"
curl -s -b "$JAR_KUNDE" -o /dev/null -w 'konto (kunde): %{http_code}\n' "$BASE/index.php?seite=account"
curl -s -b "$JAR_KUNDE" -o /dev/null -w 'admin_statistics als Kunde (erwartet 403): %{http_code}\n' "$BASE/index.php?seite=admin_statistics"

echo "=== mgmt: Eva Testadmin/test ==="
login_als "$JAR_MGMT" "eva.testadmin@example.org" "Kunde#2026x"
curl -s -b "$JAR_MGMT" -o /tmp/_stat.html -w 'admin_statistics: %{http_code}\n' "$BASE/index.php?seite=admin_statistics"
curl -s -b "$JAR_MGMT" -o /tmp/_ben.html -w 'admin_users: %{http_code}\n' "$BASE/index.php?seite=admin_users"

echo "--- Prüfpunkte ---"
grep -c 'Umsatzverlauf' /tmp/_stat.html | sed 's/^/Umsatzverlauf-Diagramm: /'
grep -c 'Buchungen pro Wochentag' /tmp/_stat.html | sed 's/^/Wochentags-Diagramm: /'
grep -c 'Top-Filme' /tmp/_stat.html | sed 's/^/Top-Filme-Diagramm: /'
grep -c 'Kennzahlen' /tmp/_stat.html | sed 's/^/Counter-Sektion: /'
grep -c 'Administratoren / Management' /tmp/_ben.html | sed 's/^/Admin-Sektion (benutzer): /'
grep -c 'Kunden (' /tmp/_ben.html | sed 's/^/Kunden-Sektion (benutzer): /'
echo "E-Mails in der Admin-Sektion (erwartet 0):"
sed -n '/Administratoren \/ Management/,/Kunden (/p' /tmp/_ben.html | grep -c '@' || true
echo "Benutzername „Eva Testadmin“ in Admin-Sektion (erwartet >=1):"
grep -c 'Eva Testadmin' /tmp/_ben.html || true
rm -f "$JAR_KUNDE" "$JAR_MGMT" /tmp/_stat.html /tmp/_ben.html