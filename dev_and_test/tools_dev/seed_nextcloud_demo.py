#!/usr/bin/env python3
"""seed_nextcloud_demo.py — Rev. 108: controlled Nextcloud demo seed (cap 75).

Replaces sprawling test data with a clean, realistic demo set totalling exactly
75 objects and removes the old demo band first:

    8  folders        CINEHAUS-Demo/ (+ 7 theme folders)
    40 files          real cinema content (SOPs, schedules, films, menus, …)
    15 Talk messages  realistic staff chat in "Cinehaus-Demo-Chat"
    12 mails          realistic business mails (Stalwart submission)
    -- = 75 objects

Cleanup (before seeding): WebDAV-deletes the previous demo folders
(`CINEHAUS-Demo` and the legacy `Cinehaus` folder from seed_infra.sh) and the
demo Talk room, so re-running converges to the same state. LDAP accounts and
arbitrary user data are NEVER touched.

Usage (host, needs docker + a running Nextcloud):
    python3 dev_and_test/tools_dev/seed_nextcloud_demo.py
    # options: --no-clean --no-mail --reset-mail --dry-run
"""
from __future__ import annotations

import argparse
import base64
import json
import os
import smtplib
import ssl
import sys
import urllib.error
import urllib.parse
import urllib.request
from email.message import EmailMessage
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
ENV = ROOT / "dev_and_test/docker_containers/.env"
STATE = Path(__file__).resolve().parent / "nextcloud_demo_state.json"

DEMO_ROOT = "CINEHAUS-Demo"
LEGACY_FOLDERS = ["Cinehaus", DEMO_ROOT]  # old seed_infra folder + new demo band
TALK_ROOM_NAME = "Cinehaus-Demo-Chat"


def env_get(key: str, default: str = "") -> str:
    if ENV.exists():
        for line in ENV.read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


NC_URL = env_get("CINEHAUS_URL_NEXTCLOUD", "http://localhost:8080").rstrip("/")
NC_USER = env_get("NEXTCLOUD_ADMIN_USER", "NCAdmin")
NC_PASS = env_get("NEXTCLOUD_ADMIN_PASS", "")
_BASIC = "Basic " + base64.b64encode(f"{NC_USER}:{NC_PASS}".encode()).decode("utf-8")


def dav(method: str, path: str, data: bytes | None = None, ctype: str = "text/plain") -> int:
    """Nextcloud WebDAV request for the admin user; returns HTTP status (0 = error)."""
    url = f"{NC_URL}/remote.php/dav/files/{NC_USER}/{urllib.parse.quote(path)}"
    req = urllib.request.Request(url, data=data, method=method)
    req.add_header("Authorization", _BASIC)
    if data is not None:
        req.add_header("Content-Type", ctype)
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return int(r.status)
    except urllib.error.HTTPError as e:
        return int(e.code)
    except Exception:  # noqa: BLE001
        return 0


def ocs(method: str, url: str, params: dict | None = None) -> tuple[int, dict]:
    """Nextcloud OCS request (Talk API); returns (status, json)."""
    data = urllib.parse.urlencode(params).encode("utf-8") if params else None
    req = urllib.request.Request(url, data=data, method=method)
    req.add_header("Authorization", _BASIC)
    req.add_header("OCS-APIRequest", "true")
    req.add_header("Accept", "application/json")
    if data is not None:
        req.add_header("Content-Type", "application/x-www-form-urlencoded")
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            body = r.read().decode("utf-8", "replace")
            try:
                return int(r.status), json.loads(body)
            except Exception:  # noqa: BLE001
                return int(r.status), {}
    except urllib.error.HTTPError as e:
        try:
            return int(e.code), json.loads(e.read().decode("utf-8", "replace"))
        except Exception:  # noqa: BLE001
            return int(e.code), {}
    except Exception:  # noqa: BLE001
        return 0, {}


def ocs_data(payload: dict) -> object:
    return (payload or {}).get("ocs", {}).get("data")

