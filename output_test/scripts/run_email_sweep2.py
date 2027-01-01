#!/usr/bin/env python3
"""Email sweep part 2: remaining customer/member accounts skipped by the lockout guard."""
from __future__ import annotations

import csv
import sys
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
from run_login_sweep import login, PUBLIC_BASE, LOGS  # noqa: E402


def now_iso() -> str:
    return datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")


def build_remaining():
    e = ["eva.testadmin@example.org", "mitglied@example.org", "mitglied.monat@example.org"]
    e += [f"mitglied{i:02d}@example.org" for i in range(1, 21)]
    e += ["standard.mitglied@example.org", "vip.mitglied@example.org",
          "platinum.mitglied@example.org", "minor.mitglied@example.org",
          "expired.mitglied@example.org", "inactive.mitglied@example.org"]
    e += ["mitglied2007@example.org", "mitglied2100@example.org", "mitglied2150@example.org"]
    e += ["max.mitglied@example.org", "lisa.langzeit@example.org", "karl.kostenlos@example.org"]
    return [(x, "Kunde#2026x") for x in e]


def main() -> int:
    out = LOGS / "login_sweep_app_email_part2.csv"
    fails = 0
    rows = []
    with out.open("w", newline="", encoding="utf-8") as fh:
        w = csv.writer(fh)
        w.writerow(["login", "ok", "detail", "ts"])
        for lg, pw in build_remaining():
            if fails >= 5:
                w.writerow([lg, "skipped", "lockout_guard_stop", now_iso()])
                continue
            ok, detail, _ = login(PUBLIC_BASE, lg, pw, "kunde")
            if not ok:
                fails += 1
            rows.append((lg, ok, detail))
            w.writerow([lg, ok, detail, now_iso()])
            fh.flush()
    okn = sum(1 for _, ok, _ in rows if ok)
    md = LOGS / "login_sweep_app_email_part2_summary.md"
    lines = [
        "# Login sweep part 2 — remaining customer/member emails",
        "",
        f"> Generated: {now_iso()} · total={len(rows)} ok={okn} fail={len(rows) - okn}",
        "",
    ]
    bad = [(l, d) for l, ok, d in rows if not ok]
    if bad:
        lines += ["## Failures", "", "| login | detail |", "|---|---|"]
        lines += [f"| `{l}` | {d} |" for l, d in bad]
    else:
        lines += ["All email-based customer/member logins succeeded."]
    md.write_text("\n".join(lines) + "\n", encoding="utf-8")
    print(f"EMAIL SWEEP 2 DONE ok={okn} fail={len(rows) - okn}", flush=True)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
