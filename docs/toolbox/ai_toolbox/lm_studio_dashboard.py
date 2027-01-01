#!/usr/bin/env python3
"""LM Studio loopback routing dashboard (Rev. 123 — F-195).

Shows the local LM Studio endpoint status and enforces loopback-only routing:
any non-loopback URL is blocked (no cloud egress). Stdlib only.

Usage:  python3 -m docs.toolbox.ai_toolbox.lm_studio_dashboard [--json]
"""
from __future__ import annotations

import argparse
import ipaddress
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request

DEFAULT_URL = "http://127.0.0.1:1234"


def endpoint() -> str:
    return os.environ.get("LM_STUDIO_URL", DEFAULT_URL).rstrip("/")


def host_of(url: str) -> str:
    try:
        return (urllib.parse.urlparse(url).hostname or "").lower()
    except ValueError:
        return ""


def is_loopback(url: str) -> bool:
    """True only for localhost / 127.0.0.0/8 / ::1 endpoints."""
    host = host_of(url)
    if host in ("localhost", "::1"):
        return True
    try:
        return ipaddress.ip_address(host).is_loopback
    except ValueError:
        return False


def probe(url: str, timeout: float = 2.0) -> dict:
    """GET /v1/models on the LM Studio endpoint; never raises."""
    try:
        with urllib.request.urlopen(url + "/v1/models", timeout=timeout) as resp:  # noqa: S310
            body = json.loads(resp.read().decode("utf-8") or "{}")
        models = [m.get("id", "?") for m in body.get("data", []) if isinstance(m, dict)]
        return {"reachable": True, "status": int(resp.status), "models": models}
    except urllib.error.HTTPError as exc:
        return {"reachable": True, "status": int(exc.code), "models": []}
    except (OSError, ValueError):
        return {"reachable": False, "status": 0, "models": []}


def dashboard() -> dict:
    url = endpoint()
    loopback = is_loopback(url)
    data = {
        "endpoint": url,
        "loopback_only": loopback,
        "cloud_egress_blocked": True,  # tool never suggests or calls a cloud endpoint
        "probe": probe(url) if loopback else {"reachable": False, "status": 0, "models": []},
    }
    if not loopback:
        data["error"] = "non-loopback LM Studio endpoint blocked — set LM_STUDIO_URL to 127.0.0.1:1234"
    return data


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="LM Studio routing dashboard (F-195)")
    parser.add_argument("--json", action="store_true")
    ns = parser.parse_args(argv)
    data = dashboard()
    if ns.json:
        print(json.dumps(data, indent=2))
    else:
        print(f"endpoint          : {data['endpoint']}")
        print(f"loopback only     : {'yes' if data['loopback_only'] else 'NO — blocked'}")
        status = "up" if data["probe"]["reachable"] else "down"
        print(f"lm studio         : {status}")
        if data["probe"]["models"]:
            print(f"models loaded     : {', '.join(data['probe']['models'][:8])}")
        if data.get("error"):
            print(f"error             : {data['error']}")
    return 0 if data["loopback_only"] else 2


if __name__ == "__main__":
    sys.exit(main())