# --- Demo content (deterministic + realistic) --------------------------------
FOLDERS = [
    "CINEHAUS-Demo",
    "CINEHAUS-Demo/01_Spielplan",
    "CINEHAUS-Demo/02_SOPs",
    "CINEHAUS-Demo/03_Marketing",
    "CINEHAUS-Demo/04_Buchhaltung",
    "CINEHAUS-Demo/05_Technik",
    "CINEHAUS-Demo/06_Personal",
    "CINEHAUS-Demo/07_Gastronomie",
]

FILMS = [
    ("Avatar: Fire and Ash", "Sci-Fi", 195, "3D / OV", "Saal Violett (IMAX)"),
    ("Inside Out 2", "Animation", 96, "2D / DE", "Saal Grün"),
    ("Deadpool & Wolverine", "Action", 128, "2D / OV", "Saal Rot"),
    ("Alien: Romulus", "Horror", 119, "2D / OV", "Saal Blau"),
    ("Die Schöne und das Biest", "Fantasy", 130, "2D / DE", "Saal Gelb"),
    ("Fast & Furious 8", "Action", 136, "2D / OV", "Saal Orange"),
    ("Ghost in the Shell", "Sci-Fi", 107, "3D / OV", "Saal Türkis"),
    ("Kong: Skull Island", "Abenteuer", 119, "3D / DE", "Saal Rot"),
    ("The Boss Baby", "Animation", 97, "2D / DE", "Saal Grün"),
    ("Life", "Thriller", 105, "2D / OV", "Saal Blau"),
]


