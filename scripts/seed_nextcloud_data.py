#!/usr/bin/env python3
"""Phase 3: automated German Nextcloud seeding (Talk, Deck, Mail).

- Talk: purge old rooms, create #Marketing #Events-Planung #Technik-Support
  #Allgemein-Chehaus with German multi-turn conversations by LDAP staff.
- Deck: rebuild 4 German boards (Marketing, Events, Technik, Verwaltung)
  with the exact 4 status columns and German task cards.
- Mail: German test emails with real template attachments as .eml files in
  the Nextcloud folder E-Mail-Test (optional SMTP delivery, see below).
"""
from __future__ import annotations

import argparse
import json
import mimetypes
import os
import smtplib
import sys
from email.message import EmailMessage
from email.utils import formatdate
from pathlib import Path

import requests

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import PROJECT_ROOT, setting, stack_env  # noqa: E402
from seed_nextcloud_deck_data import (  # noqa: E402
    BOARD_COLORS, CARDS, COLUMNS, OLD_BOARD_TITLES)
from seed_nextcloud_talk_data import CHANNELS  # noqa: E402

TEMPLATES_ROOT = Path(os.environ.get(
    "CINEMA_TEMPLATES_ROOT", PROJECT_ROOT.parent / "00_AI_PROJECT_TEMPLATES"))
DEPTS_DIR = TEMPLATES_ROOT / "02_Nextcloud_Abteilungen"
MEMBERS_JSON = (PROJECT_ROOT / "dev_and_test" / "demo_data"
                / "ldap_department_members.json")
MAIL_OUTBOX = PROJECT_ROOT / "dev_and_test" / "demo_data" / "mail_outbox"
MAIL_FOLDER = "E-Mail-Test"


class Nextcloud:
    """Minimal OCS + WebDAV client (admin basic auth, never logs secrets)."""

    def __init__(self, base_url: str, user: str, password: str) -> None:
        self.base = base_url.rstrip("/")
        self.user = user
        self.session = requests.Session()
        self.session.auth = (user, password)
        self.session.headers.update({
            "OCS-APIRequest": "true", "Accept": "application/json"})

    def ocs(self, method: str, path: str, **kwargs):
        return self.session.request(
            method, f"{self.base}/ocs/v2.php/{path.lstrip('/')}",
            timeout=(5, 60), **kwargs)

    def dav_mkcol(self, path: str) -> None:
        self.session.request(
            "MKCOL", f"{self.base}/remote.php/dav/files/{self.user}/{path}",
            timeout=(5, 30))

    def dav_put(self, path: str, content: bytes, ctype: str) -> bool:
        resp = self.session.request(
            "PUT", f"{self.base}/remote.php/dav/files/{self.user}/{path}",
            data=content, headers={"Content-Type": ctype},
            timeout=(10, 120))
        return resp.status_code in (200, 201, 204)


def load_members() -> dict:
    """department key -> [(uid, display_name)] from the LDAP member export."""
    if not MEMBERS_JSON.exists():
        return {}
    raw = json.loads(MEMBERS_JSON.read_text(encoding="utf-8"))
    result: dict = {}

    def collect(node, bucket: list) -> None:
        if isinstance(node, dict):
            uid = node.get("uid") or node.get("username")
            if isinstance(uid, str) and uid:
                display = (node.get("display_name") or node.get("displayName")
                           or node.get("cn") or uid)
                bucket.append((uid, str(display)))
                return
            for value in node.values():
                collect(value, bucket)
        elif isinstance(node, list):
            for item in node:
                collect(item, bucket)

    if isinstance(raw, dict):
        for key, value in raw.items():
            bucket: list = []
            collect(value, bucket)
            result[str(key).lower()] = bucket
    return result


def pick_participants(members: dict, dept_keys: tuple, limit: int = 8) -> list:
    """Pick distinct LDAP users for a channel (dept keys substring match)."""
    pool: list = []
    for key, entries in members.items():
        if "all" in dept_keys or any(part in key for part in dept_keys):
            pool.extend(entries)
    if "all" in dept_keys:
        pool = []
        keys = sorted(members)
        idx = 0
        while len(pool) < limit * 2 and any(len(members[k]) > idx
                                            for k in keys):
            for k in keys:
                if len(members[k]) > idx:
                    pool.append(members[k][idx])
            idx += 1
    seen: set = set()
    picked: list = []
    for uid, name in pool:
        if uid in seen:
            continue
        seen.add(uid)
        picked.append((uid, name))
        if len(picked) >= limit:
            break
    return picked


