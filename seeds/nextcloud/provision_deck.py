"""Provision Nextcloud Deck boards for teams + event planning (dev/test).

6 department boards, each with the 4 planning stacks
(Abgeschlossen / Aktuell / In Planung / Nicht in Planung).
The Events board gets the generated cinema events mapped by status;
all boards are shared (edit) with the matching LDAP department group.
"""
from __future__ import annotations

from .client import NextcloudClient

DECK_API = "apps/deck/api/v1.0"
STACK_NAMES = ["Abgeschlossen", "Aktuell", "In Planung", "Nicht in Planung"]

# (board title, color hex, share group, static cards by stack index)
BOARDS = [
    ("Events & Planung", "e50914", "dept_marketing_events_b2b", {}),
    ("Marketing", "f5c518", "dept_marketing_events_b2b", {
        0: ["Flyer-Nachdruck Frühjahr"],
        1: ["Social-Media-Kalender Q1"],
        2: ["Plakataktion Sommerprogramm", "Newsletter-Relaunch"],
        3: ["Kooperation lokale Presse (zurückgestellt)"],
    }),
    ("Technik", "1f9bd1", "dept_tech_facility_safety", {
        0: ["Ersatzlampen bestellt & eingelagert"],
        1: ["Wartung Projektor Saal 1 (IMAX)"],
        2: ["Digital-Signage Upgrade", "Tonanlage Lounge B prüfen"],
        3: ["4K-Projektor Saal 2 (Budget offen)"],
    }),
    ("Gastronomie & Hospitality", "2ea36b", "dept_gastronomy_hospitality", {
        0: ["Schulung Kassensystem"],
        1: ["Inventur Getränkelager"],
        2: ["Neue Popcorn-Sorten testen", "Frühstückskino-Konzept"],
        3: ["Foodtruck-Kooperation (Idee)"],
    }),
    ("Einlass & Gästeservice", "8e44ad", "dept_front_of_house_service", {
        0: ["Einweisung neue Servicekräfte"],
        1: ["Einlassplan Wochenende"],
        2: ["Schulung Service-Qualität", "Barrierefreier Einlass"],
        3: ["VIP-Empfang Lounge A (Idee)"],
    }),
    ("Führung & Verwaltung", "34495e", "dept_executive_admin_backoffice", {
        0: ["Inventur abgeschlossen"],
        1: ["Jahresabschluss vorbereiten"],
        2: ["Neue Schichtplan-Software evaluieren"],
        3: ["Standorterweiterung (nicht entschieden)"],
    }),
]

EXTRA_NOT_PLANNED = [
    "Sommeropenair 2027 – Ideensammlung",
    "Kooperation Stadthalle – zurückgestellt",
]


def _boards(client: NextcloudClient) -> dict:
    res = client.ocs2_request("GET", f"{DECK_API}/boards")
    out = {}
    if res["ok"] and isinstance(res["data"], dict):
        for b in res["data"].get("ocs", {}).get("data", []) or []:
            if isinstance(b, dict) and b.get("title") and b.get("id"):
                out[str(b["title"])] = int(b["id"])
    return out


def _stacks(client: NextcloudClient, board_id: int) -> list:
    res = client.ocs2_request("GET", f"{DECK_API}/stacks/{board_id}")
    if res["ok"] and isinstance(res["data"], dict):
        return res["data"].get("ocs", {}).get("data", []) or []
    return []


def provision_deck(client: NextcloudClient, events: list) -> dict:
    """Creates the boards, stacks, cards and group shares (idempotent)."""
    existing = _boards(client)
    report: dict = {"boards": [], "cards_created": 0, "acl": []}

    for title, color, group, static in BOARDS:
        board_id = existing.get(title)
        created = False
        if not board_id:
            res = client.ocs2_request(
                "POST", f"{DECK_API}/boards",
                json={"title": title, "color": color})
            if res["ok"] and isinstance(res["data"], dict):
                board_id = res["data"].get("ocs", {}).get("data", {}).get("id")
            created = bool(board_id)
        if not board_id:
            report["boards"].append({"title": title, "ok": False,
                                     "error": "create failed"})
            continue
        board_id = int(board_id)

        # stacks + existing card titles
        stacks = _stacks(client, board_id)
        by_title = {str(s.get("title")): s for s in stacks if isinstance(s, dict)}
        stack_ids = {}
        for order, name in enumerate(STACK_NAMES):
            if name in by_title:
                stack_ids[name] = int(by_title[name]["id"])
                continue
            sres = client.ocs2_request(
                "POST", f"{DECK_API}/stacks",
                json={"title": name, "boardId": board_id, "order": order})
            sid = None
            if sres["ok"] and isinstance(sres["data"], dict):
                sid = sres["data"].get("ocs", {}).get("data", {}).get("id")
            if sid:
                stack_ids[name] = int(sid)
            else:
                report["boards"].append({"title": title, "ok": False,
                                         "error": f"stack {name}"})
                stack_ids = {}
                break
        if not stack_ids:
            continue

        have_cards = set()
        for stack in _stacks(client, board_id):
            for card in (stack.get("cards") or []):
                if isinstance(card, dict) and card.get("title"):
                    have_cards.add(str(card["title"]))

        # card plan: static + dynamic events board
        plan: dict = {name: list(static.get(i, []))
                      for i, name in enumerate(STACK_NAMES)}
        if title == "Events & Planung":
            mapping = {"abgeschlossen": "Abgeschlossen",
                       "bestätigt": "Aktuell",
                       "geplant": "In Planung"}
            for ev in events:
                target = mapping.get(ev.status, "In Planung")
                plan[target].append(ev.title)
            plan["Nicht in Planung"].extend(EXTRA_NOT_PLANNED)

        for stack_name, titles in plan.items():
            sid = stack_ids.get(stack_name)
            for order, card_title in enumerate(titles):
                if card_title in have_cards:
                    continue
                cres = client.ocs2_request(
                    "POST", f"{DECK_API}/cards",
                    json={"title": card_title, "stackId": sid,
                          "type": "plain", "order": order,
                          "description": "CINEHAUS Dev/Test – automatisch angelegt"})
                if cres["ok"]:
                    report["cards_created"] += 1

        # share with the department group (type 1 = group)
        ares = client.ocs2_request(
            "POST", f"{DECK_API}/boards/{board_id}/acl",
            json={"type": 1, "participant": group,
                  "permissionEdit": True, "permissionShare": True,
                  "permissionManage": False})
        report["acl"].append({"board": title, "group": group,
                              "ok": bool(ares["ok"]),
                              "error": None if ares["ok"] else str(ares.get("error"))[:100]})
        report["boards"].append({"title": title, "id": board_id,
                                 "created": created, "ok": True})
    return report
