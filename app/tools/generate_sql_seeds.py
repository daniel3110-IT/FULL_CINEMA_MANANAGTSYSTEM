#!/usr/bin/env python3
"""
Generator: statische SQL-Seed-Dateien für den rein SQL-Weg (ohne PHP-CLI).

Aufruf:  python3 app/tools/generate_sql_seeds.py
Erzeugt (überschreibt):
  database/seeds/dev_test/sql/01_seed_accounts.sql   – ALLE Konten mit festen argon2id-Hashes
                                  (Testkunden 110–117, Personal 120–123,
                                  Admin-Demo admin@cinehaus.local, Admin Haupt 160,
                                  6 Mitarbeiter mit Namen 170–175, 20 Mitglieder
                                  180–199 gültig ab nächstem Montag bis 31.12.2050,
                                  Mitarbeiter-Verzeichnis, MitgliedAbo-Historie)
  database/seeds/dev_test/sql/02_seed_bulk.sql     – ~440 Bulk-Datensätze (300 Reservierungen inkl.
                                  Sitzbelegung + Snack-Positionen, 50 Gutscheine,
                                  20 Zahlungen + Rechnungen, 50 Gästebuch-Einträge)

Import-Reihenfolge (siehe GUIDE_Test_Environment.md, Abschnitt 2b):
  00_setup_db_and_users.sql -> cinehausdb.sql -> 01_seed_accounts.sql -> 02_seed_bulk.sql

Die Hashes entstehen mit argon2-cffi (argon2id, m=65536/t=4/p=1 – identisch zu
den PHP-Defaults) und sind von PHP password_verify()/password_hashen() voll
kompatibel. Deterministisch (Festwert-Seeds) → reproduzierbare Dateien.
Abhängigkeit: pip3 install argon2-cffi  (nur zum Erzeugen nötig, NICHT für
den Import der fertigen SQL-Dateien).
"""

import os
import random

from argon2 import PasswordHasher, Type

HERE = os.path.dirname(os.path.abspath(__file__))
SQL_DIR = os.path.normpath(os.path.join(HERE, "..", "..", "database", "seeds", "dev_test", "sql"))

random.seed(20261213)
PH = PasswordHasher(time_cost=4, memory_cost=65536, parallelism=1, type=Type.ID)

PW_KUNDE = "Kunde#2026x"
PW_PERSONAL = "Personal#26"
PW_ADMIN = "Admin#2026!"
PW_HAUP = "AdminHaupt#2026!"
H_KUNDE = PH.hash(PW_KUNDE)
H_PERSONAL = PH.hash(PW_PERSONAL)
H_ADMIN = PH.hash(PW_ADMIN)
H_HAUP = PH.hash(PW_HAUP)


def q(s):
    """SQL-Einzelquote-String escapen."""
    return "'" + str(s).replace("\\", "\\\\").replace("'", "''") + "'"


# ---------------------------------------------------------------------------
# Stammdaten (spiegeln seed_personal.php / seed_bulk.php)
# ---------------------------------------------------------------------------
# Rev. 94: name = Benutzername (test1 … test8) — login accepts username OR email.
TESTKUNDEN = [(109 + i, f"test{i}@example.org", f"test{i}") for i in range(1, 9)]

STAFF = [
    # (ID, Username, E-Mail oder None, Abteilung, PersonalNummer)
    (120, "kasse", "kasse@cinehaus.local", "Kasse", "P-000101"),
    (121, "einlass", None, "Einlass", "P-000102"),
    (122, "service", "service@cinehaus.local", "Service", "P-000103"),
    (123, "buchhaltung", None, "Buchhaltung", "P-000104"),
]

STAFF_BULK = [
    # (ID, Benutzername=flastname (Website), E-Mail=flastname@, Anzeigename, Abteilung, PersonalNummer)
    (170, "lbergmann", "lbergmann@cinehaus.local", "Lena Bergmann", "Kasse", "P-000301"),
    (171, "trauber", "trauber@cinehaus.local", "Tim Rauber", "Einlass", "P-000302"),
    (172, "mschulz", "mschulz@cinehaus.local", "Miriam Schulz", "Service", "P-000303"),
    (173, "rkuhn", "rkuhn@cinehaus.local", "Robert Kuhn", "Buchhaltung", "P-000304"),
    (174, "esommer", "esommer@cinehaus.local", "Evelyn Sommer", "Einlass", "P-000305"),
    (175, "dkrause", "dkrause@cinehaus.local", "David Krause", "Betrieb", "P-000306"),
]