def build_files() -> list[tuple[str, str]]:
    """Return exactly 40 (path, content) demo files with real cinema content."""
    files: list[tuple[str, str]] = []
    for kw in range(1, 5):  # 4 weekly schedules
        files.append((
            f"CINEHAUS-Demo/01_Spielplan/spielplan_kw{kw:02d}.md",
            f"# Spielplan KW {kw:02d} (Demo)\n\n"
            "| Tag | Saal Rot | Saal Blau | Saal Violett (IMAX) |\n"
            "|-----|----------|-----------|---------------------|\n"
            "| Mo  | 17:00 · 20:15 | 18:00 · 21:00 | 19:30 |\n"
            "| Mi  | 16:30 · 19:45 | 18:15 | 20:00 (OV) |\n"
            "| Fr  | 18:00 · 21:30 | 20:15 | 19:00 · 22:15 |\n"
            "| So  | 11:00 Familienkino | 15:00 | 17:30 |\n",
        ))
    for title, genre, dur, fmt, hall in FILMS:  # 10 film info sheets
        slug = title.lower().replace(":", "").replace("&", "und").replace(" ", "_")
        files.append((
            f"CINEHAUS-Demo/01_Spielplan/film_{slug}.md",
            f"# {title}\n\n- Genre: {genre}\n- Laufzeit: {dur} Min.\n"
            f"- Format/Sprache: {fmt}\n- Hauptsaal: {hall}\n\n"
            "Kurzinfo: Demo-Datenblatt für das Kinopersonal (Inhalt, Startzeiten, FSK).\n",
        ))
    files += [  # 02 SOPs (4)
        ("CINEHAUS-Demo/02_SOPs/sop_oeffnung.md", "# SOP Öffnung\n\n1. Licht & Ton in allen Sälen testen.\n2. Kassensystem starten, Schichtübergabe prüfen.\n3. Theke auffüllen (Popcorn, Getränke).\n4. Türen 15 Min. vor der ersten Vorstellung öffnen.\n"),
        ("CINEHAUS-Demo/02_SOPs/sop_abschluss.md", "# SOP Abschluss\n\n1. Saalrundgang nach dem letzten Gast.\n2. Projektor-Stundenstand notieren.\n3. Kassenabschluss inkl. Zählprotokoll.\n4. Einzahlung an die Buchhaltung übergeben.\n"),
        ("CINEHAUS-Demo/02_SOPs/sop_kasse.md", "# SOP Kasse\n\n- Jede Stornierung wird quittiert.\n- Gutscheine nur einmalig einlösen.\n- Tagesabschluss vor Schichtende.\n- Bei Differenzen sofort Teamleitung informieren.\n"),
        ("CINEHAUS-Demo/02_SOPs/sop_sicherheit.md", "# SOP Sicherheit & Fluchtwege\n\n- Fluchtwege stets freihalten.\n- Notausgänge sind von innen zu öffnen.\n- Bei Alarm: Gäste über die gekennzeichneten Wege ins Freie führen.\n- Sammelplatz: Vorplatz Kino.\n"),
    ]
    files += [  # 03 Marketing (6)
        ("CINEHAUS-Demo/03_Marketing/kampagne_popcorn.md", "# Kampagne: Mega Popcorn & Drink Combo\n\nZeitraum: ganzer Monat.\nBotschaft: „Großes Kino beginnt mit einer Tüte Popcorn.“\nKanäle: Display, Social, Website.\n"),
        ("CINEHAUS-Demo/03_Marketing/kampagne_latenight.md", "# Kampagne: Late-Night Cult Classics\n\nJeden Freitag ab 23:30 Uhr.\nZielgruppe: Filmfans, Studierende.\nCTA: „Mitfeiern und mitzitieren.“\n"),
        ("CINEHAUS-Demo/03_Marketing/kampagne_familien.md", "# Kampagne: Familien-Sonntag\n\nSonntags 11:00 Uhr Kinderkino.\nInklusive: Snack-Paket & Malbuch.\nPreis: Familienpreis.\n"),
        ("CINEHAUS-Demo/03_Marketing/social_media_plan.md", "# Social-Media-Plan (Demo)\n\n- Mo: Wochenstart-Filmtipp\n- Mi: Sneak-Preview-Teaser\n- Fr: Late-Night-Reminder\n- So: Familienkino-Rückblick\n"),
        ("CINEHAUS-Demo/03_Marketing/newsletter_entwurf.md", "# Newsletter-Entwurf\n\nBetreff: Dein Kinoprogramm der Woche\n\nHighlights, neue Menüs und Gewinnspiel – jetzt Tickets sichern.\n"),
        ("CINEHAUS-Demo/03_Marketing/plakat_richtlinien.md", "# Plakat-Richtlinien\n\n- Format A1/A2.\n- Markenfarben: Crimson → Amber.\n- Logo unten rechts.\n- FSK-Angabe gut lesbar.\n"),
    ]
    files += [  # 04 Buchhaltung (4)
        ("CINEHAUS-Demo/04_Buchhaltung/tagesabschluss_vorlage.md", "# Tagesabschluss (Vorlage)\n\n- Datum:\n- Kassenstand Soll/Ist:\n- Zählprotokoll-Nr.:\n- Differenz:\n- Unterschrift:\n"),
        ("CINEHAUS-Demo/04_Buchhaltung/budget_2026.md", "# Budget 2026 (Demo)\n\n- Personal: 42 %\n- Wareneinsatz: 18 %\n- Energie: 9 %\n- Marketing: 7 %\n- Instandhaltung: 6 %\n"),
        ("CINEHAUS-Demo/04_Buchhaltung/mwst_hinweise.md", "# MwSt-Hinweise (Demo)\n\n- Kinotickets: ermäßigter Steuersatz.\n- Gastronomie: gesonderter Steuersatz zu prüfen.\n- Belege vollständig aufbewahren.\n"),
        ("CINEHAUS-Demo/04_Buchhaltung/rechnungsuebersicht.md", "# Rechnungsübersicht (Demo)\n\nAlle Ausgangsrechnungen werden fortlaufend nummeriert und im ERP (Dolibarr/Invoice Ninja) gespiegelt.\n"),
    ]
    files += [  # 05 Technik (4)
        ("CINEHAUS-Demo/05_Technik/projektor_4k.md", "# 4K-Laserprojektion\n\n- Auflösung: 4K UHD\n- Kontrast: HDR\n- Wartung: Staubfilter wöchentlich prüfen\n"),
        ("CINEHAUS-Demo/05_Technik/dolby_atmos.md", "# Dolby Atmos 7.1.4\n\n- 64 Kanäle\n- Deckenlautsprecher aktiv\n- Vor jeder Vorstellung Testtone fahren\n"),
        ("CINEHAUS-Demo/05_Technik/dcp_ablauf.md", "# DCP-Ablauf\n\n1. KDM prüfen (Gültigkeit).\n2. DCP-Playlist laden.\n3. Bild/Ton-Kontrolle.\n4. Startzeitpunkt setzen.\n"),
        ("CINEHAUS-Demo/05_Technik/sitzplan_hinweise.md", "# Sitzplan-Hinweise\n\n- Pärchensitze +4,00 € Zuschlag.\n- Rollstuhlplätze: Reihe 1 / Zugang barrierefrei.\n- Notausgänge links/rechts.\n"),
    ]
    files += [  # 06 Personal (4)
        ("CINEHAUS-Demo/06_Personal/rollen_uebersicht.md", "# Rollenübersicht (Demo)\n\n- Kinoleitung\n- Programm & Booking\n- Kasse & Service\n- Technik & Projektion\n- Gastronomie\n"),
        ("CINEHAUS-Demo/06_Personal/willkommen_team.md", "# Willkommen im Team\n\nSchön, dass du da bist! Bitte lies die SOPs und melde dich bei der Teamleitung.\n"),
        ("CINEHAUS-Demo/06_Personal/schulung_kasse.md", "# Schulung Kasse\n\n- Ticketverkauf\n- Gutscheineinlösung\n- Storno\n- Tagesabschluss\n"),
        ("CINEHAUS-Demo/06_Personal/notfallkontakte.md", "# Notfallkontakte (Demo)\n\n- Teamleitung: intern 100\n- Haustechnik: intern 200\n- Notruf: 112\n"),
    ]
    files += [  # 07 Gastronomie (4)
        ("CINEHAUS-Demo/07_Gastronomie/popcorn_sorten.md", "# Popcorn-Sorten\n\n- Salz\n- Karamell\n- Süß (Schoko)\n\nGrößen: klein / mittel / groß\n"),
        ("CINEHAUS-Demo/07_Gastronomie/getraenke.md", "# Getränke\n\nCola, Fanta, Sprite, Eistee, Apfelschorle, Mineralwasser, Bier, Kaffee, Tee.\n"),
        ("CINEHAUS-Demo/07_Gastronomie/nachos_combos.md", "# Nachos & Combos\n\n- Nachos mit Käse-Dip\n- Nachos mit 2 Dips\n- Kino-Menü Duo / Family\n"),
        ("CINEHAUS-Demo/07_Gastronomie/menue_preise.md", "# Menü-Preise (Demo)\n\n- Menü Solo: 5,90 €\n- Menü Duo: 12,90 €\n- Menü Family: 20,90 €\n"),
    ]
    return files


