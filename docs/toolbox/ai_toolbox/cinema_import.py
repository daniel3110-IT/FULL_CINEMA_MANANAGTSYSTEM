"""Direct import of generated assets into the cinema media pool.

Posts to the Management Center internal API so generated images/videos/audio
can be consumed immediately by displays, campaigns or the poster pipeline.
"""

from __future__ import annotations

import json
import urllib.error
import urllib.request
from pathlib import Path
from typing import Any

DEFAULT_API_BASE = "http://localhost:8098"


def _normalize_api_base(api_base: str | None = None) -> str:
    base = (api_base or DEFAULT_API_BASE).rstrip("/")
    if not base.startswith("http"):
        base = "http://" + base
    return base


def register_asset(file_path: str | Path, *, title: str = "",
                   media_kind: str = "image",
                   api_base: str | None = None,
                   api_token: str | None = None,
                   extra: dict[str, Any] | None = None) -> dict[str, Any]:
    """Register one generated file in the cinema media library.

    ``media_kind`` is one of ``image`` | ``video`` | ``audio`` | ``poster``.
    Returns ``{"ok": bool, "id": ..., "error": ...}``; never raises.
    """
    path = Path(file_path)
    if not path.is_file():
        return {"ok": False, "id": None, "error": f"File not found: {path}"}
    url = _normalize_api_base(api_base) + "/api/internal/v1/media/import"
    payload: dict[str, Any] = {
        "type": media_kind,
        "file_path": str(path.resolve()),
        "title": title or path.stem,
        "source": "ai_toolbox",
    }
    if extra:
        payload.update(extra)
    headers = {"Content-Type": "application/json"}
    if api_token:
        headers["X-API-Token"] = api_token
    req = urllib.request.Request(
        url, data=json.dumps(payload).encode("utf-8"), headers=headers, method="POST"
    )
    try:
        with urllib.request.urlopen(req, timeout=30) as resp:
            body = json.loads(resp.read().decode("utf-8"))
        return {"ok": True, "id": body.get("id"), "error": ""}
    except urllib.error.HTTPError as exc:
        return {"ok": False, "id": None, "error": f"HTTP {exc.code}: {exc.reason}"}
    except Exception as exc:  # network/parse failure — never throw
        return {"ok": False, "id": None, "error": str(exc)}


def register_many(files: list[str | Path], *, media_kind: str = "image",
                  api_base: str | None = None,
                  api_token: str | None = None) -> list[dict[str, Any]]:
    """Register multiple files in sequence and return per-file results."""
    return [
        register_asset(f, media_kind=media_kind, api_base=api_base,
                       api_token=api_token)
        for f in files
    ]


def publish_to_cinema(files: list[str], media_kind: str = "image",
                      api_base: str | None = None,
                      api_token: str | None = None) -> dict[str, Any]:
    """Convenience wrapper used by ``--publish-to-cinema`` CLI flag."""
    results = register_many(files, media_kind=media_kind,
                            api_base=api_base, api_token=api_token)
    ok_count = sum(1 for r in results if r.get("ok"))
    return {"ok": ok_count == len(results) and bool(results),
            "registered": ok_count,
            "total": len(results),
            "results": results}
