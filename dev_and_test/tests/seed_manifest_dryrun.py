#!/usr/bin/env python3
"""Manifest-driven seed dry run + per-band rollback markers (Rev. 123 — F-184).

Reads database/seeds/dev_test/seed_manifest.json, prints the planned seed
order per id band without executing anything. With --write-markers it writes
one rollback marker JSON per id band into dev_and_test/logs/seed_rollback_markers/.

Usage:  python3 seed_manifest_dryrun.py [--write-markers] [--json]
"""
from __future__ import annotations

import argparse
import json
import re
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
MANIFEST = ROOT / "database" / "seeds" / "dev_test" / "seed_manifest.json"
MARKER_DIR = ROOT / "dev_and_test" / "logs" / "seed_rollback_markers"


def load_manifest() -> dict:
    try:
        raw = json.loads(MANIFEST.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def slugify(text: str) -> str:
    return re.sub(r"[^a-z0-9]+", "-", text.lower()).strip("-")[:60] or "band"


def build_plan(manifest: dict) -> list[dict]:
    """One plan entry per manifest seeder (file + id_band + exists flag)."""
    plan: list[dict] = []
    for entry in manifest.get("php_chain", {}).get("seeders", []):
        rel = str(entry.get("file", ""))
        band = str(entry.get("id_band", ""))
        plan.append(
            {
                "file": rel,
                "id_band": band,
                "exists": (ROOT / rel).is_file() if rel else False,
                "marker": slugify(band or rel),
            }
        )
    return plan


def write_markers(plan: list[dict]) -> list[str]:
    MARKER_DIR.mkdir(parents=True, exist_ok=True)
    written: list[str] = []
    stamp = time.strftime("%Y-%m-%dT%H:%M:%S")
    for item in plan:
        marker = MARKER_DIR / f"{item['marker']}.json"
        marker.write_text(
            json.dumps(
                {
                    "file": item["file"],
                    "id_band": item["id_band"],
                    "rollback_hint": "re-run seed_all.php idempotently or restore the band snapshot",
                    "created_at": stamp,
                },
                indent=2,
            )
            + "\n",
            encoding="utf-8",
        )
        written.append(str(marker))
    return written


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Seed manifest dry run (F-184)")
    parser.add_argument("--write-markers", action="store_true",
                        help="write per-band rollback marker files")
    parser.add_argument("--json", action="store_true", help="raw JSON output")
    ns = parser.parse_args(argv)
    manifest = load_manifest()
    if not manifest:
        print("manifest missing or invalid — nothing to dry-run")
        return 1
    plan = build_plan(manifest)
    missing = [p["file"] for p in plan if not p["exists"]]
    if ns.json:
        print(json.dumps({"plan": plan, "missing": missing}, indent=2))
    else:
        print(f"seed dry run — {len(plan)} seeder(s), {len(missing)} missing file(s)")
        for idx, item in enumerate(plan, 1):
            flag = "ok" if item["exists"] else "MISSING"
            print(f"  {idx:>2}. {item['file']}  [{item['id_band'] or '-'}] {flag}")
    if ns.write_markers:
        written = write_markers(plan)
        print(f"rollback markers written: {len(written)} -> {MARKER_DIR}")
    return 0 if not missing else 1


if __name__ == "__main__":
    sys.exit(main())
