#!/usr/bin/env python3
"""
CINEHAUS – Testkonten anlegen (Rev. 8, Phase 6).

Idempotenter Gegenpart zu `dev_and_test/tes_seed/seed_test_data.php` (nur Konten-Teil):
legt die 5 Testbenutzer (fixe IDs 101–105) an, sofern ihre E-Mail noch
nicht existiert. Passwort-Hashes sind **argon2id** (gleiches Format wie
PHPs password_hash()/password_verify(), Ubuntu-PHP 8.x verifiziert sie).

Voraussetzungen:
  - Datenbank `cinemagsys` importiert (app/sql/cinehausdb.sql)
  - cinehaus_app hat DML-Rechte auf cinemagsys.* (app/sql/grants_cinehaus_app.sql)

Aufruf:  python3 dev_and_test/tests/seed_testaccounts.py
"""
import os
import sys

try:
    import pymysql
except ImportError:
    sys.exit("pymysql fehlt: pip3 install --user pymysql")
try:
    from argon2 import PasswordHasher
except ImportError:
    sys.exit("argon2-cffi fehlt: pip3 install --user argon2-cffi")

HOST, PORT = "127.0.0.1", 3306
DB = "cinemagsys"

USER = os.environ.get("KINO_DB_USER", "cinehaus_app")
PW = os.environ.get("KINO_DB_PASS", "")
if not PW:
    sys.exit("KINO_DB_PASS nicht gesetzt – DB-Zugangsdaten siehe test_credentials.md")
PASSWORT = "Kunde#2026x"   # starkes Demo-Passwort (Rev. 30.3)

KONTEN = [
    (101, "anna.beispiel@example.org",  "Anna Beispiel",  "kunde"),
    (102, "bernd.mueller@example.org",  "Bernd Müller",   "kunde"),
    (103, "carla.schmidt@example.org",  "Carla Schmidt",  "kunde"),
    (104, "david.hoffmann@example.org", "David Hoffmann", "kunde"),
    (105, "eva.testadmin@example.org",  "Eva Testadmin",  "mgmt"),
]


def main() -> None:
    # Argon2id-Hash (Standard von argon2-cffi) – PHP-kompatibles PHC-Format.
    ph = PasswordHasher()
    pw_hash = ph.hash(PASSWORT)

    try:
        conn = pymysql.connect(
            host=HOST, port=PORT, user=USER, password=PW,
            database=DB, charset="utf8mb4", connect_timeout=5,
        )
    except Exception as e:
        sys.exit(f"Verbindung zu {DB} fehlgeschlagen – liegt sie schon vor? "
                 f"(cinehausdb.sql + grants_cinehaus_app.sql eingespielt?) – {e}")

    cur = conn.cursor()
    angelegt = 0
    for uid, email, name, rolle in KONTEN:
        cur.execute("SELECT ID_Benutzer FROM Benutzer WHERE Email = %s", (email,))
        if cur.fetchone() is not None:
            print(f"Übersprungen (existiert bereits): {email}")
            continue
        try:
            cur.execute(
                "INSERT INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv) "
                "VALUES (%s, %s, %s, %s, %s, 1)",
                (uid, email, name, pw_hash, rolle),
            )
        except pymysql.MySQLError as e:
            # z. B. ID 101–105 bereits durch echtes Konto belegt
            print(f"FEHLER bei {email}: {e}")
            conn.rollback()
            continue
        angelegt += 1
        print(f"Angelegt: #{uid} {email} ({rolle}) – {name}")

    conn.commit()
    cur.execute("SELECT COUNT(*) FROM Benutzer WHERE ID_Benutzer BETWEEN 101 AND 105")
    gesamt = cur.fetchone()[0]
    conn.close()

    print(f"\nFertig: {angelegt} Konto/Konten neu angelegt – "
          f"{gesamt} von 5 Testkonten in der DB.")
    print(f"Login (index.php?seite=login), einheitliches Passwort: {PASSWORT}")
    if gesamt < 5:
        sys.exit(1)


if __name__ == "__main__":
    main()
