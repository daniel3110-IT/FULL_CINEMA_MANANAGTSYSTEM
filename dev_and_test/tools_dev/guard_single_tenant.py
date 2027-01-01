#!/usr/bin/env python3
"""
CINEHAUS single-tenant runtime guard (Phase II, F-166).

Policy gate: Rev. 57 removed multi-tenancy for good — the application is
strictly single-tenant. This script fails the quality gate whenever a
multi-tenant identifier or resolver pattern appears inside app/
(PHP, JS, SQL, API specs).

Usage:  python3 dev_and_test/tools_dev/guard_single_tenant.py
Exit:   0 = clean, 1 = findings.
"""

from __future__ import annotations

import re
import sys
from pathlib import Path

MODULE_DIR = Path(__file__).resolve().parent
REPO = MODULE_DIR.parent
if REPO.name == "dev_and_test":
    REPO = REPO.parent

SCAN_GLOBS = [
    "app/**/*.php",
    "app/**/*.js",
    "app/sql/*.sql",
    "app/api/*.yaml",
]

# Banned identifier patterns (case-insensitive).
BANNED = [
    (re.compile(r"\btenant_id\b", re.I), "tenant-id-identifier"),
    (re.compile(r"\bmandant\w*", re.I), "mandant-identifier"),
    (re.compile(r"tenant[_ ]?resolver", re.I), "tenant-resolver"),
    (re.compile(r"\bresolveTenant\b|\bgetTenant\b|\bsetTenant\b", re.I),
     "tenant-resolver-fn"),
    (re.compile(r"TenantMiddleware|MultiTenant", re.I), "tenant-middleware"),
    (re.compile(r"multi[-_ ]?tenant", re.I), "multi-tenant-pattern"),
]

# Per-file allowlist (repo-relative POSIX path -> justification).
ALLOW_FILES: dict[str, str] = {
    "app/includes/accounting_timelog_export.php":
        "DATEV XML export element <Mandant> (external accounting format name, "
        "not a multi-tenancy identifier)",
}


def scan_file(path: Path) -> list[str]:
    out: list[str] = []
    rel = path.relative_to(REPO).as_posix()
    if rel in ALLOW_FILES:
        return out
    try:
        text = path.read_text(encoding="utf-8", errors="replace")
    except OSError:
        return out
    for i, line in enumerate(text.splitlines(), 1):
        for rx, rule in BANNED:
            if rx.search(line):
                snippet = line.strip()[:80]
                out.append(f"{path}:{i} [{rule}] {snippet}")
    return out


def main() -> int:
    findings: list[str] = []
    for pattern in SCAN_GLOBS:
        for path in sorted(REPO.glob(pattern)):
            if path.is_file():
                findings.extend(scan_file(path))
    if findings:
        for item in findings:
            print(item)
        print(f"guard_single_tenant: {len(findings)} finding(s) in app/.")
        return 1
    print("guard_single_tenant: clean (no multi-tenant patterns in app/).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
