#!/usr/bin/env python3
"""
CINEHAUS – DB-Diagnose (Rev. 8): verbindet sich GENAU so, wie es db.php tut
(host, user, pass, database=cinemagsys) und meldet den konkreten Fehler
(1044 = keine Rechte auf die DB, 1049 = DB existiert nicht, sonst...).
Zusätzlich: sichtbare Datenbanken, Tabellenzahlen, Apache-Error-Log-Suche.

Aufruf: python3 dev_and_test/tests/db_diag.py
"""
import os
import sys

import pymysql

HOST, PORT = "127.0.0.1", 3306
USER = os.environ.get("KINO_DB_USER", "cinehaus_app")
PW = os.environ.get("KINO_DB_PASS", "")
if not PW:
    sys.exit("KINO_DB_PASS nicht gesetzt – DB-Zugangsdaten siehe test_credentials.md")
DB = "cinemagsys"

print(f"== 1) Verbindung wie db.php (mit database={DB}) ==")
try:
    conn = pymysql.connect(host=HOST, port=PORT, user=USER, password=PW,
                           database=DB, charset="utf8mb4", connect_timeout=5)
    print("   VERBUNDEN auf", DB)
    cur = conn.cursor()
    for tabelle in ("films", "halls", "seat_classes", "specials", "members", "screenings",
                    "seats", "reservations", "reservation_seats", "vouchers", "snacks",
                    "reservation_items", "configurations", "reviews", "login_attempts",
                    "audit_log"):
        try:
            cur.execute(f"SELECT COUNT(*) FROM `{tabelle}`")
            print(f"   {tabelle:<18} {cur.fetchone()[0]} Zeilen")
        except Exception as e:
            print(f"   {tabelle:<18} FEHLER: {e}")
    conn.close()
except pymysql.err.OperationalError as e:
    code = e.args[0]
    meaning = {1044: "Access denied – cinehaus_app hat KEINE Rechte auf diese DB "
                     "(grants_cinehaus_app.sql ausgeführt?)",
               1045: "Access denied – falsches Passwort/Benutzer",
               1049: f"Unknown database – '{DB}' existiert nicht (cinehausdb.sql importiert?)"}
    print(f"   FEHLER {code}: {meaning.get(code, 'unbekannt')}")
    print(f"   Rohmeldung: {e.args[1] if len(e.args) > 1 else e}")
except Exception as e:
    print(f"   FEHLER: {type(e).__name__}: {e}")

print("\n== 2) Ohne DB-Wahl: sichtbare Datenbanken + Rechte ==")
try:
    conn = pymysql.connect(host=HOST, port=PORT, user=USER, password=PW,
                           charset="utf8mb4", connect_timeout=5)
    cur = conn.cursor()
    cur.execute("SHOW DATABASES")
    print("   Sichtbar:", [r[0] for r in cur.fetchall()])
    cur.execute("SHOW GRANTS")
    for r in cur.fetchall():
        print("   GRANT:", r[0])
    conn.close()
except Exception as e:
    print(f"   FEHLER: {e}")

print("\n== 3) Apache-Error-Log (falls über /run/host lesbar) ==")
found = False
for pfad in ("/run/host/var/log/apache2/error.log", "/var/log/apache2/error.log"):
    try:
        with open(pfad, errors="replace") as f:
            zeilen = f.readlines()[-200:]
        treffer = [z.strip() for z in zeilen if "KinoX DB-Verbindungsfehler" in z
                   or "mysqli" in z.lower() and "denied" in z.lower()]
        if treffer:
            found = True
            print(f"   {pfad} – letzte DB-Fehler:")
            for t in treffer[-5:]:
                print("   ", t[:220])
        else:
            print(f"   {pfad} vorhanden, keine DB-Fehler in den letzten 200 Zeilen.")
            found = True
    except OSError as e:
        print(f"   {pfad}: nicht lesbar ({e.strerror})")
if not found:
    print("   Kein Apache-Log über /run/host erreichbar.")
