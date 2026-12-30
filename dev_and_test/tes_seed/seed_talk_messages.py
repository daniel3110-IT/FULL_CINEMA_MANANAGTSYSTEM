"""CINEHAUS – seeding module: Nextcloud Talk messages (Rev. 106).

~500 messages into existing Talk rooms via the OCS Spreed API
(/ocs/v2.php/apps/spreed/api/v1/chat/{token}). File-linked review notes and
direct-message style exchanges. Falls back gracefully (skipped) when Talk is
not provisioned or no rooms exist. Resumable via checkpoint (next_index).
"""
from __future__ import annotations

import base64
import json
import random
import urllib.request

import seed_common as C

NAME = "talk_messages"
TARGET = 500
BASE = "http://localhost:8080"


def _ocs(url: str, method: str, payload: dict | None, user: str, pw: str) -> tuple[int, dict]:
    token = base64.b64encode(f"{user}:{pw}".encode()).decode()
    data = json.dumps(payload).encode() if payload is not None else None
    req = urllib.request.Request(url, data=data, method=method, headers={
        "Authorization": "Basic " + token,
        "OCS-APIRequest": "true",
        "Accept": "application/json",
        "Content-Type": "application/json",
    })
    try:
        with urllib.request.urlopen(req, timeout=10) as res:  # noqa: S310
            try:
                return res.status, json.loads(res.read().decode("utf-8", "replace"))
            except json.JSONDecodeError:
                return res.status, {}
    except Exception:  # noqa: BLE001
        return 0, {}


def list_rooms(user: str, pw: str) -> list[str]:
    st, data = _ocs(f"{BASE}/ocs/v2.php/apps/spreed/api/v4/room", "GET", None, user, pw)
    if st != 200:
        return []
    rooms = (data.get("ocs") or {}).get("data") or []
    return [str(r.get("token")) for r in rooms if isinstance(r, dict) and r.get("token")]


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    start = int(mod.get("next_index", 0))
    user = C.env_get("NEXTCLOUD_ADMIN_USER", "NCAdmin")
    pw = C.env_get("NEXTCLOUD_ADMIN_PASS", "")

    tokens = [] if (dry_run or not pw) else list_rooms(user, pw)
    created = skipped = 0
    for idx in range(start, TARGET):
        rng = random.Random(7000 + idx)
        room = tokens[idx % len(tokens)] if tokens else ""
        text = (f"Review INV-2026-{idx % 400:04d}.pdf: please confirm box-office "
                f"figures ({rng.randint(100, 900)} EUR)." if idx % 3 == 0 else
                f"Shift note #{idx}: hall {rng.randint(1, 4)} ready, "
                f"concessions stock OK.")
        if dry_run or not room:
            skipped += 1
        else:
            st, _ = _ocs(f"{BASE}/ocs/v2.php/apps/spreed/api/v1/chat/{room}", "POST",
                         {"message": text}, user, pw)
            if st in (200, 201):
                created += 1
            else:
                skipped += 1
        mod["next_index"] = idx + 1
        if not dry_run and (idx + 1) % 100 == 0:
            C.save_checkpoint(state)
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
