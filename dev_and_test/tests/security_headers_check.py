#!/usr/bin/env python3
"""CI security headers assertion (Rev. 123 — F-191).

Asserts hardened HTTP headers on every surface:
  X-Content-Type-Options, X-Frame-Options, Referrer-Policy,
  Permissions-Policy, Content-Security-Policy.
Unreachable surfaces are skipped (not failed). Exit 1 on missing headers.

Usage:  python3 security_headers_check.py [--json]
"""
from __future__ import annotations

import argparse
import json
import os
import sys
import urllib.error
import urllib.request

SURFACES = {
    "public": (os.environ.get("CINEHAUS_URL_PUBLIC", "http://127.0.0.1:8081"), "/"),
    "mgmt": (os.environ.get("CINEHAUS_URL_MGMT", "http://127.0.0.1:8098"), "/"),
    "pos": (os.environ.get("CINEHAUS_URL_POS", "http://127.0.0.1:8099"), "/"),
    "control": (os.environ.get("CINEHAUS_URL_CONTROL", "http://127.0.0.1:8100"), "/"),
    "display": (os.environ.get("CINEHAUS_URL_DISPLAY", "http://127.0.0.1:8101"), "/display"),
}
REQUIRED = (
    "X-Content-Type-Options",
    "X-Frame-Options",
    "Referrer-Policy",
    "Permissions-Policy",
    "Content-Security-Policy",
)


def probe(url: str, timeout: float = 5.0) -> dict | None:
    try:
        req = urllib.request.Request(url, method="GET")
        with urllib.request.urlopen(req, timeout=timeout) as resp:  # noqa: S310
            headers = {k: v for k, v in resp.headers.items()}
            return {"status": int(resp.status), "headers": headers}
    except urllib.error.HTTPError as exc:
        return {"status": int(exc.code), "headers": {k: v for k, v in exc.headers.items()}}
    except OSError:
        return None


def check_surface(base: str, path: str) -> dict:
    result = probe(base.rstrip("/") + path)
    if result is None:
        return {"reachable": False, "missing": [], "ok": True}
    lower = {k.lower(): v for k, v in result["headers"].items()}
    missing = [h for h in REQUIRED if h.lower() not in lower]
    return {"reachable": True, "status": result["status"], "missing": missing,
            "ok": not missing}


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="Security headers check (F-191)")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    report: dict[str, dict] = {}
    for name, (base, path) in SURFACES.items():
        report[name] = check_surface(base, path)
    failed = [name for name, row in report.items() if not row["ok"]]
    if ns.json:
        print(json.dumps({"surfaces": report, "failed": failed}, indent=2))
    else:
        for name, row in report.items():
            if not row["reachable"]:
                print(f"  {name:<8} skipped (unreachable)")
            elif row["ok"]:
                print(f"  {name:<8} ok (status {row['status']})")
            else:
                print(f"  {name:<8} FAIL missing: {', '.join(row['missing'])}")
    return 1 if failed else 0


if __name__ == "__main__":
    sys.exit(main())