# Rev. 94: name = Benutzername (mitglied01 … mitglied20) — username OR email login.
MITGLIEDER_BULK = [
    (179 + i, f"mitglied{i:02d}@example.org", f"mitglied{i:02d}",
     "monat" if i % 2 == 0 else "jahr")
    for i in range(1, 21)
]

# Vorstellungen (IDs 6–27 aus cinehausdb.sql) -> Saal
VORSTELLUNGEN = {
    6: 1, 7: 2, 8: 1, 9: 2, 10: 1, 11: 3, 12: 3, 13: 4, 14: 3, 15: 1,
    16: 2, 17: 1, 18: 4, 19: 4, 20: 5, 21: 5, 22: 6, 23: 6, 24: 2,
    25: 3, 26: 7, 27: 8,
}
# Saal -> (Reihen, Spalten) gemäss Rev. 11.1/A3-Schema
SAAL_MASS = {1: (8, 10), 2: (8, 10), 7: (8, 10), 3: (5, 6), 4: (5, 6),
             5: (5, 6), 6: (5, 6), 8: (5, 5), 9: (5, 5)}

# Snack-Preise IDs 1–54 (Katalog aus cinehausdb.sql)
SNACK_PREISE = {
    1: 2.60, 2: 3.50, 3: 2.60, 4: 3.50, 5: 2.60, 6: 2.60, 7: 2.90, 8: 2.90,
    9: 2.90, 10: 2.50, 11: 1.80, 12: 2.50, 13: 2.50, 14: 2.60, 15: 2.60,
    16: 3.50, 17: 3.90, 18: 2.90, 19: 3.90, 20: 2.30, 21: 2.30, 22: 1.80,
    23: 2.80, 24: 1.80, 25: 2.50, 26: 2.50, 27: 4.50, 28: 5.90, 29: 4.90,
    30: 6.50, 31: 4.90, 32: 3.50, 33: 5.50, 34: 7.50, 35: 2.50, 36: 2.90,
    37: 2.20, 38: 1.80, 39: 2.50, 40: 3.50, 41: 2.90, 42: 2.50, 43: 1.80,
    44: 2.20, 45: 3.50, 46: 3.50, 47: 3.50, 48: 3.90, 49: 1.50, 50: 1.50,
    51: 3.90, 52: 5.90, 53: 12.90, 54: 20.90,
}

GAESTEBUCH_TEXTS = [
    "Super Vorstellung, der Saal war perfekt temperiert – kommen gerne wieder!",
    "Die Pärchensitze in Loge sind really toll, vor allem mit dem Kombi-Paket.",
    "Guter Film, aber das Popcorn könnte etwas günstiger sein.",
    "Online-Buchung lief flutschend, der Gutschein wurde automatisch abgezogen.",
    "Die Bar-Cocktails sind eine gute Ergänzung zum Kinobesuch.",
    "Kinderkino am Samstag war ein Hit – nette Organisation am Einlass.",
    "IMAX-Bild ist beeindruckend, die Sitze bequem.",
    "Tolles Team an der Kasse, freundlich und schnell.",
    "Premiere-Event mit Lounge-Paket: absolute Empfehlung!",
    "Etwas voll bei den Trailer-Schauen, aber ansonsten sauber und freundlich.",
]

STATUS_GEWICHTET = ["reserviert"] * 6 + ["abgeholt"] * 3 + ["storniert"]


