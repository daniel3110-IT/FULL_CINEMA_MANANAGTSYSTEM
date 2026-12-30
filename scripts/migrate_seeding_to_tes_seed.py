#!/usr/bin/env python3
"""Migriert dev_and_test/tes_seed KOMPLETT nach dev_and_test/tes_seed.

- verschiebt alle Dateien (9 Python-Module, __init__.py, checkpoint.json,
  generated/ldap_staff.ldif) nach dev_and_test/tes_seed/ (ohne __pycache__)
- loescht danach den alten Ordner dev_and_test/tes_seed
- aktualisiert Referenzen in Code/Doku: dev_and_test/tes_seed -> dev_and_test/tes_seed
  und in cinema_containercontrol_py/cli.py ("tes_seed" / "orchestrator.py")
- historische Reports (docs/completed, deepdrift_reports) bleiben unveraendert
- idempotent: laeuft der Quellordner fehlen, wird nur noch aufgeraeumt
"""
from __future__ import annotations

import shutil
import sys
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parent.parent
SOURCE = PROJECT_ROOT / "dev_and_test" / "seeding"
TARGET = PROJECT_ROOT / "dev_and_test" / "tes_seed"
SKIP_DIRS = {".git", "__pycache__", "node_modules"}
SKIP_PREFIXES = ("docs/completed/", "docs/reference/deepdrift_reports/")
TEXT_EXT = {".py", ".md", ".json", ".sh", ".yml", ".yaml", ".txt", ".php"}
REPLACEMENTS = [
    ("dev_and_test/tes_seed", "dev_and_test/tes_seed"),
    ('"tes_seed" / "orchestrator.py"', '"tes_seed" / "orchestrator.py"'),
    ("'tes_seed' / 'orchestrator.py'", "'tes_seed' / 'orchestrator.py'"),
]


def move_tree() -> int:
    """Move all items from seeding/ to tes_seed/ and delete the old folder."""
    if not SOURCE.is_dir():
        return 0
    TARGET.mkdir(parents=True, exist_ok=True)
    moved = 0
    for item in sorted(SOURCE.iterdir()):
        if item.name == "__pycache__":
            continue
        dest = TARGET / item.name
        if dest.exists():
            if dest.is_dir():
                shutil.rmtree(dest)
            else:
                dest.unlink()
        shutil.move(str(item), str(dest))
        moved += 1
    shutil.rmtree(SOURCE)
    return moved


def rewrite_references() -> tuple:
    """Update path references in code and docs (skip historical reports)."""
    changed_files = 0
    total = 0
    for path in PROJECT_ROOT.rglob("*"):
        if not path.is_file() or path.suffix not in TEXT_EXT:
            continue
        rel = path.relative_to(PROJECT_ROOT).as_posix()
        if any(part in SKIP_DIRS for part in path.parts):
            continue
        if any(rel.startswith(prefix) for prefix in SKIP_PREFIXES):
            continue
        try:
            text = path.read_text(encoding="utf-8")
        except (OSError, UnicodeDecodeError):
            continue
        updated = text
        hits = 0
        for old, new in REPLACEMENTS:
            hits += updated.count(old)
            updated = updated.replace(old, new)
        if hits:
            path.write_text(updated, encoding="utf-8")
            changed_files += 1
            total += hits
    return changed_files, total


def main() -> int:
    moved = move_tree()
    files, hits = rewrite_references()
    still_there = SOURCE.exists()
    print(f"MIGRATE_SEEDING_TO_TES_SEED moved_items={moved} "
          f"reference_files={files} reference_hits={hits} "
          f"old_folder_exists={still_there}")
    print("MIGRATE_SEEDING_TO_TES_SEED_DONE")
    return 0 if not still_there else 2


if __name__ == "__main__":
    sys.exit(main())