def seed_talk(nc: Nextcloud, members: dict) -> tuple:
    """Purge old rooms, create the 4 German team channels with dialogs."""
    rooms = nc.ocs("GET", "apps/spreed/api/v4/room").json()
    purged = 0
    for room in (rooms.get("ocs") or {}).get("data") or []:
        if room.get("type") == 1:      # personal "Note to self" rooms
            continue
        resp = nc.ocs("DELETE", f"apps/spreed/api/v4/room/{room['token']}")
        purged += resp.status_code in (200, 204)
    created = messages = 0
    for name, spec in CHANNELS.items():
        res = nc.ocs("POST", "apps/spreed/api/v4/room",
                     json={"roomType": 2, "roomName": name})
        token = ((res.json().get("ocs") or {}).get("data") or {}).get("token")
        if not token:
            print(f"TALK_FAIL {name}: {res.status_code}")
            continue
        created += 1
        for uid, _display in pick_participants(members, spec["depts"]):
            nc.ocs("POST", f"apps/spreed/api/v4/room/{token}/participants",
                   json={"newParticipant": uid, "source": "users"})
        for index, (speaker, text) in enumerate(spec["messages"]):
            resp = nc.ocs("POST", f"apps/spreed/api/v1/chat/{token}", json={
                "message": f"**{speaker}:** {text}",
                "referenceId": f"cinehaus-{token}-{index:02d}-{name[:3]}",
            })
            messages += resp.status_code in (200, 201)
    return purged, created, messages


def seed_deck(nc: Nextcloud) -> tuple:
    """Rebuild the 4 German boards with the exact 4 status columns."""
    boards = nc.ocs("GET", "apps/deck/api/v1.0/boards").json()
    removed = 0
    for board in (boards.get("ocs") or {}).get("data") or []:
        if board.get("title") in OLD_BOARD_TITLES:
            resp = nc.ocs("DELETE",
                          f"apps/deck/api/v1.0/boards/{board['id']}")
            removed += resp.status_code in (200, 204)
    created_boards = cards_created = 0
    for title, color in BOARD_COLORS.items():
        res = nc.ocs("POST", "apps/deck/api/v1.0/boards",
                     json={"title": title, "color": color})
        board = (res.json().get("ocs") or {}).get("data") or {}
        if not board.get("id"):
            print(f"DECK_FAIL board {title}: {res.status_code}")
            continue
        created_boards += 1
        for order, column in enumerate(COLUMNS):
            stack_res = nc.ocs("POST", "apps/deck/api/v1.0/stacks", json={
                "title": column, "boardId": board["id"], "order": order})
            stack = (stack_res.json().get("ocs") or {}).get("data") or {}
            if not stack.get("id"):
                continue
            for card_order, card_title in enumerate(CARDS[title][column]):
                card_res = nc.ocs("POST", "apps/deck/api/v1.0/cards", json={
                    "title": card_title, "stackId": stack["id"],
                    "type": "plain", "order": card_order,
                    "description": "Aufgabe aus dem CINEHAUS-Abteilungsplan.",
                })
                cards_created += card_res.status_code in (200, 201)
    return removed, created_boards, cards_created


MAIL_DOMAIN = stack_env("LDAP_MAIL_DOMAIN", "cinehaus.local")
MAILS = [
    {"from": ("Sabine Krüger", "s.krueger"),
     "to": [("Timo Brandt", "t.brandt")],
     "subject": "Plakatmotive Sommerprogramm – Feedback erbeten",
     "body": "Hallo Timo,\n\nanbei der aktuelle Entwurf des "
             "Sommerprogramm-Flyers. Bitte gib mir bis Freitag Bescheid, "
             "damit wir die Druckfreigabe am Montag schaffen.\n\nViele Grüße\n"
             "Sabine Krüger\nCINEHAUS Marketing",
     "attachment": "Marketing/Flyer_Sommerprogramm_Entwurf.pdf"},
    {"from": ("Jonas Weber", "j.weber"),
     "to": [("Miriam Schulz", "m.schulz")],
     "subject": "Einladung Filmpremiere – finaler Stand",
     "body": "Hallo Miriam,\n\nanbei die finale Einladung zur Filmpremiere. "
             "Die Gästeliste ist bereits bei der Verwaltung.\n\nViele Grüße\n"
             "Jonas Weber\nCINEHAUS Events",
     "attachment": "Events/Einladung_Filmpremiere.pdf"},
    {"from": ("Dennis Albrecht", "d.albrecht"),
     "to": [("Katrin Vogt", "k.vogt")],
     "subject": "Wartungsplan Technik KW 10",
     "body": "Hallo Katrin,\n\nanbei der Wartungsplan für KW 10. Bitte "
             "stimme die Vorstellungen im betroffenen Saal entsprechend um."
             "\n\nViele Grüße\nDennis Albrecht\nCINEHAUS Technik",
     "attachment": "Technik/Wartungsplan_2026.xlsx"},
    {"from": ("Anna Berger", "a.berger"),
     "to": [("Michael Kern", "m.kern")],
     "subject": "Kassenbericht Woche 05 zur Freigabe",
     "body": "Hallo Michael,\n\nder Kassenbericht der Woche 05 ist geprüft. "
             "Bitte bestätige die Freigabe bis Freitag.\n\nViele Grüße\n"
             "Anna Berger\nCINEHAUS Verwaltung",
     "attachment": "Verwaltung/Kassenbericht_Woche05.pdf"},
    {"from": ("Miriam Schulz", "m.schulz"),
     "to": [("Sabine Krüger", "s.krueger")],
     "subject": "Gästeliste Corporate Events – aktualisiert",
     "body": "Hallo Sabine,\n\nanbei die aktualisierte Gästeliste für den "
             "Kundenabend. Bitte für die Presse aufbereiten.\n\nViele Grüße\n"
             "Miriam Schulz\nCINEHAUS Events",
     "attachment": "Events/Gaesteliste_Corporate_Events.xlsx"},
    {"from": ("Timo Brandt", "t.brandt"),
     "to": [("Sabine Krüger", "s.krueger")],
     "subject": "Social-Media-Kalender Q1 – Abstimmung",
     "body": "Hallo Sabine,\n\nanbei der Social-Media-Kalender für Q1. Die "
             "Beiträge zur Filmpremiere sind rot markiert.\n\nViele Grüße\n"
             "Timo Brandt\nCINEHAUS Marketing",
     "attachment": "Marketing/Social_Media_Kalender_Q1.xlsx"},
]


