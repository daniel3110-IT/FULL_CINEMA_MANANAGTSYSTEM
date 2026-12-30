#!/usr/bin/env python3
"""Nextcloud Team Folders (groupfolders 23) je Team + 3 Fachdateien/Gruppe.

- Legt fuer die 6 Teams (Circles) je einen Team-Ordner an
  (Circles-API POST /apps/circles/teams/{circleId}/folder -> groupfolders).
  Voraussetzung: App "groupfolders" aktiv (occ app:enable groupfolders).
- Legt je Gruppe genau 3 deutsche Fachdateien in den Team-Ordner ab:
  bestehende Abteilungsdateien (Verwaltung/Marketing/Technik) bzw. neu
  generierte Fachdateien fuer Einlass, Gastronomie, Entertainment.
"""
from __future__ import annotations

import sys
import time
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
ROOT = SCRIPT_DIR.parent
sys.path.insert(0, str(ROOT))
sys.path.insert(0, str(SCRIPT_DIR))

from config_env import setting, stack_env  # noqa: E402
import generate_templates as gt  # noqa: E402
from seed_nextcloud_data import TEMPLATES_ROOT, Nextcloud  # noqa: E402

ABTEILUNGEN = TEMPLATES_ROOT / "02_Nextcloud_Abteilungen"
TEAM_FILES = TEMPLATES_ROOT / "03_Team_Fachdateien"

TEAMS = {
    "mcJiBuPN91PQ1elqDHkmYaKtsRgjxBB": "Führung & Verwaltung",
    "lqxYkm21EWV6J6qHdKGvB3tfgmo6e2a": "Marketing, Events & B2B",
    "W5Pb9BeE9TpmF2oJsg1vsc4wKZBDnic": "Einlass & Gästeservice",
    "fp7lZMjMUFWEXUSV2gqEEUOkOU96q12": "Gastronomie & Hospitality",
    "S4y6Clj3SysParSp1ywR3Emx8tNuE8N": "Entertainment & Freizeit",
    "wC2u2696i3M6VoKiGF17HYObVAyrmgf": "Technik, Facility & Sicherheit",
}

# 3 Fachdateien pro Gruppe: bestehende Abteilungsdateien (relativ zu ABTEILUNGEN)
EXISTING_FILES = {
    "Führung & Verwaltung": [
        "Verwaltung/Handbuch_Kassenabrechnung.docx",
        "Verwaltung/Dienstplan_Januar_2026.xlsx",
        "Verwaltung/Jahresabschluss_Zahlen.pptx",
    ],
    "Marketing, Events & B2B": [
        "Marketing/Marketingstrategie_2026.docx",
        "Marketing/Social_Media_Kalender_Q1.xlsx",
        "Marketing/Kampagnen_Pitch_Fruehjahr.pptx",
    ],
    "Technik, Facility & Sicherheit": [
        "Technik/Technisches_Konzept_Saal1.docx",
        "Technik/Wartungsplan_2026.xlsx",
        "Technik/Sicherheit_Technik_Briefing.pptx",
    ],
}

# 3 neu generierte Fachdateien fuer die uebrigen Gruppen
NEW_FILES = {
    "Einlass & Gästeservice": ("Einlass_und_Gaesteservice", [
        "Einlassleitfaden_Kinoabend.docx", "Schichtplan_Einlass.xlsx",
        "Checkliste_Einlasskontrolle.pdf"]),
    "Gastronomie & Hospitality": ("Gastronomie_und_Hospitality", [
        "Speisekarte_Gastronomie_2026.docx", "Hygieneplan_HACCP.xlsx",
        "Schichtplan_Gastronomie.pdf"]),
    "Entertainment & Freizeit": ("Entertainment_und_Freizeit", [
        "Filmreihe_Klassiker_unter_Sternen.docx",
        "Eventkalender_Entertainment_2026.xlsx", "Kinderprogramm_Konzept.pdf"]),
}

WRITERS = {".docx": gt.write_docx, ".xlsx": gt.write_xlsx,
           ".pdf": gt.write_pdf}


