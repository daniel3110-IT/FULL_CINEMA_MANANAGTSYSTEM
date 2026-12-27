"""CINEHAUS – seeding module: Nextcloud events & tasks (Rev. 106).

~900 items across three explicit lifecycle states:
  - completed / past   (~350): historical premieres, closed audits, past service
  - current  / open    (~300): active schedules, campaigns, open tickets
  - future   / planned (~250): release windows, rosters, upgrades, budgets

Written as iCalendar (.ics VEVENT/VTODO) files via WebDAV into the planning
hierarchy Cinehaus/Planung/{completed,current,future}/ (resumable index).
"""
from __future__ import annotations

import random
from concurrent.futures import ThreadPoolExecutor

import seed_common as C

NAME = "nextcloud_events"
TARGETS = {"completed": 350, "current": 300, "future": 250}
# Rev. 106g: parallel WebDAV uploads (was serial).
WORKERS = 12
BATCH = 100

TOPICS = [
    "Filmpremiere", "Quartalsabschluss", "Projektor-Wartung", "Marketing-Kampagne",
    "Personalplanung", "Inventur", "B2B-Event", "Saal-Upgrade", "Budget-Entwurf",
    "Screening-Woche", "Lieferanten-Audit", "Fortbildung",
]


def ics_event(idx: int, state_key: str) -> tuple[str, str, bytes]:
    rng = random.Random(5000 + idx)
    topic = TOPICS[idx % len(TOPICS)]
    if state_key == "completed":
        year, month = 2024, (idx % 12) + 1
        status = "COMPLETED"
    elif state_key == "current":
        year, month = 2026, (idx % 6) + 1 if idx % 2 else 12
        status = "CONFIRMED"
    else:
        year, month = 2027, (idx % 12) + 1
        status = "TENTATIVE"
    day = (idx % 27) + 1
    uid = f"cinehaus-{state_key}-{idx:04d}@cinehaus.local"
    is_task = idx % 4 == 0
    lines = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//CINEHAUS//Seed106//DE"]
    if is_task:
        lines += ["BEGIN:VTODO", f"UID:{uid}", f"SUMMARY:{topic} #{idx}",
                  f"STATUS:{'COMPLETED' if state_key != 'future' else 'NEEDS-ACTION'}",
                  f"PRIORITY:{rng.randint(1, 9)}", "END:VTODO"]
    else:
        dt = f"{year}{month:02d}{day:02d}T100000"
        lines += ["BEGIN:VEVENT", f"UID:{uid}", f"SUMMARY:{topic} #{idx}",
                  f"DTSTART:{dt}", f"DTEND:{dt[:-6]}{int(dt[-6:-4]) + 2:02d}0000",
                  f"STATUS:{status}", "END:VEVENT"]
    lines += ["END:VCALENDAR", ""]
    folder = f"Cinehaus/Planung/{state_key}"
    return folder, f"EVENT-{state_key}-{idx:04d}.ics", "\n".join(lines).encode()


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"done": {}})
    user = C.env_get("NEXTCLOUD_ADMIN_USER", "NCAdmin")
    pw = C.env_get("NEXTCLOUD_ADMIN_PASS", "")
    base = f"http://localhost:8080/remote.php/dav/files/{user}"

    created = skipped = 0
    planned = sum(TARGETS.values())
    if dry_run or not pw:
        done = sum(int(v) for v in mod["done"].values())
        return C.module_result(NAME, planned, 0, planned - done, dry_run)

    # Rev. 106g: parallel WebDAV uploads (same 12-thread batching as files).
    # Rev. 106i: the folder tree must exist first (PUT creates no collections).
    C.webdav_mkcol(f"{base}/Cinehaus", user, pw)
    C.webdav_mkcol(f"{base}/Cinehaus/Planung", user, pw)
    for state_key in TARGETS:
        C.webdav_mkcol(f"{base}/Cinehaus/Planung/{state_key}", user, pw)
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        for state_key, total in TARGETS.items():
            start = int(mod["done"].get(state_key, 0))
            for base_idx in range(start, total, BATCH):
                idxs = list(range(base_idx, min(base_idx + BATCH, total)))
                futures = []
                for idx in idxs:
                    folder, name, body = ics_event(idx, state_key)
                    futures.append(pool.submit(
                        C.webdav_put, f"{base}/{folder}/{name}", body, user, pw))
                for fut in futures:
                    if fut.result():
                        created += 1
                    else:
                        skipped += 1
                mod["done"][state_key] = idxs[-1] + 1
                C.save_checkpoint(state)
    return C.module_result(NAME, planned, created, skipped, dry_run)
