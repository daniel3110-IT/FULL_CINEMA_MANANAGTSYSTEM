#!/usr/bin/env python3
"""
CINEHAUS – Testdaten-Seeding Teil 2 (simulierte Daten, Rev. 8 / Phase 6).

Python-Gegenstück zu `dev_and_test/tes_seed/seed_test_data.php` (läuft auch ohne PHP-CLI,
nutzt die DML-Rechte von cinehaus_app auf `cinemagsys`).

Idempotent via fester ID-Bereiche – Test-Daten werden bei jedem Lauf neu
 aufgebaut: Reservierungen 9001–9099 · Gästebuch 7001–7099 ·
LoginVersuch/AenderungsLog je Test-Konto.
Benutzer (101–105) werden BESTNDaten erhalten (fehlende werden mit
argon2id-Hash angelegt); Gutscheine 8001–8003 werden auf 'offen'
zurückgesetzt, damit die Szenarien sie wieder einlösen können.

Szenarien (spiegelt die PHP-Version): Einzelbuchung, Pärchensitz-Buchung,
Kombi-Paket (Tickets+Snacks), 2× Gutschein-Buchung (Betrag & Prozent),
stornierte Reservierung, Saal-Verteilung; dazu Gästebuch, LoginVersuch
(alt → kein Lockout) und Audit-Demos.

Aufruf: python3 dev_and_test/tests/seed_simulatedata.py
"""
import sys

try:
    import pymysql
except ImportError:
    sys.exit("pymysql fehlt: pip3 install --user pymysql")

import os

HOST, PORT = "127.0.0.1", 3306
USER = os.environ.get("KINO_DB_USER", "cinehaus_app")
PW = os.environ.get("KINO_DB_PASS", "")
if not PW:
    sys.exit("KINO_DB_PASS nicht gesetzt – DB-Zugangsdaten siehe test_credentials.md")
DB = "cinemagsys"
PASSWORT = "Kunde#2026x"

KONTEN = [
    (101, "anna.beispiel@example.org",  "Anna Beispiel",  "kunde"),
    (102, "bernd.mueller@example.org",  "Bernd Müller",   "kunde"),
    (103, "carla.schmidt@example.org",  "Carla Schmidt",  "kunde"),
    (104, "david.hoffmann@example.org", "David Hoffmann", "kunde"),
    (105, "eva.testadmin@example.org",  "Eva Testadmin",  "mgmt"),
]
TEST_EMAILS = [k[1] for k in KONTEN]

GUTSCHEINE = [
    (8001, 104, "CH-TEST01-BETRAG",  "betrag",  10.00),
    (8002, 104, "CH-TEST02-PROZENT", "prozent", 15.00),
    (8003, 101, "CH-TEST03-OFFEN",   "betrag",   5.00),
]

# [ResId, BenutzerId, Sitze, Saal-Wunsch, Pärchensitze?, Snacks {id:mengen}, GutscheinId, Label]
SZENARIEN = [
    (9001, 101, 2, 1, False, {}, None, "Einzelbuchung (Anna, 2 Sitze, Saal 1)"),
    (9002, 102, 2, 2, True,  {}, None, "Pärchensitz-Buchung (Bernd, Saal 2)"),
    (9003, 103, 1, 3, False, {27: 2, 2: 2}, None, "Kombi-Paket (Carla: 1 Sitz + 2×Popcorn + 2×Cola)"),
    (9004, 104, 1, 2, False, {}, 8001, "Gutschein-Buchung (David, 10 €)"),
    (9005, 104, 1, 1, False, {}, 8002, "Gutschein-Buchung (David, 15 %)"),
    (9007, 103, 1, 4, False, {}, None, "Kleiner Saal (Carla, Saal 4)"),
    (9008, 102, 2, 1, False, {}, None, "Vorstellungsbuchung (Bernd, Saal 1)"),
]

REZENSIONEN = [
    (7001, "Anna Beispiel", "anna.beispiel@example.org",
     "Tolles Saalbild und bequeme Pärchensitze – kommen gerne wieder!"),
    (7002, "Bernd Müller", "bernd.mueller@example.org",
     "Die Preview-Vorpremiere war der Hit; Popcorn ist im Kino nun einmal etwas teuer."),
    (7003, "Carla Schmidt", "carla.schmidt@example.org",
     "Kombi-Paket super einfach gebaut, der Gutschein flutscht im Checkout weg."),
]