TALK_MESSAGES = [
    "Willkommen im Cinehaus-Demo-Chat! 👋",
    "Saal Rot: 20:15 läuft heute ausverkauft – bitte Einlass vorbereiten.",
    "Popcorn-Nachschub an der Theke angeliefert.",
    "Erinnerung: 15 Min. vor Beginn Türen öffnen.",
    "Projektor in Saal Blau zeigt Warnhinweis – Technik ist informiert.",
    "IMAX-Vorstellung 19:30: 3D-Brillen aufgefüllt.",
    "Kasse meldet Tagesabschluss erledigt.",
    "Late-Night-Programm Freitag steht – Plakate hängen.",
    "Familien-Sonntag: Malbücher liegen am Einlass bereit.",
    "Hinweis: Kunde hat Jacke im Saal Grün vergessen – Garderobe.",
    "Dolby-Atmos-Test erfolgreich durchgeführt.",
    "Neues Menü 'Duo' ist im System aktiv.",
    "Reinigungsteam kommt um 23:45 Uhr.",
    "Morgen: Sneak Preview – Überraschungsfilm bleibt geheim!",
    "Danke an das ganze Team – starke Woche! 🎬",
]

MAIL_RECIPIENTS = [
    "@SEED_USER@",
    "l.bergmann@cinehaus.local",
    "m.schultz@cinehaus.local",
]

