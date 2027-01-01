#!/usr/bin/env python3
"""Analyze walkthrough CSVs -> per-system route matrices + anomaly summaries (MD)."""
from __future__ import annotations

import csv
import re
from collections import defaultdict
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SYSTEMS = ["01_public_web", "02_management", "03_pos_kiosk", "04_cinemacontrol_web",
           "05_kino_display", "06_nextcloud", "07_invoice_ninja", "08_dolibarr"]


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def load_csv(path: Path) -> list[dict]:
    if not path.exists():
        return []
    with path.open(encoding="utf-8") as fh:
        return list(csv.DictReader(fh))


def status_of(row: dict):
    s = row.get("status", "")
    try:
        return int(float(s))
    except (ValueError, TypeError):
        return None


def parse_notes(notes: str) -> dict:
    out = {}
    m = re.search(r"overflow=(\d+)px", notes)
    if m:
        out["overflow"] = int(m.group(1))
    m = re.search(r"console_errors=(\d+)", notes)
    if m:
        out["console_errors"] = int(m.group(1))
    m = re.search(r"details=(\d+)", notes)
    if m:
        out["details"] = int(m.group(1))
    m = re.search(r"links=(\d+)", notes)
    if m:
        out["links"] = int(m.group(1))
    m = re.search(r"title='([^']*)'", notes)
    if m:
        out["title"] = m.group(1)
    return out


def main() -> int:
    report_dir = ROOT / "soll_ist_gap_analysis"
    report_dir.mkdir(parents=True, exist_ok=True)

    # --- per-system walkthrough matrix -------------------------------------
    all_rows = {}
    for sysk in SYSTEMS:
        repd = ROOT / sysk / "reports"
        rows_by_acct: dict[str, list[dict]] = {}
        if repd.exists():
            for f in sorted(repd.glob("walkthrough_*.csv")):
                acct = f.stem.replace("walkthrough_", "")
                rows_by_acct[acct] = load_csv(f)
        all_rows[sysk] = rows_by_acct

    # anomalies summary
    lines = [
        "# Route Status Matrix + Anomalies — all systems",
        "",
        f"> Generated {now_iso()} · source: output_test/<system>/reports/walkthrough_*.csv",
        "",
    ]
    for sysk in SYSTEMS:
        rows_by_acct = all_rows[sysk]
        if not rows_by_acct:
            continue
        lines.append(f"## {sysk}")
        lines.append("")
        # Collect route universe across accounts
        route_status: dict[str, dict[str, str]] = defaultdict(dict)
        for acct, rows in rows_by_acct.items():
            for r in rows:
                act = r.get("action", "")
                m = re.match(r"Navigate route: (\S+)", act)
                if not m:
                    continue
                code = r.get("status", "")
                route_status[m.group(1)][acct] = code
        accounts = sorted(rows_by_acct)
        lines.append("| route | " + " | ".join(accounts) + " |")
        lines.append("|---|" + "---|" * len(accounts))
        for route in sorted(route_status):
            cells = [str(route_status[route].get(a, "-")) for a in accounts]
            lines.append(f"| {route} | " + " | ".join(cells) + " |")
        lines.append("")

    (report_dir / "route_status_matrices.md").write_text("\n".join(lines) + "\n", encoding="utf-8")

    # --- anomalies: non-2xx/3xx + console errors + overflow ----------------
    anom = ["# Runtime anomalies (non-200 statuses, console errors, overflow)", "",
            f"> Generated {now_iso()}", ""]
    for sysk in SYSTEMS:
        rows_by_acct = all_rows[sysk]
        if not rows_by_acct:
            continue
        anom.append(f"## {sysk}")
        anom.append("")
        anom.append("| account | step | action | status | notes |")
        anom.append("|---|---:|---|---:|---|")
        for acct, rows in rows_by_acct.items():
            for r in rows:
                code = status_of(r)
                act = r.get("action", "")
                if not act.startswith("Navigate route"):
                    continue
                n = parse_notes(r.get("notes", ""))
                bad_status = code is not None and code >= 400
                bad_console = n.get("console_errors", 0) > 0
                bad_overflow = n.get("overflow", 0) > 0
                if bad_status or bad_console or bad_overflow:
                    flags = []
                    if bad_status:
                        flags.append(f"HTTP {code}")
                    if bad_console:
                        flags.append(f"console_errors={n['console_errors']}")
                    if bad_overflow:
                        flags.append(f"overflow={n['overflow']}px")
                    anom.append(f"| {acct} | {r.get('step')} | {act} | {r.get('status')} | {'; '.join(flags)} |")
        anom.append("")
    (report_dir / "runtime_anomalies.md").write_text("\n".join(anom) + "\n", encoding="utf-8")
    print("ANALYZE DONE", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
