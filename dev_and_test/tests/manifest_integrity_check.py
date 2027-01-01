#!/usr/bin/env python3
"""Demo manifest integrity check (Rev. 123 — F-185).

CI gate: seed manifest <-> SQL files <-> credentials.json.
Never prints credential VALUES — key names only.

Exit codes: 0 = consistent, 1 = drift found.
"""
from __future__ import annotations

import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
MANIFEST = ROOT / "database" / "seeds" / "dev_test" / "seed_manifest.json"
CREDENTIALS = ROOT / "dev_and_test" / "credentials" / "credentials.json"
CREDENTIAL_SECTIONS = ("app", "ldap", "seeds", "ports")


def load_json(path: Path) -> dict:
    try:
        raw = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return {}
    return raw if isinstance(raw, dict) else {}


def check_manifest(manifest: dict) -> list[str]:
    errors: list[str] = []
    if not manifest:
        return [f"manifest missing or invalid: {MANIFEST}"]
    for entry in manifest.get("php_chain", {}).get("seeders", []):
        rel = str(entry.get("file", ""))
        if rel and not (ROOT / rel).is_file():
            errors.append(f"seeder missing: {rel}")
    sql_block = manifest.get("sql_files", {})
    for rel in sql_block.get("order", []):
        if not (ROOT / str(rel)).is_file():
            errors.append(f"sql file missing: {rel}")
    for rel in sql_block.get("prerequisite", []):
        if not (ROOT / str(rel)).is_file():
            errors.append(f"sql prerequisite missing: {rel}")
    runner = str(manifest.get("runner", ""))
    if runner and not (ROOT / runner).is_file():
        errors.append(f"runner missing: {runner}")
    return errors


def check_credentials() -> list[str]:
    errors: list[str] = []
    creds = load_json(CREDENTIALS)
    if not creds:
        return [f"credentials.json missing or invalid: {CREDENTIALS}"]
    for section in CREDENTIAL_SECTIONS:
        if section not in creds:
            errors.append(f"credentials.json: section missing: {section}")
    return errors


def main() -> int:
    manifest = load_json(MANIFEST)
    errors = check_manifest(manifest) + check_credentials()
    if errors:
        print("[manifest-integrity] FAIL")
        for err in errors:
            print(f"  - {err}")
        return 1
    seeders = len(manifest.get("php_chain", {}).get("seeders", []))
    sqls = len(manifest.get("sql_files", {}).get("order", []))
    print(f"[manifest-integrity] OK — {seeders} seeders, {sqls} sql files, credentials sections present")
    return 0


if __name__ == "__main__":
    sys.exit(main())
