#!/usr/bin/env python3
"""SEPA / DATEV / DSFinV-K data validator reports (Rev. 123 — F-174).

Stdlib-only validators producing structured pass/fail summaries per export.
Usable as CLI or imported by tests / sim endpoints.

Exit codes: 0 = all checks passed, 1 = at least one failed check.
"""
from __future__ import annotations

import argparse
import json
import re
import sys

IBAN_RE = re.compile(r"^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$")
DATEV_REQUIRED = ("beraternummer", "mandantennummer", "wirtschaftsjahr", "buchungsdatum")
DSFINVK_SECTIONS = ("transactions", "tse", "cash_point_closing", "master_data")


def validate_sepa(transactions: list[dict]) -> dict:
    """Check IBAN format + amount presence for simulated SEPA transactions."""
    errors: list[str] = []
    for i, tx in enumerate(transactions):
        iban = str(tx.get("iban", "")).replace(" ", "")
        if not IBAN_RE.match(iban):
            errors.append(f"tx#{i}: invalid IBAN {tx.get('iban')!r}")
        if tx.get("amount") is None:
            errors.append(f"tx#{i}: missing amount")
    return {"validator": "sepa", "checked": len(transactions), "errors": errors,
            "ok": not errors}


def validate_datev(entries: list[dict]) -> dict:
    """Check DATEV export entries contain the mandatory header fields."""
    errors: list[str] = []
    for i, entry in enumerate(entries):
        for field in DATEV_REQUIRED:
            if entry.get(field) in (None, ""):
                errors.append(f"entry#{i}: missing {field}")
    return {"validator": "datev", "checked": len(entries), "errors": errors,
            "ok": not errors}


def validate_dsfinvk(export_data: dict) -> dict:
    """Check DSFinV-K export contains the mandatory top-level sections."""
    missing = [s for s in DSFINVK_SECTIONS if s not in (export_data or {})]
    errors = [f"missing section: {s}" for s in missing]
    return {"validator": "dsfinvk", "checked": len(DSFINVK_SECTIONS),
            "errors": errors, "ok": not errors}


def build_report(payload: dict) -> dict:
    """Run all validators against one payload with optional per-validator keys."""
    reports = []
    if isinstance(payload.get("sepa"), list):
        reports.append(validate_sepa(payload["sepa"]))
    if isinstance(payload.get("datev"), list):
        reports.append(validate_datev(payload["datev"]))
    if isinstance(payload.get("dsfinvk"), dict):
        reports.append(validate_dsfinvk(payload["dsfinvk"]))
    return {"ok": all(r["ok"] for r in reports), "reports": reports}


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="SEPA/DATEV/DSFinV-K validator (F-174)")
    parser.add_argument("file", nargs="?", help="JSON payload file")
    parser.add_argument("--json", action="store_true", help="raw JSON output")
    ns = parser.parse_args(argv)
    if not ns.file:
        print("usage: data_validators.py <payload.json> [--json]")
        return 2
    with open(ns.file, encoding="utf-8") as fh:
        payload = json.load(fh)
    report = build_report(payload if isinstance(payload, dict) else {})
    if ns.json:
        print(json.dumps(report, indent=2))
    else:
        for item in report["reports"]:
            status = "PASS" if item["ok"] else "FAIL"
            print(f"{item['validator']:<8} {status} ({item['checked']} checked)")
            for err in item["errors"]:
                print(f"  - {err}")
        if not report["reports"]:
            print("no validators applied — payload lacks sepa/datev/dsfinvk keys")
    return 0 if report["ok"] else 1


if __name__ == "__main__":
    sys.exit(main())