MAILS = [
    ("Wochenprogramm KW 01", "Anbei das aktuelle Programm mit allen Sonder- und Preview-Vorstellungen."),
    ("Kassenabschluss bestätigt", "Der Tagesabschluss wurde geprüft und freigegeben."),
    ("Lieferung Popcorn", "Die Lieferung Popcorn und Nachos ist heute eingetroffen."),
    ("Team-Meeting Freitag", "Kurzes Meeting um 14:00 Uhr im Foyer – bitte pünktlich erscheinen."),
    ("Late-Night-Reihe startet", "Ab diesem Freitag läuft die Late-Night-Cult-Reihe immer um 23:30 Uhr."),
    ("Familien-Sonntag", "Der nächste Familien-Sonntag steht an – Snack-Pakete bitte auffüllen."),
    ("Technik-Wartung", "Am Montag werden die Projektoren gewartet – Saal Blau vormittags geschlossen."),
    ("Gutschein-Aktion", "Die Geschenk-Gutscheine mit 10 % Bonus sind ab sofort erhältlich."),
    ("Rechnung #2026-001", "Die Monatsrechnung wurde erstellt und an die Buchhaltung übermittelt."),
    ("VIP-Lounge-Eröffnung", "Die neue VIP-Recliner-Lounge öffnet nächste Woche mit Tisch-Service."),
    ("Sneak-Preview-Erinnerung", "Mittwoch 20:30 Uhr Sneak Preview – Titel bleibt bis Start geheim."),
    ("Danke für deinen Einsatz", "Vielen Dank für die geleistete Arbeit in dieser Woche!"),
]

