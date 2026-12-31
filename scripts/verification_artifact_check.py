#!/usr/bin/env python3
"""Artifact integrity checker for the verification suite. Exit 0 = all invariants hold."""
from __future__ import annotations
import csv
import re
import sys
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
LOGS = ROOT / "output_test/logs/verification"
CSV = LOGS / "structured_log.csv"
FAILS = LOGS / "failures"
REPORT = LOGS / "VERIFICATION_REPORT.md"
VIS = ROOT / "output_test/artifacts/visual-audit"
WINDOW_S = 240


def parse_ts(s: str) -> datetime:
    return datetime.strptime(s, "%Y-%m-%dT%H:%M:%SZ").replace(tzinfo=timezone.utc)


def main() -> int:
    ok = True
    if not CSV.exists():
        print("FAIL structured_log.csv missing")
        return 1
    rows = list(csv.DictReader(CSV.open(encoding="utf-8")))
    if not rows:
        print("FAIL structured_log.csv empty")
        return 1
    tmax = max(parse_ts(r["ts"]) for r in rows)
    run = [r for r in rows
           if (tmax - parse_ts(r["ts"])).total_seconds() <= WINDOW_S]
    print(f"run window rows: {len(run)} of {len(rows)} (last {WINDOW_S}s)")
    fail_files = [p.name for p in FAILS.glob("*_FAIL.png")] if FAILS.exists() else []
    missing = []
    for r in run:
        if r["status"] != "FAIL":
            continue
        needle = f"_{r['system']}_{r['account_id']}_{r['action_step']}_FAIL.png"
        if not any(f.endswith(needle) for f in fail_files):
            missing.append(f"{r['system']}/{r['account_id']}/{r['action_step']}")
    if missing:
        ok = False
        print("FAIL missing failure screenshots:", missing)
    else:
        print("PASS every FAIL row has a FAIL screenshot")
    bad = []
    if VIS.exists():
        for d in sorted(VIS.glob("*/*")):
            pngs = sorted(p.name for p in d.glob("*.png"))
            nums = [int(m.group(1)) for n in pngs if (m := re.match(r"(\d+)_", n))]
            if nums and sorted(nums) != list(range(1, len(nums) + 1)):
                bad.append(str(d.relative_to(VIS)))
    if bad:
        ok = False
        print("FAIL visual numbering not gapless:", bad)
    else:
        print("PASS visual-audit numbering gapless (01..NN)")
    if REPORT.exists():
        mt = datetime.fromtimestamp(REPORT.stat().st_mtime, tz=timezone.utc)
        fresh = mt >= tmax
        print(("PASS" if fresh else "FAIL") +
              f" report fresh (mtime={mt.isoformat()} vs last_row={tmax.isoformat()})")
        ok = ok and fresh
    else:
        ok = False
        print("FAIL VERIFICATION_REPORT.md missing")
    print("RESULT:", "OK" if ok else "PROBLEMS")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
