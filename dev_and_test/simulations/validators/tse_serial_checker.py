#!/usr/bin/env python3
"""TSE serial continuity checker (Rev. 123 — F-172).

Verifies that TSE (Technische Sicherheitseinrichtung) serial numbers are
monotonically increasing across simulated sales. Pure stdlib; usable as CLI
or imported by tests.

Exit codes: 0 = continuous, 1 = gap/duplicate/regression found.
"""
from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path


def check_serials(serials: list[int]) -> dict:
    """Return a report dict: ok, gaps, duplicates, regressions, count."""
    report: dict = {
        "count": len(serials),
        "ok": True,
        "gaps": [],
        "duplicates": [],
        "regressions": [],
    }
    seen: set[int] = set()
    prev: int | None = None
    for idx, value in enumerate(serials):
        if value in seen:
            report["duplicates"].append({"index": idx, "serial": value})
        seen.add(value)
        if prev is not None:
            if value < prev:
                report["regressions"].append(
                    {"index": idx, "previous": prev, "serial": value}
                )
            elif value > prev + 1:
                report["gaps"].append({"after": prev, "next": value, "index": idx})
        prev = value
    report["ok"] = not (
        report["gaps"] or report["duplicates"] or report["regressions"]
    )
    return report


def load_serials(path: Path) -> list[int]:
    """Load serials from a JSON file (list[int] or {'serials': [...]})."""
    raw = json.loads(Path(path).read_text(encoding="utf-8"))
    if isinstance(raw, dict):
        raw = raw.get("serials", [])
    return [int(v) for v in raw if isinstance(v, (int, float))]


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="TSE serial continuity check (F-172)")
    parser.add_argument(
        "file",
        nargs="?",
        help="JSON file with a serial list or {\"serials\": [...]}",
    )
    parser.add_argument(
        "--serials",
        default="",
        help="Comma-separated serials for a quick inline check",
    )
    ns = parser.parse_args(argv)
    if ns.serials:
        serials = [int(v) for v in ns.serials.split(",") if v.strip()]
    elif ns.file:
        serials = load_serials(Path(ns.file))
    else:
        print("usage: tse_serial_checker.py <file.json> | --serials 1,2,3")
        return 2
    report = check_serials(serials)
    print(json.dumps(report, indent=2))
    return 0 if report["ok"] else 1


if __name__ == "__main__":
    sys.exit(main())
