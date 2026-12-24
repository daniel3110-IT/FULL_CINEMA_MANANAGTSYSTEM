#!/usr/bin/env bash
# =============================================================================
# CINEHAUS – Booking-Form-E2E (Rev. 52 · B-01 / B-04 Regression)
#
# Prueft die echte Browser-Kette: Login -> Sitzplan-GET -> POST des
# Sitzplan-Formulars -> "Reservierung gespeichert", danach den Doppelbuchungs-
# Race (zwei parallele POSTs auf denselben Sitz -> genau ein Erfolg, keine 500).
# Der Test schlaegt fehl, solange Formularfeldnamen und Controller-Keys
# auseinanderlaufen (B-01: sitze/modus=kombi vs. seats/combo) – genau der
# Fehler, den smoke.sh (nur GET) und checkout_chain_test.php (reines
# SQL-INSERT, nie das Formular) nie sehen konnten.
#
# Aufruf:
#   bash dev_and_test/tests/e2e_booking_form.sh [BASE_URL] [USER] [PASS]
# Defaults: http://localhost:8081 · kasse · Personal#26 (fiktive Demo-Werte
#           aus dev_and_test/tests/rbac_matrix.csv)
#
# Cleanup der Probe-Buchungen: automatisch, wenn KINO_DB_EXEC gesetzt ist
#   KINO_DB_EXEC="docker exec -i cinehaus-db mariadb -uroot -pXXX cinodamenDB"
# oder KINO_DB_PASS fuer einen lokalen mariadb-Client.
#
# Exit: 0 = gruen, 1 = mindestens ein Verstoss.
# =============================================================================
set -uo pipefail

BASE="${1:-http://localhost:8081}"
USER_NAME="${2:-kasse}"
USER_PASS="${3:-Personal#26}"
PROBE_MAIL="${PROBE_MAIL:-booking-form-test@example.org}"

PASS=0
FAIL=0
FEHLER=()

ok()  { printf 'ok    %-46s %s\n' "$1" "${2:-}"; PASS=$((PASS + 1)); }
bad() { printf 'FAIL  %-46s %s\n' "$1" "${2:-}"; FAIL=$((FAIL + 1)); FEHLER+=("$1 ${2:-}"); }

db_exec() {
    if [ -n "${KINO_DB_EXEC:-}" ]; then
        # shellcheck disable=SC2086
        ${KINO_DB_EXEC} -N -B -e "$1" 2>/dev/null
    elif [ -n "${KINO_DB_PASS:-}" ]; then
        mariadb -h "${KINO_DB_HOST:-127.0.0.1}" -P "${KINO_DB_PORT:-3306}" \
            -u "${KINO_DB_USER:-cinehaus_app}" -p"$KINO_DB_PASS" \
            "${KINO_DB_NAME:-cinodamenDB}" -N -B -e "$1" 2>/dev/null
    else
        return 127
    fi
}

aufraeumen() {
    db_exec "SELECT 1" >/dev/null 2>&1 || return 1
    local ids id
    ids="$(db_exec "SELECT ID_Reservierung FROM Reservierung WHERE Mail = '$PROBE_MAIL'")"
    [ -n "$ids" ] || return 0
    for id in $ids; do
        db_exec "DELETE FROM Res_beinh_Platz WHERE ID_Reservierung = $id;"
        db_exec "DELETE FROM Rechnung WHERE ID_Reservierung = $id;"
        db_exec "DELETE FROM Zahlung WHERE ID_Reservierung = $id;"
        db_exec "DELETE FROM Reservierung WHERE ID_Reservierung = $id;"
    done
    db_exec "DELETE FROM MailOutbox WHERE Empfaenger = '$PROBE_MAIL';"
    return 0
}

JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

echo "== Booking-Form E2E gegen ${BASE} =="
aufraeumen || true

# --- 1) Login ----------------------------------------------------------------
LOGIN_TOKEN="$(curl -sS -c "$JAR" "${BASE}/index.php?seite=login" \
    | grep -oE 'name="csrf_token" value="[a-f0-9]+"' | head -1 \
    | sed -E 's/.*value="([a-f0-9]+)"/\1/')"
