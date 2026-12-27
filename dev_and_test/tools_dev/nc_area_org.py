#!/usr/bin/env python3
"""nc_area_org.py — Rev. 106n: organise the Nextcloud seed data by area.

The Nextcloud seed records live in the admin home: ~2,500 documents in
Cinehaus/<area>/ and 900 planning items in Cinehaus/Planung/{completed,current,future}.
This tool makes them visible to the right people (idempotent):

  * group-shares every area folder with the matching OpenLDAP groups
    (the NC groups come from user_ldap: dept_* + role groups)
  * adds those groups to the matching Nextcloud Talk rooms
    (General = all departments) so the chat includes the employees

Run:  python3 dev_and_test/tools_dev/nc_area_org.py [--only shares|talk] [--dry-run]
"""
from __future__ import annotations

import argparse
import base64
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
ENV = ROOT / "dev_and_test/docker_containers/.env"
BASE = os.environ.get("NC_BASE_URL", "http://127.0.0.1:8080")

DEPTS = [
    "dept_executive_admin_backoffice", "dept_marketing_events_b2b",
    "dept_front_of_house_service", "dept_gastronomy_hospitality",
    "dept_entertainment_leisure", "dept_tech_facility_safety",
]

# area folder (in NCAdmin home) -> groups that get a group share (permissions 31)
FOLDER_SHARES = {
    "/Cinehaus/Leitung": ["dept_executive_admin_backoffice", "cinema_management"],
    "/Cinehaus/Buchhaltung": ["finance_controlling", "dept_executive_admin_backoffice"],
    "/Cinehaus/Programm": ["program_booking", "dept_front_of_house_service"],
    "/Cinehaus/Marketing": ["dept_marketing_events_b2b", "marketing_crm_pr"],
    "/Cinehaus/Technik": ["dept_tech_facility_safety", "projection_media_tech"],
    "/Cinehaus/Schichtplaene": ["dept_front_of_house_service", "shift_lead",
                                "dept_gastronomy_hospitality", "dept_entertainment_leisure"],
    "/Cinehaus/SOPs": DEPTS,
    "/Cinehaus/Planung": DEPTS,
}

# Talk room name -> groups added as participants (source=groups)
ROOM_GROUPS = {
    "General": DEPTS,
    "Management": ["dept_executive_admin_backoffice"],
    "Finance": ["dept_executive_admin_backoffice", "finance_controlling"],
    "Marketing & Events": ["dept_marketing_events_b2b", "marketing_crm_pr"],
    "IT & Projection": ["dept_tech_facility_safety", "projection_media_tech"],
    "Cinema Operations": ["dept_front_of_house_service", "dept_gastronomy_hospitality",
                          "dept_entertainment_leisure"],
    "Box Office Live": ["dept_front_of_house_service", "boxoffice_sales"],
    "Shift Handover": ["dept_front_of_house_service", "dept_tech_facility_safety",
                       "shift_lead"],
}

def env_get(key: str, default: str = "") -> str:
    if ENV.exists():
        for line in ENV.read_text(encoding="utf-8").splitlines():
            if line.startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


def ocs(method: str, path: str, data: dict | None = None,
        timeout: int = 1800) -> tuple[int, str, float]:
    user = env_get("NEXTCLOUD_ADMIN_USER", "NCAdmin")
    pw = env_get("NEXTCLOUD_ADMIN_PASS", "")
    tok = "Basic " + base64.b64encode(f"{user}:{pw}".encode()).decode()
    body = urllib.parse.urlencode(data).encode() if data else None
    req = urllib.request.Request(BASE + path, data=body, method=method, headers={
        "Authorization": tok, "OCS-APIRequest": "true",
        "Accept": "application/json",
        "Content-Type": "application/x-www-form-urlencoded",
    })
    t0 = time.time()
    try:
        res = urllib.request.urlopen(req, timeout=timeout)
        return res.status, res.read().decode("utf-8", "replace"), round(time.time() - t0, 1)
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read(300).decode("utf-8", "replace"), round(time.time() - t0, 1)
    except Exception as exc:  # noqa: BLE001
        return 0, str(exc)[:200], round(time.time() - t0, 1)


def parse_ocs(raw: str) -> dict:
    try:
        return json.loads(raw)
    except Exception:  # noqa: BLE001
        return {}