def clean_demo() -> None:
    """Delete the previous demo band (folders + demo Talk room only)."""
    print("[nc-demo] Cleanup: entferne alte Demo-Ordner ...", flush=True)
    for folder in LEGACY_FOLDERS:
        code = dav("DELETE", folder)
        print(f"[nc-demo]   DELETE {folder} -> HTTP {code}", flush=True)
    status, payload = ocs("GET", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v4/room")
    rooms = ocs_data(payload) or []
    if isinstance(rooms, list):
        for room in rooms:
            if isinstance(room, dict) and room.get("name") == TALK_ROOM_NAME:
                token = room.get("token")
                if token:
                    st, _ = ocs("DELETE", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v4/room/{token}")
                    print(f"[nc-demo]   DELETE Talk room {token} -> HTTP {st}", flush=True)


def seed_folders_files() -> tuple[int, int]:
    print(f"[nc-demo] Lege {len(FOLDERS)} Ordner an ...", flush=True)
    for folder in FOLDERS:
        dav("MKCOL", folder)
    files = build_files()
    print(f"[nc-demo] Schreibe {len(files)} Dateien ...", flush=True)
    ok = 0
    for path, content in files:
        code = dav("PUT", path, content.encode("utf-8"), "text/markdown")
        if code in (200, 201, 204):
            ok += 1
    return len(FOLDERS), ok


def seed_talk() -> int:
    print("[nc-demo] Talk: Raum + Nachrichten ...", flush=True)
    token = None
    status, payload = ocs("GET", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v4/room")
    rooms = ocs_data(payload) or []
    if isinstance(rooms, list):
        for room in rooms:
            if isinstance(room, dict) and room.get("name") == TALK_ROOM_NAME:
                token = room.get("token")
                break
    if not token:
        st, j = ocs("POST", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v4/room",
                    {"roomType": 3, "roomName": TALK_ROOM_NAME})
        room = ocs_data(j) or {}
        token = room.get("token") if isinstance(room, dict) else None
    if not token:
        print("[nc-demo]   Talk-Raum konnte nicht erstellt werden (Talk aktiv?).", flush=True)
        return 0
    st, j = ocs("GET", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v1/chat/{token}?limit=100")
    existing = ocs_data(j) or []
    if isinstance(existing, list) and len(existing) >= len(TALK_MESSAGES):
        print(f"[nc-demo]   Talk hat bereits {len(existing)} Nachrichten – übersprungen.", flush=True)
        return 0
    sent = 0
    for msg in TALK_MESSAGES:
        st, _ = ocs("POST", f"{NC_URL}/ocs/v2.php/apps/spreed/api/v1/chat/{token}", {"message": msg})
        if st in (200, 201):
            sent += 1
    return sent


def send_mails(reset: bool) -> int:
    seed_user = env_get("STALWART_SEED_USER", "super_admin@cinehaus.local")
    seed_pass = env_get("STALWART_SEED_PASS", "")
    host = env_get("STALWART_SEED_SMTP_HOST", "127.0.0.1")
    port = int(env_get("STALWART_SEED_SMTP_PORT", "8587"))
    if not seed_pass:
        print("[nc-demo] STALWART_SEED_PASS fehlt – Mail-Seeding übersprungen.", flush=True)
        return 0
    state: dict = {}
    if STATE.exists():
        try:
            state = json.loads(STATE.read_text(encoding="utf-8"))
        except Exception:  # noqa: BLE001
            state = {}
    if state.get("mail_done") and not reset:
        print("[nc-demo] Demo-Mails bereits versendet (--reset-mail für erneut).", flush=True)
        return 0
    try:
        srv = smtplib.SMTP(host, port, timeout=20)
        srv.ehlo()
        if srv.has_extn("starttls"):
            srv.starttls(context=ssl._create_unverified_context())
            srv.ehlo()
        srv.login(seed_user, seed_pass)
    except Exception as exc:  # noqa: BLE001
        print(f"[nc-demo] SMTP nicht erreichbar ({str(exc)[:80]}) – Mail übersprungen.", flush=True)
        return 0
    recipients = [r.replace("@SEED_USER@", seed_user) for r in MAIL_RECIPIENTS]
    sent = 0
    for idx, (subject, body) in enumerate(MAILS):
        msg = EmailMessage()
        msg["From"] = seed_user
        msg["To"] = recipients[idx % len(recipients)]
        msg["Subject"] = subject
        msg.set_content(body + "\n\n-- \nCINEHAUS Demo-Mail\n")
        try:
            srv.send_message(msg)
            sent += 1
        except Exception as exc:  # noqa: BLE001
            print(f"[nc-demo] Mail '{subject}' fehlgeschlagen: {str(exc)[:80]}", flush=True)
    try:
        srv.quit()
    except Exception:  # noqa: BLE001
        pass
    state["mail_done"] = True
    STATE.write_text(json.dumps(state, indent=2), encoding="utf-8")
    return sent


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--no-clean", action="store_true", help="nicht vorher bereinigen")
    ap.add_argument("--no-mail", action="store_true", help="keine Mails versenden")
    ap.add_argument("--reset-mail", action="store_true", help="Demo-Mails erneut senden")
    ap.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()
    if not NC_PASS or NC_PASS.startswith("changeme"):
        print("[nc-demo] NEXTCLOUD_ADMIN_PASS fehlt/Platzhalter – erst nc-provision.sh ausführen.", flush=True)
        return 1
    files = build_files()
    total = len(FOLDERS) + len(files) + len(TALK_MESSAGES) + len(MAILS)
    print(f"[nc-demo] Ziel: {len(FOLDERS)} Ordner + {len(files)} Dateien + "
          f"{len(TALK_MESSAGES)} Talk + {len(MAILS)} Mails = {total} Objekte", flush=True)
    if args.dry_run:
        print("[nc-demo] dry-run – keine Änderungen.", flush=True)
        return 0
    if not args.no_clean:
        clean_demo()
    folders, files_ok = seed_folders_files()
    talk = seed_talk()
    mails = 0 if args.no_mail else send_mails(args.reset_mail)
    print(f"[nc-demo] Fertig: {folders} Ordner, {files_ok}/{len(files)} Dateien, "
          f"{talk} Talk-Nachrichten, {mails} Mails.", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())