if [ -z "${LOGIN_TOKEN}" ]; then
    bad "login-page-csrf" "kein csrf_token im Login-Formular"
    echo "== Ergebnis: PASS=${PASS} FAIL=${FAIL} =="
    exit 1
fi
LOGIN_CODE="$(curl -sS -b "$JAR" -c "$JAR" -o /dev/null -w '%{http_code}' \
    -d "csrf_token=${LOGIN_TOKEN}" -d "email=${USER_NAME}" -d "passwort=${USER_PASS}" \
    "${BASE}/index.php?seite=login")"
if [ "${LOGIN_CODE}" = "302" ] || [ "${LOGIN_CODE}" = "303" ]; then
    ok "login ${USER_NAME}" "HTTP ${LOGIN_CODE}"
else
    bad "login ${USER_NAME}" "HTTP ${LOGIN_CODE} (erwartet 302)"
fi

# --- 2) Eine buchbare Vorstellung finden (ohne DB) ---------------------------
# Kette: ?seite=reservation -> Links "seite=screening&film=N" -> dort stehen die
# buchbaren Termine als "index.php?seite=seats&screening=<ID_Auffuehrung>".
SCR=""
FILME="$(curl -sS -b "$JAR" "${BASE}/index.php?seite=reservation" \
    | grep -oE 'film=[0-9]+' | grep -oE '[0-9]+' | sort -un | head -15)"
for film in $FILME; do
    SCR="$(curl -sS -b "$JAR" "${BASE}/index.php?seite=screening&film=${film}" \
        | grep -oE 'seats[^"]*screening=[0-9]+|screening=[0-9]+' \
        | grep -oE '[0-9]+$' | head -1)"
    [ -n "$SCR" ] && break
done
if [ -z "${SCR}" ]; then
    bad "screening-discovery" "keine buchbare Vorstellung ueber reservation->screening gefunden"
    echo "== Ergebnis: PASS=${PASS} FAIL=${FAIL} =="
    exit 1
fi
ok "screening gefunden" "id=${SCR}"

# --- 3) Sitzplan-GET + Formularvertrag --------------------------------------
SEITE_DATEI="$(mktemp)"
curl -sS -b "$JAR" -c "$JAR" -o "$SEITE_DATEI" \
    "${BASE}/index.php?seite=seats&screening=${SCR}&modus=combo"
SEITE="$(cat "$SEITE_DATEI")"
rm -f "$SEITE_DATEI"

if [[ "$SEITE" == *'name="seats"'* ]]; then
    ok "form field name=seats" "vorhanden"
else
    bad "form field name=seats" "fehlt -> B-01 (Controller liest POST seats)"
fi
if [[ "$SEITE" == *'name="sitze"'* ]]; then
    bad "legacy field name=sitze" "noch vorhanden -> B-01"
else
    ok "legacy field name=sitze" "entfernt"
fi
if [[ "$SEITE" == *'name="modus" value="combo"'* ]]; then
    ok "modus=combo" "vorhanden"
else
    bad "modus=combo" "fehlt -> Kombi-Modus wird auf POST verworfen"
fi

CSRF="$(printf '%s' "$SEITE" | grep -oE 'name="csrf_token" value="[a-f0-9]+"' | head -1 \
    | sed -E 's/.*value="([a-f0-9]+)"/\1/')"
# Freie Sitze: Klassen-String "sitz" OHNE "sitz-belegt".
FREI="$(printf '%s' "$SEITE" | tr '\n' ' ' \
    | grep -oE '<button[^>]*data-sitz="[0-9]+-[0-9]+"[^>]*>' \
    | awk '!/sitz-belegt/ {print}' | grep -oE 'data-sitz="[0-9]+-[0-9]+"' \
    | sed -E 's/.*"([0-9]+-[0-9]+)"/\1/' | head -2 | tr '\n' ' ')"
SITZ_A="$(printf '%s' "$FREI" | awk '{print $1}')"
SITZ_B="$(printf '%s' "$FREI" | awk '{print $2}')"
if [ -n "$SITZ_A" ]; then
    ok "freie Sitze gefunden" "${SITZ_A} ${SITZ_B}"