def ensure_new_files() -> None:
    """Generate the 9 new German Fachdateien (idempotent, deterministic)."""
    for team, (dirname, filenames) in NEW_FILES.items():
        folder = TEAM_FILES / dirname
        folder.mkdir(parents=True, exist_ok=True)
        for name in filenames:
            path = folder / name
            title = path.stem.replace("_", " ")
            WRITERS[path.suffix](path, title, team)


def local_file(team: str, filename_or_rel: str) -> Path | None:
    """Resolve the local source file for a team's Fachdatei."""
    if "/" in filename_or_rel:
        path = ABTEILUNGEN / filename_or_rel
    else:
        dirname = NEW_FILES[team][0]
        path = TEAM_FILES / dirname / filename_or_rel
    return path if path.is_file() else None


def team_folder(nc: Nextcloud, circle_id: str, name: str) -> tuple:
    """Get or create the team folder; returns (mount_point, folder_id, new)."""
    res = nc.ocs("GET", f"apps/circles/teams/{circle_id}/folder")
    if res.status_code == 200:
        data = (res.json().get("ocs") or {}).get("data") or {}
        return data.get("mountPoint"), data.get("id"), False
    res = nc.ocs("POST", f"apps/circles/teams/{circle_id}/folder",
                 json={"name": name})
    if res.status_code not in (200, 201):
        print(f"TF_FAIL {name}: {res.status_code} {res.text[:160]}")
        return None, None, False
    data = (res.json().get("ocs") or {}).get("data") or {}
    folder = data.get("folder") or {}
    return folder.get("mountPoint"), folder.get("id"), True


def count_files(nc: Nextcloud, dav_path: str) -> int:
    """Count entries in a WebDAV folder as the authenticated admin user."""
    url = f"{nc.base}/remote.php/dav/files/{nc.user}/{dav_path}"
    res = nc.session.request("PROPFIND", url, headers={"Depth": "1"},
                             timeout=30)
    return res.text.count("<d:href>") - 1 if res.status_code == 207 else -1


def wait_for_mount(nc: Nextcloud, dav_path: str, tries: int = 20,
                   delay: float = 1.0) -> bool:
    """Freshly created team folders appear in WebDAV after a short delay."""
    for _ in range(tries):
        if count_files(nc, dav_path) >= 0:
            return True
        time.sleep(delay)
    return False


def main() -> int:
    nc = Nextcloud(setting("nextcloud_url", "http://localhost:8080"),
                   stack_env("NEXTCLOUD_ADMIN_USER", "admin"),
                   stack_env("NEXTCLOUD_ADMIN_PASS"))
    ensure_new_files()
    created = uploaded = ok_groups = 0
    for circle_id, name in TEAMS.items():
        mount, folder_id, new = team_folder(nc, circle_id, name)
        if not mount:
            continue
        created += int(new)
        print(f"TEAMFOLDER {'created' if new else 'exists'} '{name}' "
              f"id={folder_id} mount='{mount}'")
        if not wait_for_mount(nc, mount):
            print(f"MOUNT_WAIT_FAIL '{name}'")
            continue
        files = (EXISTING_FILES.get(name) or NEW_FILES[name][1])
        sent = 0
        for entry in files:
            path = local_file(name, entry)
            if path is None:
                print(f"FILE_MISSING {name}: {entry}")
                continue
            if nc.dav_put(f"{mount}/{path.name}", path.read_bytes(),
                          "application/octet-stream"):
                sent += 1
        uploaded += sent
        present = count_files(nc, mount)
        if present >= 3:
            ok_groups += 1
        print(f"TEAMFILES '{name}' uploaded={sent}/3 in_folder={present}")
    print(f"SETUP_TEAMFOLDERS created={created} uploaded={uploaded} "
          f"groups_with_3_files={ok_groups}/6")
    print("SETUP_TEAMFOLDERS_DONE")
    return 0 if ok_groups == len(TEAMS) else 2


if __name__ == "__main__":
    sys.exit(main())
