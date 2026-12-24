#!/usr/bin/env python3
"""
CINEHAUS – DB-Verbindungstest (Rev. 8).

Prueft, ob die lokal laufende MariaDB (127.0.0.1:3306) erreichbar ist und
mit welchen Zugängen. Reines Diagnose-Skripta – aendert NICHTS an der DB.

Aufruf:  python3 dev_and_test/tests/db_probe.py [host] [port]
         (oder CINEHAUS_DB_PROBE_HOST / CINEHAUS_DB_PROBE_PORT)
"""
import os
import socket
import sys

HOST = os.environ.get("CINEHAUS_DB_PROBE_HOST", "127.0.0.1")
PORT = int(os.environ.get("CINEHAUS_DB_PROBE_PORT", "3306"))
if len(sys.argv) >= 2:
    HOST = sys.argv[1]
if len(sys.argv) >= 3:
    PORT = int(sys.argv[2])

# 1) Roher TCP-Check + Server-Version aus dem Handshake
try:
    s = socket.create_connection((HOST, PORT), timeout=5)
    data = s.recv(65536)
    s.close()
    if len(data) > 5 and data[4] == 10:
        end = data.index(b"\x00", 5)
        print(f"TCP OK – MariaDB/MySQL-Handshake, Server-Version: {data[5:end].decode(errors='replace')}")
    else:
        print("TCP OK, aber kein gueltiger MySQL-Handshake empfangen.")
except OSError as e:
    print(f"TCP FEHLER: {e}")
    sys.exit(1)

# 2) Anmeldungen testen (bekannte Zugänge aus app/config.php bzw. Standard)
try:
    import pymysql
except ImportError:
    print("pymysql nicht installiert (pip3 install --user pymysql).")
    sys.exit(1)

KONFIG = [
    ("root", ""),                                   # lokaler Standard (unix_socket i. d. R. NICHT per TCP)
    ("cinehaus_app", os.environ.get("KINO_DB_PASS", "")),  # Passwort aus Env (siehe test_credentials.md)
]

for user, pw in KONFIG:
    print(f"\n=== Anmeldung: {user} ===")
    try:
        conn = pymysql.connect(
            host=HOST, port=PORT, user=user, password=pw,
            connect_timeout=5, charset="utf8mb4",
        )
    except Exception as e:
        print(f"  FEHLER: {type(e).__name__}: {e}")
        continue

    cur = conn.cursor()
    cur.execute("SELECT VERSION(), CURRENT_USER()")
    version, current_user = cur.fetchone()
    print(f"  VERBUNDEN als {current_user} – Server {version}")

    cur.execute("SHOW DATABASES")
    dbs = [r[0] for r in cur.fetchall()]
    print(f"  Sichtbare Datenbanken: {dbs}")

    for db_name in ("kino", "cinodamenDB"):
        if db_name in dbs:
            cur.execute(
                "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = %s",
                (db_name,),
            )
            anzahl = cur.fetchone()[0]
            print(f"  Datenbank '{db_name}': {anzahl} Tabellen")

    try:
        cur.execute("SHOW GRANTS")
        for r in cur.fetchall():
            print(f"  GRANT: {r[0]}")
    except Exception as e:
        print(f"  GRANTS nicht lesbar: {e}")

    conn.close()

print("\nSonde abgeschlossen.")
