"""Shared HTTP helpers for the per-surface E2E smoke suites (F-186)."""
from __future__ import annotations

import urllib.error
import urllib.request


def fetch(url: str, timeout: float = 5.0) -> int | None:
    """Return the HTTP status for GET url (None when unreachable)."""
    try:
        with urllib.request.urlopen(url, timeout=timeout) as resp:  # noqa: S310
            return int(resp.status)
    except urllib.error.HTTPError as exc:
        return int(exc.code)
    except OSError:
        return None