else
    bad "freie Sitze gefunden" "keine freie Sitzschaltflaeche"
    echo "== Ergebnis: PASS=${PASS} FAIL=${FAIL} =="
    exit 1
fi

# --- 4) Browser-POST (B-01) -------------------------------------------------
POST_URL="${BASE}/index.php?seite=seats&screening=${SCR}&modus=combo"
# Rev. P2 (UI-7): PRG – der POST antwortet mit 302 auf ?ok=1; -L folgt dorthin
# (POST -> GET bei 302) und die Erfolgsmeldung kommt aus dem Session-Flash.
POST_BODY="$(curl -sS -L -b "$JAR" -c "$JAR" -o - -w $'\n%{http_code}' \
    -d "csrf_token=${CSRF}" -d "screening=${SCR}" -d "modus=combo" \
    -d "seats=${SITZ_A}" -d "name=Formular-Test" -d "mail=${PROBE_MAIL}" \
    "$POST_URL")"
POST_CODE="${POST_BODY##*$'\n'}"
POST_HTML="${POST_BODY%$'\n'*}"
if [[ "$POST_HTML" == *'Reservierung gespeichert'* ]]; then
    ok "POST booking form" "HTTP ${POST_CODE} - Reservierung gespeichert"
else
    bad "POST booking form" "HTTP ${POST_CODE} - keine Erfolgsmeldung (B-01?)"
fi

# --- 5) Doppelbuchung desselben Sitzes: 1062-Race muss freundlich sein (B-04)
if [ -n "$SITZ_B" ]; then
    R1="$(mktemp)"; R2="$(mktemp)"
    # Rev. P2 (UI-7): -L folgt dem PRG-Redirect des Gewinners (302 -> GET).
    curl -sS -L -b "$JAR" -o "$R1" -w '%{http_code}' -d "csrf_token=${CSRF}" \
        -d "screening=${SCR}" -d "modus=combo" -d "seats=${SITZ_B}" \
        -d "name=Race A" -d "mail=${PROBE_MAIL}" "$POST_URL" > "${R1}.code" &
    curl -sS -L -b "$JAR" -o "$R2" -w '%{http_code}' -d "csrf_token=${CSRF}" \
        -d "screening=${SCR}" -d "modus=combo" -d "seats=${SITZ_B}" \
        -d "name=Race B" -d "mail=${PROBE_MAIL}" "$POST_URL" > "${R2}.code" &
    wait
    C1="$(cat "${R1}.code")"; C2="$(cat "${R2}.code")"
    TREFFER="$(grep -l 'Reservierung gespeichert' "$R1" "$R2" 2>/dev/null | wc -l)"
    FROMM="$(grep -lE 'ist bei dieser Vorstellung schon belegt|wurde gerade belegt' \
        "$R1" "$R2" 2>/dev/null | wc -l)"
    if [ "${C1:-0}" -ge 500 ] || [ "${C2:-0}" -ge 500 ]; then
        bad "seat race: kein HTTP 500" "${C1}/${C2} (1062-Handler tot?)"
    else
        ok "seat race: kein HTTP 500" "${C1}/${C2}"
    fi
    if [ "$TREFFER" -eq 1 ] && [ "$FROMM" -ge 1 ]; then
        ok "seat race: genau 1 Erfolg + freundliche Meldung" \
           "erfolg=${TREFFER} belegt=${FROMM}"
    else
        bad "seat race: genau 1 Erfolg + freundliche Meldung" \
            "erfolg=${TREFFER} belegt=${FROMM}"
    fi
    rm -f "$R1" "$R2" "${R1}.code" "${R2}.code"
fi

if aufraeumen; then
    echo "(Probe-Buchungen aufgeraeumt: ${PROBE_MAIL})"
else
    echo "(HINWEIS: kein DB-Zugriff - Probe-Zeilen mit Mail ${PROBE_MAIL} blieben stehen)"
fi

echo "------------------------------------------------------------"
echo "PASS=${PASS}  FAIL=${FAIL}"
if [ "${FAIL}" -gt 0 ]; then
    printf 'Verstoesse:\n  - %s\n' "${FEHLER[@]}"
    exit 1
fi
echo "Booking-Form-Gate GRUEN."
exit 0
