#!/usr/bin/env python3
"""Phase 2: sync the 80 German department files + Chehaus branding into
Nextcloud team folders and share them with the matching department groups.
"""
from __future__ import annotations

import mimetypes
import os
import subprocess
import sys
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import setting, stack_env  # noqa: E402
from seed_nextcloud_data import DEPTS_DIR, TEMPLATES_ROOT, Nextcloud  # noqa: E402

BRANDING_DIR = TEMPLATES_ROOT / "01_Chehaus_Branding"
DEPT_GROUP_HINTS = {
    "Marketing": ("market",),
    "Events": ("event", "market"),
    "Technik": ("techn",),
    "Verwaltung": ("verwalt", "fuehr", "führ"),
}
DEPT_SHARE_GROUPS = {
    "Marketing": ("dept_marketing_events_b2b",),
    "Events": ("dept_marketing_events_b2b", "dept_entertainment_leisure"),
    "Technik": ("dept_tech_facility_safety",),
    "Verwaltung": ("dept_executive_admin_backoffice",),
}


def upload_tree(nc: Nextcloud, local_dir: Path, remote_dir: str) -> int:
    """Upload a local directory tree via WebDAV (creating folders as needed)."""
    if not local_dir.exists():
        print(f"UPLOAD_SKIP missing={local_dir}")
        return 0
    nc.dav_mkcol(remote_dir)
    count = 0
    for path in sorted(local_dir.rglob("*")):
        if not path.is_file():
            continue
        rel = path.relative_to(local_dir)
        if rel.parent != Path("."):
            current = remote_dir
            for part in rel.parent.parts:
                current = f"{current}/{part}"
                nc.dav_mkcol(current)
        ctype = mimetypes.guess_type(path.name)[0] or "application/octet-stream"
        if nc.dav_put(f"{remote_dir}/{rel.as_posix()}", path.read_bytes(),
                      ctype):
            count += 1
    return count


def cloud_groups(nc: Nextcloud) -> list:
    res = nc.ocs("GET", "cloud/groups?limit=200")
    data = (res.json().get("ocs") or {}).get("data") or {}
    groups = data.get("groups") or []
    return [g if isinstance(g, str) else g.get("id", "") for g in groups]


def share_folder(nc: Nextcloud, remote_path: str, group: str) -> bool:
    res = nc.ocs("POST", "apps/files_sharing/api/v1/shares", data={
        "path": f"/{remote_path}", "shareType": 1, "shareWith": group,
        "permissions": 31})
    return res.status_code in (200, 201)


def main() -> int:
    nc = Nextcloud(setting("nextcloud_url", "http://localhost:8080"),
                   stack_env("NEXTCLOUD_ADMIN_USER", "admin"),
                   stack_env("NEXTCLOUD_ADMIN_PASS"))
    if os.environ.get("CINEMA_SKIP_UPLOAD") != "1":
        uploaded = 0
        for dept in DEPT_GROUP_HINTS:
            uploaded += upload_tree(nc, DEPTS_DIR / dept, f"Teams/{dept}")
        uploaded += upload_tree(nc, BRANDING_DIR, "Vorlagen/Chehaus_Branding")
        print(f"FILES uploaded={uploaded}")

    groups = cloud_groups(nc)
    print(f"GROUPS total={len(groups)} sample={groups[:12]}")
    shared = 0
    for dept, targets in DEPT_SHARE_GROUPS.items():
        for group in targets:
            if group not in groups:
                print(f"SHARE_SKIP group_missing={group}")
                continue
            if share_folder(nc, f"Teams/{dept}", group):
                shared += 1
                print(f"SHARED Teams/{dept} -> {group}")
            else:
                print(f"SHARE_EXISTS_OR_FAIL Teams/{dept} -> {group}")
    print(f"SHARED_TOTAL {shared}")

    try:
        res = subprocess.run(
            ["flatpak-spawn", "--host", "docker", "exec", "-u", "www-data",
             "cinemagsys-nextcloud", "php", "occ", "files:scan", "--all"],
            capture_output=True, text=True, timeout=300)
        lines = (res.stdout or res.stderr).strip().splitlines()
        print("FILES_SCAN", " | ".join(lines[-3:]))
    except (OSError, subprocess.SubprocessError) as exc:
        print("FILES_SCAN_SKIP", type(exc).__name__)
    print("SYNC_NEXTCLOUD_FILES_DONE")
    return 0


if __name__ == "__main__":
    sys.exit(main())
