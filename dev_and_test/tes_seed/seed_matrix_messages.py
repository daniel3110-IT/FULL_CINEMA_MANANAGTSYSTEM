"""CINEHAUS – seeding module: Matrix room history (Rev. 106).

~700 messages across the department rooms (#general, #management,
#cinema-operations, #finance, #marketing-events, #it-projection,
#shift-handover) via the Matrix Client-Server API v3. Includes shift handover
notes, projection status updates and automated service/webhook alerts.
Resumable via checkpoint (next_index).
"""
from __future__ import annotations

import random
import urllib.parse

import seed_common as C

NAME = "matrix_messages"
TARGET = 700
HS = "http://localhost:8102"
ROOM_WEIGHTS = [
    ("general", 120), ("management", 110), ("cinema-operations", 140),
    ("finance", 90), ("marketing-events", 90), ("it-projection", 80),
    ("shift-handover", 70),
]
TEMPLATES = [
    "Screening {code} starts 20:15 — {seats} seats sold.",
    "Projector {hall} lamp hours at {pct}% — plan replacement.",
    "Invoice INV-2026-{num} approved for payment.",
    "Shift handover: till {hall} balanced, float EUR {amount}.",
    "Campaign '{topic}' goes live tomorrow 09:00.",
    "[ALERT] container {svc} reported {level} at {time}.",
    "Supplier delivery confirmed for {day}.",
    "Box office live: {seats} tickets in the last hour.",
]


def pick_message(idx: int) -> tuple[str, str]:
    rng = random.Random(9000 + idx)
    acc, room = 0, "general"
    for alias, weight in ROOM_WEIGHTS:
        acc += weight
        if idx < acc:
            room = alias
            break
    text = TEMPLATES[idx % len(TEMPLATES)].format(
        code=f"F{100 + idx % 40}", seats=rng.randint(12, 240),
        hall=rng.choice(["1", "2", "3", "4"]), pct=rng.randint(30, 98),
        num=idx % 400, amount=rng.randint(80, 900), topic=room,
        svc=rng.choice(["matrix-synapse", "nextcloud", "dolibarr", "stalwart"]),
        level=rng.choice(["WARN", "INFO"]), time=f"{(idx % 24):02d}:{(idx % 60):02d}",
        day=rng.choice(["Monday", "Wednesday", "Friday"]))
    return room, text


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    start = int(mod.get("next_index", 0))
    created = skipped = 0

    user = C.env_get("MATRIX_ADMIN_USER", "cineadmin")
    pw = C.env_get("MATRIX_ADMIN_PASS", "MatrixAdmin#2026x")
    token = ""
    if not dry_run:
        status, data = C.http_json(HS + "/_matrix/client/v3/login", "POST", {
            "type": "m.login.password",
            "identifier": {"type": "m.id.user", "user": user},
            "password": pw,
        })
        token = data.get("access_token", "") if status == 200 else ""

    rooms: dict[str, str] = {}
    for idx in range(start, TARGET):
        room_alias, text = pick_message(idx)
        if dry_run or not token:
            skipped += 1
            mod["next_index"] = idx + 1
            continue
        if room_alias not in rooms:
            q = urllib.parse.quote(f"#{room_alias}:localhost", safe="")
            st, rd = C.http_json(f"{HS}/_matrix/client/v3/directory/room/{q}", "GET",
                                 headers={"Authorization": "Bearer " + token})
            rooms[room_alias] = rd.get("room_id", "") if st == 200 else ""
        room_id = rooms.get(room_alias, "")
        if not room_id:
            skipped += 1
        else:
            txn = f"seed106-{idx}"
            st, _ = C.http_json(
                f"{HS}/_matrix/client/v3/rooms/{urllib.parse.quote(room_id, safe='')}"
                f"/send/m.room.message/{txn}", "PUT",
                {"msgtype": "m.text", "body": text},
                headers={"Authorization": "Bearer " + token})
            if st == 200:
                created += 1
            else:
                skipped += 1
        mod["next_index"] = idx + 1
        if not dry_run and (idx + 1) % 100 == 0:
            C.save_checkpoint(state)
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