def generiere_01() -> str:
    """01_seed_accounts.sql: alle Konten + Verzeichnis + Mitgliedschaften."""
    alle_emails = [em for _, em, _ in TESTKUNDEN]
    alle_emails += [em for _, _, em, _, _ in STAFF if em]
    alle_emails += ["admin@cinehaus.local", "admin.haupt@cinehaus.local"]
    alle_emails += [em for _, _, em, _, _, _ in STAFF_BULK]
    alle_emails += [em for _, em, _, _ in MITGLIEDER_BULK]
    alle_emails += ["mitglied@example.org", "mitglied.monat@example.org"]

    L = []
    A = L.append
    A("-- ---------------------------------------------------------------------------")
    A("-- CINEHAUS – SEED 01: ALLE TEST-KONTEN (statischer SQL-Weg, ohne PHP-CLI)")
    A("--")
    A("-- Erzeugt von: app/tools/generate_sql_seeds.py (argon2id-Hashes,")
    A("-- identisch zu den PHP-Defaults; von password_verify() kompatibel).")
    A("-- IDEMPOTENT: eigene ID-Bereiche (110–199) werden zuerst geleert.")
    A("-- Das bestehende Admin-Konto admin@cinehaus.local (z. B. ID 1) wird NICHT")
    A("-- gelöscht, sondern auf den Demo-Stand gebracht (Passwort Admin#2026!,")
    A("-- Rolle mgmt, Aktiv) – der Login mit den dokumentierten Zugangsdaten")
    A("-- funktioniert danach.")
    A("--")
    A("-- Import:  sudo mariadb -u root < database/seeds/dev_test/sql/01_seed_accounts.sql")
    A("-- (zuvor: 00_setup_db_and_users.sql + cinehausdb.sql)")
    A("-- Logindaten: test_credentials.md (Abschnitt 1)")
    A("-- ---------------------------------------------------------------------------")
    A("")
    A("SET NAMES utf8mb4;")
    A("CREATE DATABASE IF NOT EXISTS `cinemagsys`")
    A("  DEFAULT CHARACTER SET utf8mb4 COLLATE=utf8mb4_unicode_ci;")
    A("USE `cinemagsys`;")
    A("")
    A("-- 0) Cleanup der EIGENEN ID-Bereiche (FK-sichere Reihenfolge) -----------")
    A("DELETE FROM LoginVersuch WHERE Email IN (" + ", ".join(q(e) for e in alle_emails) + ");")
    A("DELETE FROM AenderungsLog WHERE ID_Benutzer BETWEEN 110 AND 199;")
    A("DELETE FROM MitgliedAbo  WHERE ID_Benutzer BETWEEN 110 AND 199;")
    A("DELETE FROM Mitarbeiter  WHERE ID_Benutzer BETWEEN 110 AND 199;")
    A("DELETE FROM Benutzer     WHERE ID_Benutzer BETWEEN 110 AND 199;")
    A("")
    A(f"-- 1) 8 Testkunden (IDs 110–117, Passwort {PW_KUNDE}) ---------------------")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    for i, (bid, email, name) in enumerate(TESTKUNDEN):
        k = "," if i < len(TESTKUNDEN) - 1 else ";"
        A(f"  ({bid}, {q(email)}, {q(name)}, {q(H_KUNDE)}, 'kunde', 1){k}")
    A("")
    A(f"-- 2) 4 Mitarbeiter-Konten (IDs 120–123, gemeinsames Passwort {PW_PERSONAL})")
    A("--    zwei ohne E-Mail → Demo des Username-Only-Logins für Personal")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    for i, (bid, uname, email, _, _) in enumerate(STAFF):
        k = "," if i < len(STAFF) - 1 else ";"
        es = "NULL" if email is None else q(email)
        A(f"  ({bid}, {es}, {q(uname)}, {q(H_PERSONAL)}, 'mitarbeiter', 1){k}")
    A("INSERT IGNORE INTO `Mitarbeiter` (`ID_Benutzer`, `PersonalNummer`, `Rolle`, `Abteilung`, `ID_ErstelltVon`) VALUES")
    for i, (bid, _, _, abt, pn) in enumerate(STAFF):
        k = "," if i < len(STAFF) - 1 else ";"
        A(f"  ({bid}, {q(pn)}, 'mitarbeiter', {q(abt)}, (SELECT `ID_Benutzer` FROM `Benutzer` WHERE `Email` = 'admin@cinehaus.local')){k}")
    A("")
    A(f"-- 3) Admin-Demo-Konto admin@cinehaus.local (Passwort {PW_ADMIN}) ----------")
    A("--    Existiert das Konto schon (z. B. ID 1), überspringt INSERT IGNORE die")
    A("--    Zeile (UNIQUE auf Email) und das BESTEHENDE Konto wird auf den Demo-")
    A("--    Stand gebracht → Login mit dokumentierten Zugangsdaten funktioniert.")
    A("INSERT IGNORE INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    A(f"  (130, 'admin@cinehaus.local', 'Admin', {q(H_ADMIN)}, 'mgmt', 1);")
    A(f"UPDATE `Benutzer` SET `PassHash` = {q(H_ADMIN)}, `Rolle` = 'mgmt', `Aktiv` = 1")
    A(" WHERE `Email` = 'admin@cinehaus.local';")
    A("INSERT IGNORE INTO `Mitarbeiter` (`ID_Benutzer`, `PersonalNummer`, `Rolle`, `ID_ErstelltVon`)")
    A(" SELECT `ID_Benutzer`, 'P-000001', 'admin', NULL FROM `Benutzer`")
    A(" WHERE `Email` = 'admin@cinehaus.local';")
    A("")
    A(f"-- 4) 2 Mitglieder-Konten (IDs 140–141, Passwort {PW_KUNDE}) ---------------")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    # Rev. 94: name = Benutzername (mitglied / mitglied.monat) — username OR email login.
    A(f"  (140, 'mitglied@example.org', 'mitglied', {q(H_KUNDE)}, 'kunde', 1),")
    A(f"  (141, 'mitglied.monat@example.org', 'mitglied.monat', {q(H_KUNDE)}, 'kunde', 1);")
    A("UPDATE `Benutzer` SET `Mitgliedschaft` = 'jahr',")
    A("  `MitgliedSeit` = DATE_SUB(CURDATE(), INTERVAL 365 DAY),")
    A("  `MitgliedBis`  = DATE_ADD(CURDATE(), INTERVAL 365 DAY) WHERE `ID_Benutzer` = 140;")
    A("UPDATE `Benutzer` SET `Mitgliedschaft` = 'monat',")
    A("  `MitgliedSeit` = DATE_SUB(CURDATE(), INTERVAL 15 DAY),")
    A("  `MitgliedBis`  = DATE_ADD(CURDATE(), INTERVAL 15 DAY)  WHERE `ID_Benutzer` = 141;")
    A("INSERT INTO `MitgliedAbo` (`ID_Benutzer`, `Typ`, `Status`, `StartDatum`, `GueltigBis`, `Preis`, `TransaktionId`) VALUES")
    A("  (140, 'jahr', 'aktiv', DATE_SUB(CURDATE(), INTERVAL 365 DAY), DATE_ADD(CURDATE(), INTERVAL 365 DAY), 49.00, 'SEED-PERSONAL-140'),")
    A("  (141, 'monat', 'aktiv', DATE_SUB(CURDATE(), INTERVAL 15 DAY), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 4.90, 'SEED-PERSONAL-141');")
    A("")
    A(f"-- 5) Admin Haupt (ID 160, zweiter mgmt-Account, Passwort {PW_HAUP}) -------")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    A(f"  (160, 'admin.haupt@cinehaus.local', 'Admin Haupt', {q(H_HAUP)}, 'mgmt', 1);")
    A("INSERT IGNORE INTO `Mitarbeiter` (`ID_Benutzer`, `PersonalNummer`, `Rolle`, `ID_ErstelltVon`)")
    A(" VALUES (160, 'P-000002', 'admin', (SELECT `ID_Benutzer` FROM (SELECT `ID_Benutzer` FROM `Benutzer` WHERE `Email` = 'admin@cinehaus.local') t));")
    A("")
    A(f"-- 6) 6 Mitarbeiter mit Namen (IDs 170–175, gemeinsames Passwort {PW_PERSONAL})")
    A("--    Benutzer.Name = Website-Login (flastname); E-Mail = flastname@cinehaus.local.")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    for i, (bid, uname, email, _name, _, _) in enumerate(STAFF_BULK):
        k = "," if i < len(STAFF_BULK) - 1 else ";"
        A(f"  ({bid}, {q(email)}, {q(uname)}, {q(H_PERSONAL)}, 'mitarbeiter', 1){k}")
    A("INSERT IGNORE INTO `Mitarbeiter` (`ID_Benutzer`, `PersonalNummer`, `Rolle`, `Abteilung`, `ID_ErstelltVon`) VALUES")
    for i, (bid, _, _, _, abt, pn) in enumerate(STAFF_BULK):
        k = "," if i < len(STAFF_BULK) - 1 else ";"
        A(f"  ({bid}, {q(pn)}, 'mitarbeiter', {q(abt)}, 160){k}")
    A("")
    A(f"-- 7) 20 Mitglieder (IDs 180–199, Passwort {PW_KUNDE}) ----------------------")
    A("--    gültig ab dem nächsten Montag bis 31.12.2050 (Kundenauftrag)")
    A("INSERT INTO `Benutzer` (`ID_Benutzer`, `Email`, `Name`, `PassHash`, `Rolle`, `Aktiv`) VALUES")
    for i, (bid, email, name, _) in enumerate(MITGLIEDER_BULK):
        k = "," if i < len(MITGLIEDER_BULK) - 1 else ";"
        A(f"  ({bid}, {q(email)}, {q(name)}, {q(H_KUNDE)}, 'kunde', 1){k}")
    A("-- Mitgliedschaft: nächster Montag (0 Tage wenn heute Montag) bis 2050-12-31")
    A("UPDATE `Benutzer` SET")
    A("  `Mitgliedschaft` = IF(MOD(`ID_Benutzer`, 2) = 0, 'monat', 'jahr'),")
    A("  `MitgliedSeit` = DATE_ADD(CURDATE(), INTERVAL MOD(9 - DAYOFWEEK(CURDATE()), 7) DAY),")
    A("  `MitgliedBis`  = '2050-12-31'")
    A(" WHERE `ID_Benutzer` BETWEEN 180 AND 199;")
    A("INSERT INTO `MitgliedAbo` (`ID_Benutzer`, `Typ`, `Status`, `StartDatum`, `GueltigBis`, `Preis`, `TransaktionId`)")
    A(" SELECT `ID_Benutzer`, IF(MOD(`ID_Benutzer`, 2) = 0, 'monat', 'jahr'), 'aktiv',")
    A("        DATE_ADD(CURDATE(), INTERVAL MOD(9 - DAYOFWEEK(CURDATE()), 7) DAY),")
    A("        '2050-12-31', IF(MOD(`ID_Benutzer`, 2) = 0, 4.90, 49.00),")
    A("        CONCAT('SEED-BULK-', `ID_Benutzer`)")
    A(" FROM `Benutzer` WHERE `ID_Benutzer` BETWEEN 180 AND 199;")
    A("")
    A("-- 8) Verifikation -----------------------------------------------------------")
    A("SELECT")
    A("  (SELECT COUNT(*) FROM `Benutzer` WHERE `ID_Benutzer` BETWEEN 110 AND 199) AS konten_110_199,")
    A("  (SELECT COUNT(*) FROM `Mitarbeiter`) AS mitarbeiter_verzeichnis,")
    A("  (SELECT COUNT(*) FROM `MitgliedAbo` WHERE `GueltigBis` = '2050-12-31') AS mitglieder_bis_2050;")
    A("")
    A("SELECT '01_seed_accounts OK' AS ergebnis;")
    return "\n".join(L) + "\n"


def generiere_02() -> str:
    """02_seed_bulk.sql: 300 Reservierungen + Gutscheine + Belege + Gästebuch."""
    L = []
    A = L.append
    A("-- ---------------------------------------------------------------------------")
    A("-- CINEHAUS – SEED 02: BULK-TESTDATEN (~440 Datensätze, statischer SQL-Weg)")
    A("--")
    A("-- Erzeugt von: app/tools/generate_sql_seeds.py (deterministisch).")
    A("-- Inhalt: 300 Reservierungen (IDs 9500–9799, inkl. Sitzbelegung +")
    A("--   Snack-Positionen), 50 Gutscheine (8500–8549), 20 Zahlungen +")
    A("--   Rechnungen (simulation), 50 Gästebuch-Einträge (7500–7549).")
    A("-- IDEMPOTENT: eigene ID-Bereiche werden zuerst geleert.")
    A("--")
    A("-- Import:  sudo mariadb -u root < database/seeds/dev_test/sql/02_seed_bulk.sql")
    A("-- (zuvor: cinehausdb.sql + 01_seed_accounts.sql – die Buchungen verknüpfen")
    A("--   Benutzer 180–199 und Vorstellungen 6–27, die dort bzw. im Schema")
    A("--   angelegt werden.)")
    A("-- ---------------------------------------------------------------------------")
    A("")
    A("SET NAMES utf8mb4;")
    A("USE `cinemagsys`;")
    A("")
    A("-- 0) Cleanup der EIGENEN ID-Bereiche (FK-sichere Reihenfolge) --------------")
    A("-- Res_position fällt per FK (ON DELETE CASCADE) mit den Reservierungen weg;")
    A("-- Res_beinh_Platz hat KEIN Cascade (RESTRICT) → explizit vorher löschen.")
    A("DELETE FROM Zahlung  WHERE `ID_Reservierung` BETWEEN 9500 AND 9799;")
    A("DELETE FROM Rechnung WHERE `ID_Reservierung` BETWEEN 9500 AND 9799;")
    A("DELETE FROM `Res_beinh_Platz` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799;")
    A("DELETE FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799;")
    A("DELETE FROM `Gutschein` WHERE `ID` BETWEEN 8500 AND 8549;")
    A("DELETE FROM `gaestebuch` WHERE `id` BETWEEN 7500 AND 7549;")
    A("")

    # --- Gutscheine (deterministisch, wie seed_bulk.php) ----------------------
    gutscheine = []
    for i in range(1, 51):
        gid = 8499 + i
        typ = "prozent" if i % 3 == 0 else "betrag"
        wert = 10 + (i % 4) * 5 if typ == "prozent" else round(5.00 + (i % 6) * 2.50, 2)
        status = "gesperrt" if i % 5 == 0 else "offen"
        owner = 180 + (i % 20)   # Mitglieder-Bulk (aus 01_seed_accounts.sql)
        gutscheine.append((gid, owner, f"CH-BULK{i:04d}", typ, wert, status))
    A(f"-- 1) 50 Gutscheine (IDs 8500–8549, Codes CH-BULK0001 … CH-BULK0050)")
    A("INSERT INTO `Gutschein` (`ID`, `ID_Benutzer`, `Code`, `Typ`, `Wert`, `Status`, `EingeloestAm`) VALUES")
    for i, g in enumerate(gutscheine):
        k = "," if i < len(gutscheine) - 1 else ";"
        A(f"  ({g[0]}, {g[1]}, {q(g[2])}, '{g[3]}', {g[4]:.2f}, '{g[5]}', NULL){k}")
    A("")

    # --- 300 Reservierungen (Sitze + Snacks tracking, wie seed_bulk.php) ------
    sitz_pool = {}
    for vid, saal in VORSTELLUNGEN.items():
        reihen, spalten = SAAL_MASS[saal]
        pool = [(r, c) for r in range(1, reihen + 1) for c in range(1, spalten + 1)]
        random.shuffle(pool)
        sitz_pool[vid] = pool
    zeiger = {vid: 0 for vid in VORSTELLUNGEN}

    positionen = []   # (resId, snackId, anzahl, einzelpreis)
    sitze = []        # (resId, vid, reihe, spalte)
    einloesungen = [] # (resId, gutId)
    buchungen = []    # Zeilen für Reservierung

    for i in range(300):
        res = 9500 + i
        vid = random.choice(sorted(VORSTELLUNGEN))
        # 10 % Gastbuchungen (ohne Konto), Rest Mitglieder aus 180–199
        if random.randint(1, 10) > 1:
            m = MITGLIEDER_BULK[random.randint(0, 19)]
            bid, bname, bmail = m[0], m[2], m[1]
        else:
            bid, bname, bmail = None, f"Gast {i}", f"gast{i}@example.org"
        anzahl = random.randint(1, 4)
        status = random.choice(STATUS_GEWICHTET)

        preis = 0.0
        for _ in range(anzahl):
            preis += random.randint(850, 1500) / 100   # 8,50–15,00 € je Ticket

        # Snacks zu ca. 50 % der Buchungen (1–2 Positionen à 1–2 Stück)
        if random.randint(1, 100) <= 50:
            for sid in random.sample(sorted(SNACK_PREISE), random.randint(1, 2)):
                sn = random.randint(1, 2)
                positionen.append((res, sid, sn, SNACK_PREISE[sid]))
                preis += SNACK_PREISE[sid] * sn

        # Gutschein: jede 60. Buchung (i%60, i>0) löst einen Gutschein ein
        gut = None
        if i > 0 and i % 60 == 0:
            gut = 8500 + random.randint(0, 49)
            preis = round(preis - preis * random.randint(10, 15) / 100, 2)
            einloesungen.append((res, gut))

        buchungen.append((res, vid, bid, bname, bmail, anzahl, status,
                          round(preis, 2), gut))

        # Sitzbelegung nur für aktive Buchungen (storniert = Sitze wieder frei)
        if status != "storniert":
            pool = sitz_pool[vid]
            gelegt = 0
            while gelegt < anzahl and zeiger[vid] < len(pool):
                r, c = pool[zeiger[vid]]
                zeiger[vid] += 1
                gelegt += 1
                sitze.append((res, vid, r, c))

    A("-- 2) 300 Reservierungen (IDs 9500–9799) inkl. Sitzbelegung + Snacks ------")
    A("--    Status-Mix reserviert/abgeholt/storniert; 10 % Gastbuchungen ohne")
    A("--    Konto; jede 60. Buchung löst einen Gutschein ein (siehe UPDATE unten).")
    for start in range(0, len(buchungen), 50):
        chunk = buchungen[start:start + 50]
        A("INSERT INTO `Reservierung` (`ID_Reservierung`, `ID_Auffuehrung`, `ID_Benutzer`,")
        A("    `Name`, `Mail`, `Anzahl`, `Status`, `GesamtPreis`, `ID_Gutschein`) VALUES")
        for j, b in enumerate(chunk):
            k = "," if j < len(chunk) - 1 else ";"
            bid = "NULL" if b[2] is None else str(b[2])
            gut = "NULL" if b[8] is None else str(b[8])
            A(f"  ({b[0]}, {b[1]}, {bid}, {q(b[3])}, {q(b[4])}, {b[5]}, '{b[6]}', {b[7]:.2f}, {gut}){k}")
    A("")
    A("-- 3) Sitzbelegung (Res_beinh_Platz) – unique je Vorstellung garantiert ----")
    for start in range(0, len(sitze), 100):
        chunk = sitze[start:start + 100]
        A("INSERT INTO `Res_beinh_Platz` (`ID_Reservierung`, `ID_Auffuehrung`, `Reihe`, `Spalte`) VALUES")
        for j, s in enumerate(chunk):
            k = "," if j < len(chunk) - 1 else ";"
            A(f"  ({s[0]}, {s[1]}, {s[2]}, {s[3]}){k}")
    A("")
    A("-- 4) Snack-Positionen (Res_position) – UNIQUE je Buchung + Snack ---------")
    for start in range(0, len(positionen), 100):
        chunk = positionen[start:start + 100]
        A("INSERT INTO `Res_position` (`ID_Reservierung`, `ID_Snack`, `Anzahl`, `Einzelpreis`) VALUES")
        for j, p in enumerate(chunk):
            k = "," if j < len(chunk) - 1 else ";"
            A(f"  ({p[0]}, {p[1]}, {p[2]}, {p[3]:.2f}){k}")
    A("")
    A("-- 5) Eingelöste Gutscheine nachziehen (Status + Verknüpfung) -------------")
    for res, gut in einloesungen:
        A(f"UPDATE `Gutschein` SET `Status` = 'eingeloest', `EingeloestAm` = NOW(),")
        A(f"  `ID_Reservierung` = {res} WHERE `ID` = {gut};")
    A("")
    A("-- 6) 20 Zahlungen + Rechnungen (simulation) zu ausgewählten Buchungen ----")
    res_zahlung = ", ".join(str(9500 + 15 * i) for i in range(20))
    A("INSERT INTO `Zahlung` (`ID_Reservierung`, `Anbieter`, `Modus`, `TransaktionId`,")
    A("    `Betrag`, `Waehrung`, `Status`)")
    A("SELECT `ID_Reservierung`,")
    A("  ELT(1 + MOD(`ID_Reservierung`, 3), 'paypal', 'stripe', 'kreditkarte'),")
    A("  'simulation',")
    A("  CONCAT('SIM-BULK-', MD5(CONCAT('bulk-zahlung-', `ID_Reservierung`))),")
    A("  `GesamtPreis`, 'EUR',")
    A("  IF(MOD(`ID_Reservierung`, 7) = 3, 'fehlgeschlagen', 'bestätigt')")
    A(" FROM `Reservierung` WHERE `ID_Reservierung` IN (" + res_zahlung + ");")
    A("")
    A("INSERT INTO `Rechnung` (`RechnungsNummer`, `ID_Reservierung`, `KundenNummer`, `Typ`,")
    A("    `BetragNetto`, `BetragUst`, `BetragBrutto`, `Datum`, `Status`)")
    A("SELECT CONCAT('RE-', YEAR(CURDATE()), '-', LPAD(`ID_Reservierung`, 5, '0')),")
    A("  `ID_Reservierung`,")
    A("  CONCAT('K-', LPAD(`ID_Reservierung`, 6, '0')),")
    A("  IF(MOD(`ID_Reservierung`, 2) = 0, 'rechnung', 'buchungsbestaetigung'),")
    A("  ROUND(`Betrag` / 1.19, 2),")
    A("  ROUND(`Betrag` - ROUND(`Betrag` / 1.19, 2), 2),")
    A("  `Betrag`, CURDATE(), 'bezahlt'")
    A(" FROM `Zahlung` WHERE `ID_Reservierung` IN (" + res_zahlung + ")")
    A("   AND `Status` = 'bestätigt';")
    A("")
    A("-- 7) 50 Gästebuch-Einträge (IDs 7500–7549) --------------------------------")
    A("INSERT INTO `gaestebuch` (`id`, `name`, `mail`, `text`) VALUES")
    for i in range(50):
        m = MITGLIEDER_BULK[i % 20]
        k = "," if i < 49 else ";"
        A(f"  ({7500 + i}, {q(m[2])}, {q(m[1])}, {q(GAESTEBUCH_TEXTS[i % 10])}){k}")
    A("")
    A("-- 8) Verifikation (Datenbank-Check) ---------------------------------------")
    A("SELECT")
    A("  (SELECT COUNT(*) FROM `Reservierung` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799) AS reservierungen,")
    A("  (SELECT COUNT(*) FROM `Res_beinh_Platz` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799) AS sitzbelegungen,")
    A("  (SELECT COUNT(*) FROM `Res_position` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799) AS snack_positionen,")
    A("  (SELECT COUNT(*) FROM `Gutschein` WHERE `ID` BETWEEN 8500 AND 8549) AS gutscheine,")
    A("  (SELECT COUNT(*) FROM `Zahlung` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799) AS zahlungen,")
    A("  (SELECT COUNT(*) FROM `Rechnung` WHERE `ID_Reservierung` BETWEEN 9500 AND 9799) AS rechnungen,")
    A("  (SELECT COUNT(*) FROM `gaestebuch` WHERE `id` BETWEEN 7500 AND 7549) AS gaestebuch_eintraege;")
    A("")
    A("SELECT '02_seed_bulk OK' AS ergebnis;")
    return "\n".join(L) + "\n"


def main():
    os.makedirs(SQL_DIR, exist_ok=True)
    p1 = os.path.join(SQL_DIR, "01_seed_accounts.sql")
    p2 = os.path.join(SQL_DIR, "02_seed_bulk.sql")
    with open(p1, "w", encoding="utf-8") as f:
        f.write(generiere_01())
    with open(p2, "w", encoding="utf-8") as f:
        f.write(generiere_02())
    print("argon2id-Hashes (Kompatibel zu PHP password_verify):")
    for name, hsh in [("Kunde#2026x", H_KUNDE), ("Personal#26", H_PERSONAL),
                      ("Admin#2026!", H_ADMIN), ("AdminHaupt#2026!", H_HAUP)]:
        print(f"  {name:16} {hsh[:48]}...")
    print(f"Erzeugt: {p1}")
    print(f"Erzeugt: {p2}")


if __name__ == "__main__":
    main()