def do_shares(dry_run: bool) -> int:
    st, raw, _ = ocs("GET", "/ocs/v2.php/apps/files_sharing/api/v1/shares", timeout=300)
    shares = parse_ocs(raw).get("ocs", {}).get("data") or [] if st == 200 else []
    existing = set()
    for sh in shares:
        if isinstance(sh, dict) and str(sh.get("share_type")) == "1":
            path = str(sh.get("path", ""))
            if not path.startswith("/"):
                path = "/" + path
            existing.add((path, str(sh.get("share_with"))))
    print(f"[shares] existing group shares: {len(existing)}", flush=True)
    done = failed = 0
    for path, groups in FOLDER_SHARES.items():
        for group in groups:
            if (path, group) in existing:
                print(f"[shares] skip (exists) {path} -> {group}", flush=True)
                continue
            if dry_run:
                print(f"[shares] would share {path} -> {group}", flush=True)
                continue
            st, raw, dt = ocs("POST", "/ocs/v2.php/apps/files_sharing/api/v1/shares",
                              {"path": path, "shareType": "1", "shareWith": group,
                               "permissions": "31"})
            ok = st == 200
            note = ""
            if not ok:
                # Rev. 106n: huge groups (dept_front_of_house_service, 1,794
                # members) create the share row first and then the request ends
                # with HTTP 500 after ~3.5 min. Verify via the share list before
                # reporting a failure.
                _st, _raw, _ = ocs("GET",
                                   "/ocs/v2.php/apps/files_sharing/api/v1/shares",
                                   timeout=300)
                for sh in parse_ocs(_raw).get("ocs", {}).get("data") or []:
                    if (isinstance(sh, dict) and str(sh.get("share_type")) == "1"
                            and str(sh.get("share_with")) == group
                            and str(sh.get("path", "")).lstrip("/") == path.lstrip("/")):
                        ok = True
                        note = " (row present despite HTTP error)"
                        break
            print(f"[shares] {path} -> {group}: status={st} ({dt}s) "
                  f"{'OK' + note if ok else 'FAIL ' + str(raw)[:120]}", flush=True)
            done += 1 if ok else 0
            failed += 0 if ok else 1
    print(f"[shares] done={done} failed={failed}", flush=True)
    return 0 if failed == 0 else 1


def talk_rooms() -> dict[str, str]:
    st, raw, _ = ocs("GET", "/ocs/v2.php/apps/spreed/api/v4/room", timeout=120)
    rooms = parse_ocs(raw).get("ocs", {}).get("data") or []
    return {str(r.get("name")): str(r.get("token")) for r in rooms if isinstance(r, dict)}


def room_group_attendees(token: str) -> set[str]:
    st, raw, dt = ocs(
        "GET", f"/ocs/v2.php/apps/spreed/api/v4/room/{token}/participants?includeStatus=false",
        timeout=300)
    rows = parse_ocs(raw).get("ocs", {}).get("data") or []
    groups = {str(p.get("actorId")) for p in rows
              if isinstance(p, dict) and p.get("actorType") == "groups"}
    print(f"[talk] participants of {token}: {len(rows)} entries, groups={sorted(groups)} ({dt}s)",
          flush=True)
    return groups


def do_talk(dry_run: bool) -> int:
    rooms = talk_rooms()
    done = failed = 0
    for room_name, groups in ROOM_GROUPS.items():
        token = rooms.get(room_name)
        if not token:
            print(f"[talk] WARN room not found: {room_name}", flush=True)
            continue
        present = room_group_attendees(token)
        for group in groups:
            if group in present:
                print(f"[talk] skip (exists) {room_name} <- {group}", flush=True)
                continue
            if dry_run:
                print(f"[talk] would add {group} to {room_name}", flush=True)
                continue
            st, raw, dt = ocs("POST",
                              f"/ocs/v2.php/apps/spreed/api/v4/room/{token}/participants",
                              {"newParticipant": group, "source": "groups"})
            ok = st == 200
            print(f"[talk] {room_name} <- {group}: status={st} ({dt}s) "
                  f"{'OK' if ok else 'FAIL ' + str(raw)[:120]}", flush=True)
            done += 1 if ok else 0
            failed += 0 if ok else 1
    print(f"[talk] done={done} failed={failed}", flush=True)
    return 0 if failed == 0 else 1


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--only", choices=["shares", "talk"], default=None)
    ap.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()
    rc = 0
    if args.only in (None, "shares"):
        rc |= do_shares(args.dry_run)
    if args.only in (None, "talk"):
        rc |= do_talk(args.dry_run)
    return rc


if __name__ == "__main__":
    sys.exit(main())
