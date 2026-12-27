"""CINEHAUS – seeding module: Nextcloud documents & folder hierarchies (Rev. 106).

Generates ~2,500 realistic files (INV-* invoices, CONTRACT-* contracts,
SCHEDULE-* plans, DCP-* manifests, HR-* docs, POSTER-* assets, shift logs)
and uploads them via WebDAV to the Nextcloud admin home (department folders
mirror the group folders). Checkpoint stores the next file index (resumable).
"""
from __future__ import annotations

import random
from concurrent.futures import ThreadPoolExecutor

import seed_common as C

NAME = "nextcloud_files"
TARGET = 2500
# Rev. 106g: parallel WebDAV uploads (was serial ~0.6 s/file = 25 min).
WORKERS = 12
BATCH = 100

DEPTS = ["Leitung", "Programm", "Buchhaltung", "Marketing", "Technik",
         "Schichtplaene", "SOPs"]
KINDS = [
    ("INV", "pdf", 500), ("CONTRACT", "pdf", 300), ("SCHEDULE", "md", 350),
    ("DCP", "md", 300), ("HR", "docx", 250), ("POSTER", "md", 150),
    ("SHIFT", "md", 400), ("XLSX", "xlsx", 250),
]


def file_spec(idx: int) -> tuple[str, str, bytes]:
    """Deterministic (folder, filename, content) for file number idx."""
    rng = random.Random(1000 + idx)
    kind = KINDS[0]
    acc = 0
    for k in KINDS:
        acc += k[2]
        if idx < acc:
            kind = k
            break
    prefix, ext, _ = kind
    dept = DEPTS[idx % len(DEPTS)]
    year = 2024 + (idx % 3)
    name = f"{prefix}-{year}-{idx:05d}.{ext}"
    folder = f"Cinehaus/{dept}"
    if ext == "pdf":
        body = (f"%PDF-1.4\n% CINEHAUS {name}\n% amount EUR {rng.randint(50, 9500)}."
                f"{rng.randint(10, 99)}\n").encode()
    elif ext == "xlsx":
        body = (f"CINEHAUS spreadsheet {name}\nrows={rng.randint(10, 400)}\n").encode()
    elif ext == "docx":
        body = (f"CINEHAUS document {name}\nsubject=HR record\n").encode()
    else:
        body = (f"# {name}\n\nCINEHAUS {dept} record {idx}.\n"
                f"created=2026-{(idx % 12) + 1:02d}-{(idx % 27) + 1:02d}\n").encode()
    return folder, name, body


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    user = C.env_get("NEXTCLOUD_ADMIN_USER", "NCAdmin")
    pw = C.env_get("NEXTCLOUD_ADMIN_PASS", "")
    base = f"http://localhost:8080/remote.php/dav/files/{user}"

    created = skipped = 0
    start = int(mod.get("next_index", 0))
    if dry_run or not pw:
        return C.module_result(NAME, TARGET, 0, TARGET - start, dry_run)

    # Rev. 106i: create the folder tree first — Nextcloud WebDAV PUT does NOT
    # create intermediate collections (409 Conflict) — this was why the first
    # seeding run produced 0 files.
    C.webdav_mkcol(f"{base}/Cinehaus", user, pw)
    for dept in DEPTS:
        C.webdav_mkcol(f"{base}/Cinehaus/{dept}", user, pw)

    # Rev. 106g: uploads in parallel batches (12 threads) — the serial loop
    # took ~0.6 s/file (25 min for 2,500 files) and slowed the whole stack.
    with ThreadPoolExecutor(max_workers=WORKERS) as pool:
        for base_idx in range(start, TARGET, BATCH):
            idxs = list(range(base_idx, min(base_idx + BATCH, TARGET)))
            futures = []
            for idx in idxs:
                folder, name, body = file_spec(idx)
                futures.append(pool.submit(
                    C.webdav_put, f"{base}/{folder}/{name}", body, user, pw))
            for fut in futures:
                if fut.result():
                    created += 1
                else:
                    skipped += 1
            mod["next_index"] = idxs[-1] + 1
            C.save_checkpoint(state)
    mod["next_index"] = TARGET
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
