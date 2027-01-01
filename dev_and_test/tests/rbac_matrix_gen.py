#!/usr/bin/env python3
"""RBAC test matrix auto-generator (Rev. 123 — F-189).

Parses seiten_recht_map() from app/core/auth/rbac_map.php and generates
dev_and_test/tests/ACCOUNT_PERMISSION_TEST_MATRIX.md — page -> permission
with the expected outcome per account class (mgmt short-circuit, kunde deny,
staff role union). Run hint: bash dev_and_test/tests/e2e_rbac.sh

Usage:  python3 rbac_matrix_gen.py [--json]
"""
from __future__ import annotations

import argparse
import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
RBAC_FILE = ROOT / "app" / "core" / "auth" / "rbac_map.php"
OUT_FILE = ROOT / "dev_and_test" / "tests" / "ACCOUNT_PERMISSION_TEST_MATRIX.md"
PAIR_RE = re.compile(r"'([a-z0-9_]+)'\s*=>\s*'([a-z0-9_.]+)'")


def parse_map() -> list[tuple[str, str]]:
    """Extract (page, permission) pairs from the seiten_recht_map() body."""
    try:
        text = RBAC_FILE.read_text(encoding="utf-8")
    except OSError:
        return []
    start = text.find("function seiten_recht_map")
    if start < 0:
        return []
    end = text.find("\n}", start)
    block = text[start:end if end > 0 else len(text)]
    pairs: list[tuple[str, str]] = []
    seen: set[str] = set()
    for page, perm in PAIR_RE.findall(block):
        if page in seen:
            continue
        seen.add(page)
        pairs.append((page, perm))
    return pairs


def render(pairs: list[tuple[str, str]]) -> str:
    lines = [
        "# ACCOUNT_PERMISSION_TEST_MATRIX (Rev. 123 — F-189, auto-generated)",
        "",
        "> Source: `app/core/auth/rbac_map.php` → `seiten_recht_map()` (single source of truth).",
        "> Regenerate: `python3 dev_and_test/tests/rbac_matrix_gen.py`.",
        "> Execute against the live stack: `bash dev_and_test/tests/e2e_rbac.sh`.",
        "",
        "| Page | Permission | mgmt | kunde | staff (with permission) |",
        "|---|---|---:|---:|---:|",
    ]
    for page, perm in pairs:
        lines.append(f"| `{page}` | `{perm}` | allow | deny | allow |")
    lines.append("")
    lines.append(f"_Rows: {len(pairs)} · fail-closed: admin_* routes without a map entry are denied._")
    return "\n".join(lines) + "\n"


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="RBAC matrix generator (F-189)")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    pairs = parse_map()
    if not pairs:
        print(f"no pairs found in {RBAC_FILE}")
        return 1
    if ns.json:
        print(json.dumps(pairs, indent=2))
    else:
        OUT_FILE.write_text(render(pairs), encoding="utf-8")
        print(f"matrix written: {OUT_FILE} ({len(pairs)} rows)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
