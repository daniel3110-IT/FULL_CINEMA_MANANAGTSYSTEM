"""Minimal loopback HTTP client (probes + JSON event POSTs).

Stdlib only (urllib) — used for connection tests and chaos-scenario triggers.
"""
from __future__ import annotations

import json
import urllib.error
import urllib.request


def probe_url(url: str, timeout_s: float = 3.0) -> bool:
    """HTTP reachability probe. True when the endpoint answers (any status)."""
    try:
        request = urllib.request.Request(url, method="GET")
        with urllib.request.urlopen(request, timeout=timeout_s):
            return True
    except urllib.error.HTTPError:
        return True  # server answered
    except Exception:
        return False


def post_json(base: str, path: str, payload: dict, timeout_s: float = 3.0) -> tuple[bool, str]:
    """POST a JSON body; returns (ok, detail). Never raises."""
    url = base.rstrip("/") + path
    data = json.dumps(payload).encode("utf-8")
    request = urllib.request.Request(
        url,
        data=data,
        headers={"Content-Type": "application/json"},
        method="POST",
    )
    try:
        with urllib.request.urlopen(request, timeout=timeout_s) as response:
            body = response.read(512).decode("utf-8", "replace").strip()
            return True, f"HTTP {response.status}: {body}"
    except urllib.error.HTTPError as exc:
        return False, f"HTTP {exc.code}: {exc.reason}"
    except Exception as exc:  # network unreachable, timeout, ...
        return False, f"request failed: {exc}"