def build_mail(entry: dict) -> EmailMessage:
    """Build a German EmailMessage with a real template attachment."""
    msg = EmailMessage()
    msg["From"] = f"{entry['from'][0]} <{entry['from'][1]}@{MAIL_DOMAIN}>"
    msg["To"] = ", ".join(
        f"{name} <{addr}@{MAIL_DOMAIN}>" for name, addr in entry["to"])
    msg["Subject"] = entry["subject"]
    msg["Date"] = formatdate(localtime=True)
    msg.set_content(entry["body"])
    attachment = DEPTS_DIR / entry["attachment"]
    if attachment.exists():
        ctype, _ = mimetypes.guess_type(attachment.name)
        maintype, subtype = (ctype or "application/octet-stream").split("/", 1)
        msg.add_attachment(attachment.read_bytes(), maintype=maintype,
                           subtype=subtype, filename=attachment.name)
    return msg


def seed_mail(nc: Nextcloud) -> tuple:
    """Write German test emails, upload them and optionally deliver via SMTP."""
    MAIL_OUTBOX.mkdir(parents=True, exist_ok=True)
    nc.dav_mkcol(MAIL_FOLDER)
    uploaded = delivered = 0
    smtp_send = os.environ.get("CINEMA_SMTP_SEND") == "1"
    host, _, port = setting("smtp", "localhost:1025").partition(":")
    for index, entry in enumerate(MAILS, start=1):
        msg = build_mail(entry)
        safe = entry["subject"][:40].replace(" ", "_").replace("/", "_")
        filename = f"{index:02d}_{safe}.eml"
        (MAIL_OUTBOX / filename).write_bytes(bytes(msg))
        if nc.dav_put(f"{MAIL_FOLDER}/{filename}", bytes(msg),
                      "message/rfc822"):
            uploaded += 1
        if smtp_send:
            try:
                with smtplib.SMTP(host, int(port or 1025), timeout=3) as smtp:
                    smtp.send_message(msg)
                delivered += 1
            except OSError as exc:
                print(f"SMTP_SKIP {entry['subject']}: {type(exc).__name__}")
    return len(MAILS), uploaded, delivered


def main() -> int:
    parser = argparse.ArgumentParser(
        description="CINEHAUS Nextcloud-Seeding (Talk, Deck, Mail)")
    parser.add_argument("--steps", default="talk,deck,mail",
                        help="Kommagetrennt: talk,deck,mail (Default: alle)")
    args = parser.parse_args()
    steps = {part.strip() for part in args.steps.split(",") if part.strip()}
    base = setting("nextcloud_url", "http://localhost:8080")
    user = stack_env("NEXTCLOUD_ADMIN_USER", "admin")
    password = stack_env("NEXTCLOUD_ADMIN_PASS")
    if not password:
        print("ERROR NEXTCLOUD_ADMIN_PASS missing")
        return 1
    nc = Nextcloud(base, user, password)
    if "talk" in steps:
        members = load_members()
        purged, created, messages = seed_talk(nc, members)
        print(f"TALK rooms_purged={purged} channels_created={created} "
              f"messages={messages}")
    if "deck" in steps:
        removed, boards, cards = seed_deck(nc)
        print(f"DECK boards_removed={removed} boards_created={boards} "
              f"cards={cards}")
    if "mail" in steps:
        total, uploaded, delivered = seed_mail(nc)
        print(f"MAIL emails={total} eml_uploaded={uploaded} "
              f"smtp_delivered={delivered}")
    print("SEED_NEXTCLOUD_DONE")
    return 0


if __name__ == "__main__":
    sys.exit(main())