def main() -> None:
    try:
        conn = pymysql.connect(host=HOST, port=PORT, user=USER, password=PW,
                               database=DB, charset="utf8mb4", autocommit=False)
    except Exception as e:
        sys.exit(f"Verbindung fehlgeschlagen: {e}")
    cur = conn.cursor()
    ergebnisse: list = []

    # --- 0) Alte Test-Daten bereinigen (FK-sichere Reihenfolge) ------------
    cur.execute("DELETE FROM Res_position WHERE ID_Reservierung BETWEEN 9001 AND 9099")
    cur.execute("""DELETE rp FROM Res_beinh_Platz rp
                   JOIN Reservierung r ON r.reservation_id = rp.reservation_id
                   WHERE r.reservation_id BETWEEN 9001 AND 9099""")
    cur.execute("DELETE FROM Reservierung WHERE ID_Reservierung BETWEEN 9001 AND 9099")
    cur.execute("DELETE FROM gaestebuch WHERE id BETWEEN 7001 AND 7099")
    cur.execute("DELETE FROM LoginVersuch WHERE Email IN ({})".format(",".join(["%s"] * len(TEST_EMAILS))), TEST_EMAILS)
    cur.execute("DELETE FROM AenderungsLog WHERE ID_Benutzer BETWEEN 101 AND 105")

    # --- 1) Benutzer sicherstellen (bestehende bleiben erhalten) -----------
    neu_konten = 0
    for uid, email, name, rolle in KONTEN:
        cur.execute("SELECT ID_Benutzer FROM Benutzer WHERE Email = %s", (email,))
        if cur.fetchone():
            continue
        try:
            from argon2 import PasswordHasher
            pw_hash = PasswordHasher().hash(PASSWORT)
            cur.execute(
                "INSERT INTO Benutzer (ID_Benutzer, Email, Name, PassHash, Rolle, Aktiv) "
                "VALUES (%s,%s,%s,%s,%s,1)", (uid, email, name, pw_hash, rolle))
            neu_konten += 1
        except Exception as e:
            ergebnisse.append(f"Benutzer {email}: FEHLER {e}")
            conn.rollback()

    # --- 2) Gutscheine sicherstellen + auf 'offen' zurücksetzen -----------
    for gid, besitzer, code, typ, wert in GUTSCHEINE:
        cur.execute("SELECT ID FROM Gutschein WHERE ID = %s OR Code = %s", (gid, code))
        if cur.fetchone():
            cur.execute("""UPDATE Gutschein SET Status='offen', EingeloestAm=NULL,
                           ID_Reservierung=NULL WHERE ID = %s""", (gid,))
        else:
            cur.execute("INSERT INTO Gutschein (ID, ID_Benutzer, Code, Typ, Wert, Status) "
                        "VALUES (%s,%s,%s,%s,%s,'offen')", (gid, besitzer, code, typ, wert))

    # --- 3) Helfer: Preise & freie Sitze ----------------------------------
    cur.execute("SELECT Wert FROM Konfiguration WHERE Schlüssel = 'paar_zuschlag'")
    zeile = cur.fetchone()
    zuschlag = float(zeile[0]) if zeile else 0.0

    def sitze_preis_karte(saal_id):
        cur.execute("""SELECT p.seat_row, p.seat_column, k.price, p.seat_type
                       FROM Platz p JOIN Sitzklasse k ON k.seat_class_id = p.seat_class_id
                       WHERE p.hall_id = %s""", (saal_id,))
        karte = {}
        for reihe, spalte, preis, sitztyp in cur.fetchall():
            p = float(preis)
            if sitztyp == "paar":
                p += zuschlag
            karte[f"{reihe}-{spalte}"] = p
        return karte

    def finde_vorstellung(sitze, saal, paar):
        cur.execute("""SELECT ID_Auffuehrung, ID_Saal FROM Auffuehrung
                       WHERE Datum >= CURDATE() AND ID_Saal = %s
                       ORDER BY ID_Auffuehrung""", (saal,))
        for auff_id, saal_id in cur.fetchall():
            sql = """SELECT CONCAT(p.seat_row, '-', p.seat_column) AS s
                     FROM Platz p
                     LEFT JOIN Res_beinh_Platz b
                       ON b.screening_id = %s AND b.seat_row = p.seat_row AND b.seat_column = p.seat_column
                     WHERE p.hall_id = %s"""
            params = [auff_id, saal_id]
            if paar:
                sql += " AND p.seat_type = 'paar'"
            sql += " AND b.reservation_id IS NULL ORDER BY p.seat_row, p.seat_column LIMIT %s"
            params.append(sitze)
            cur.execute(sql, params)
            sitze_liste = [r[0] for r in cur.fetchall()]
            if len(sitze_liste) == sitze:
                return auff_id, saal_id, sitze_liste
        return None

    def buche(res_id, ben_id, auff_id, saal_id, sitze, snacks, gutschein_id):
        cur.execute("SELECT Name, Email FROM Benutzer WHERE ID_Benutzer = %s", (ben_id,))
        konto = cur.fetchone()
        if not konto:
            return f"Benutzer #{ben_id} existiert nicht"
        karte = sitze_preis_karte(saal_id)
        summe = 0.0
        for s in sitze:
            if s not in karte:
                return f"Sitz {s} existiert nicht"
            summe += karte[s]
        anzahl = len(sitze)
        positionen = []
        for sid, menge in snacks.items():
            cur.execute("SELECT Preis FROM Snack WHERE ID = %s AND Aktiv = 1", (sid,))
            art = cur.fetchone()
            if not art:
                return f"Snack #{sid} nicht im Sortiment"
            positionen.append((sid, menge, float(art[0])))
            summe += round(float(art[0]) * menge, 2)
        rabatt = 0.0
        if gutschein_id is not None:
            cur.execute("SELECT Typ, Wert FROM Gutschein WHERE ID = %s AND Status = 'offen'",
                        (gutschein_id,))
            g = cur.fetchone()
            if not g:
                return f"Gutschein #{gutschein_id} nicht offen"
            typ, wert = g[0], float(g[1])
            rabatt = summe * wert / 100.0 if typ == "prozent" else min(wert, summe)
            rabatt = round(min(rabatt, summe), 2)
        gesamt = round(max(0.0, summe - rabatt), 2)

        try:
            cur.execute(
                "INSERT INTO Reservierung (ID_Reservierung, ID_Auffuehrung, ID_Benutzer, "
                "Name, Mail, Anzahl, Status, GesamtPreis, ID_Gutschein) "
                "VALUES (%s,%s,%s,%s,%s,%s,'reserviert',%s,%s)",
                (res_id, auff_id, ben_id, konto[0], konto[1], anzahl, gesamt, gutschein_id))
            for s in sitze:
                reihe, spalte = (int(x) for x in s.split("-"))
                cur.execute(
                    "INSERT INTO Res_beinh_Platz (ID_Reservierung, ID_Auffuehrung, Reihe, Spalte) "
                    "VALUES (%s,%s,%s,%s)", (res_id, auff_id, reihe, spalte))
            for sid, menge, preis in positionen:
                cur.execute(
                    "INSERT INTO Res_position (ID_Reservierung, ID_Snack, Anzahl, Einzelpreis) "
                    "VALUES (%s,%s,%s,%s)", (res_id, sid, menge, preis))
            if gutschein_id is not None:
                cur.execute(
                    "UPDATE Gutschein SET Status='eingeloest', EingeloestAm=NOW(), "
                    "ID_Reservierung=%s WHERE ID=%s AND Status='offen'",
                    (res_id, gutschein_id))
                if cur.rowcount != 1:
                    conn.rollback()
                    return "Gutschein nicht (mehr) offen"
            conn.commit()
            return None
        except pymysql.err.IntegrityError as e:
            conn.rollback()
            if e.args[0] == 1062:
                return "Sitz zwischenzeitlich belegt – übersprungen"
            raise

    # --- 4) Szenarien (jedes isoliert abgesichert) -------------------------
    for res_id, ben_id, sitze_anzahl, saal, paar, snacks, gutschein_id, label in SZENARIEN:
        try:
            fund = finde_vorstellung(sitze_anzahl, saal, paar)
            if fund is None:
                ergebnisse.append(label + " … ÜBERSPRUNGEN (keine freien Sitze)")
                continue
            auff_id, saal_id, sitze_liste = fund
            hinweis = buche(res_id, ben_id, auff_id, saal_id, sitze_liste, snacks, gutschein_id)
            if hinweis is None:
                ergebnisse.append("{} … OK (Vorstellung #{}, Sitze {})".format(label, auff_id, ", ".join(sitze_liste)))
            else:
                ergebnisse.append(f"{label} … {hinweis}")
        except Exception as e:
            ergebnisse.append(f"{label} … FEHLER: {e}")

    # --- 5) Storno (9006, ohne Sitze) --------------------------------------
    cur.execute("""SELECT ID_Auffuehrung FROM Auffuehrung WHERE Datum >= CURDATE()
                   ORDER BY ID_Auffuehrung LIMIT 1""")
    erste = cur.fetchone()
    if erste:
        cur.execute("INSERT INTO Reservierung (ID_Reservierung, ID_Auffuehrung, ID_Benutzer, "
                    "Name, Mail, Anzahl, Status) VALUES (9006,%s,101,'Anna Beispiel',"
                    "'anna.beispiel@example.org',1,'storniert')", (erste[0],))
        ergebnisse.append("Stornierte Reservierung (Anna, #9006) … OK")
    else:
        ergebnisse.append("Storno … ÜBERSPRUNGEN (keine zukünftige Vorstellung)")

    # --- 6) Gästebuch -------------------------------------------------------
    for rid, name, mail, text in REZENSIONEN:
        cur.execute("INSERT INTO gaestebuch (id, name, mail, text) VALUES (%s,%s,%s,%s)",
                    (rid, name, mail, text))
    ergebnisse.append("Gästebuch-Rezensionen #7001–#7003 … OK")

    # --- 7) LoginVersuch (alle > 15 min alt → kein Rate-Lockout) -----------
    cur.execute("""INSERT INTO LoginVersuch (Email, IP, Erfolg, Zeit) VALUES
        ('anna.beispiel@example.org','192.0.2.11',0, NOW() - INTERVAL 30 MINUTE),
        ('anna.beispiel@example.org','192.0.2.11',0, NOW() - INTERVAL 25 MINUTE),
        ('anna.beispiel@example.org','192.0.2.11',0, NOW() - INTERVAL 20 MINUTE),
        ('anna.beispiel@example.org','192.0.2.11',1, NOW() - INTERVAL 18 MINUTE),
        ('david.hoffmann@example.org','192.0.2.14',0, NOW() - INTERVAL 22 MINUTE)""")
    ergebnisse.append("LoginVersuch-Demo-Einträge … OK")

    # --- 8) AenderungsLog-Demos (von Eva #105) ------------------------------
    cur.execute("""INSERT INTO AenderungsLog (ID_Benutzer, Aktion, Objekt, Detail) VALUES
        (105,'testdaten_seeding','seed_simulatedata.py','Testdaten-Seeding durchgelaufen'),
        (105,'film_geaendert','Demo-Eintrag','Simulierter Audit-Eintrag (Phase 6)'),
        (105,'snack_aktiv_geaendert','Demo-Artikel','Simulierter Audit-Eintrag (Phase 6)'),
        (105,'gutschein_status_geaendert','CH-TEST01-BETRAG','Simulierter Audit-Eintrag (Phase 6)')""")
    ergebnisse.append("AenderungsLog-Demo-Einträge … OK")

    conn.commit()

    # --- 9) Zusammenfassung --------------------------------------------------
    print("--- Testdaten-Seeding (Python) abgeschlossen ---")
    for z in ergebnisse:
        print("  " + z)
    print(f"\nNeu angelegte Testkonten: {neu_konten} (bestehende blieben unverändert)")
    for tabelle in ("reservations", "reservation_seats", "reservation_items", "reviews",
                    "login_attempts", "audit_log", "vouchers", "members"):
        cur.execute("SELECT COUNT(*) FROM " + tabelle)
        print(f"{tabelle:<16} {cur.fetchone()[0]} Zeilen")
    print("\nLogin: index.php?seite=login – Passwort: " + PASSWORT)
    conn.close()


if __name__ == "__main__":
    main()
