"""Core AI generation engine with connection pooling and streamed downloads.

Optimised for performance:
  - persistent ``httpx.AsyncClient`` connection pools per provider,
  - HTTP/2 multiplexing when available,
  - 64 KB chunked streaming downloads (large videos never fully in RAM),
  - budget guardrail checked before every paid call,
  - structured JSON error when no API key is configured.
"""

from __future__ import annotations

import asyncio
import json
import os
import time
import urllib.request
from functools import lru_cache
from pathlib import Path
from typing import Any

from .budget import BudgetTracker, estimate_cost
from .presets import resolve_preset
from .providers import auth_headers, get_provider_def
from .secrets import get_api_key, is_configured

OUTPUT_DIR = Path(__file__).resolve().parent / "output"
OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
HISTORY_PATH = OUTPUT_DIR / "history.json"
CHUNK = 65536


def _no_key_error(provider: str) -> dict[str, Any]:
    return {
        "error": "no_api_key",
        "provider": provider,
        "action_required": (
            "Open the Configuration Settings Popup to enter your API key: "
            "python -m docs.toolbox.ai_toolbox config-ui"
        ),
        "hint": "Keys are entered manually — nothing is auto-imported for security.",
    }


@lru_cache(maxsize=8)
def get_session(provider: str):  # type: ignore[no-untyped-def]
    """Persistent HTTP connection pool per provider (lazy, cached)."""
    try:
        import httpx  # type: ignore
    except Exception:
        return None
    return httpx.AsyncClient(
        timeout=httpx.Timeout(connect=5.0, read=60.0, write=30.0, pool=10.0),
        limits=httpx.Limits(max_connections=8, max_keepalive_connections=4),
        http2=True,
    )


async def download_stream(url: str, dest_path: Path, provider: str) -> int:
    """Stream a remote asset to disk in 64 KB chunks. Returns bytes written."""
    client = get_session(provider)
    dest_path.parent.mkdir(parents=True, exist_ok=True)
    total = 0
    if client is None:
        with urllib.request.urlopen(url, timeout=60) as resp, dest_path.open("wb") as fh:
            while True:
                chunk = resp.read(CHUNK)
                if not chunk:
                    break
                fh.write(chunk)
                total += len(chunk)
        return total
    async with client.stream("GET", url) as resp:
        resp.raise_for_status()
        with dest_path.open("wb") as fh:
            async for chunk in resp.aiter_bytes(chunk_size=CHUNK):
                fh.write(chunk)
                total += len(chunk)
    return total


def _record_history(entry: dict[str, Any]) -> None:
    """Append a generation record to the local history file."""
    entries: list[dict[str, Any]] = []
    if HISTORY_PATH.is_file():
        try:
            entries = json.loads(HISTORY_PATH.read_text(encoding="utf-8"))
        except (OSError, ValueError):
            entries = []
    entries.append(entry)
    try:
        HISTORY_PATH.write_text(json.dumps(entries[-200:], indent=2), encoding="utf-8")
    except OSError:
        pass


def recent_history(limit: int = 10) -> list[dict[str, Any]]:
    """Return the most recent generation records."""
    if not HISTORY_PATH.is_file():
        return []
    try:
        entries = json.loads(HISTORY_PATH.read_text(encoding="utf-8"))
        return entries[-limit:]
    except (OSError, ValueError):
        return []


def output_dir_healthy() -> bool:
    """True when the output directory exists and is writable."""
    return OUTPUT_DIR.is_dir() and os.access(OUTPUT_DIR, os.W_OK)


def generate_sync(media_type: str, prompt: str, preset: str, *,
                  provider: str = "openrouter", **kwargs: Any) -> dict[str, Any]:
    """Synchronous generation wrapper for CLI use.

    Returns a structured dict: ``{"ok": bool, "files": [...], "error": str}``.
    """
    if provider == "auto":
        from .providers import list_available_providers
        provider = next((p for p in list_available_providers() if is_configured(p)), "")
    if not provider:
        return {"ok": False, "files": [], "error": {
            "error": "no_api_key",
            "action_required": (
                "No provider API key configured. Open the Configuration Settings "
                "Popup to enter your key: python -m docs.toolbox.ai_toolbox config-ui"
            ),
        }}
    if not is_configured(provider):
        return {"ok": False, "files": [], "error": _no_key_error(provider)}
    pdef = get_provider_def(provider)
    if pdef is None:
        return {"ok": False, "files": [], "error": f"Unknown provider: {provider}"}
    width, height = resolve_preset(preset)
    est = estimate_cost(provider, media_type)
    allowed, reason = BudgetTracker().check_and_record(provider, est)
    if not allowed:
        return {"ok": False, "files": [], "error": reason}
    key = get_api_key(provider) or ""
    headers = auth_headers(provider, key)
    headers["Content-Type"] = "application/json"
    payload = {
        "model": kwargs.get("model", pdef.default_model),
        "prompt": prompt,
        "width": width,
        "height": height,
        "n": int(kwargs.get("count", 1)),
    }
    try:
        data = _post_json(pdef.endpoint.rstrip("/") + "/images/generations", payload, headers)
    except Exception as exc:  # network/provider failure — never throw upward
        return {"ok": False, "files": [], "error": f"Provider request failed: {exc}"}
    files = _persist_results(data, media_type, provider)
    entry = {"ts": time.strftime("%Y-%m-%dT%H:%M:%S"), "provider": provider,
             "model": payload["model"], "media_type": media_type,
             "preset": preset, "prompt": prompt[:200], "files": files,
             "est_cost": est}
    _record_history(entry)
    return {"ok": True, "files": files, "error": "", "record": entry}


def _post_json(url: str, payload: dict[str, Any], headers: dict[str, str]) -> dict[str, Any]:
    """POST JSON and decode the response (stdlib only, no hard httpx dep)."""
    req = urllib.request.Request(
        url, data=json.dumps(payload).encode("utf-8"), headers=headers, method="POST"
    )
    with urllib.request.urlopen(req, timeout=90) as resp:
        return json.loads(resp.read().decode("utf-8"))


def _persist_results(data: dict[str, Any], media_type: str, provider: str) -> list[str]:
    """Write generated assets (URLs or b64) into the output directory."""
    files: list[str] = []
    items = data.get("data") or data.get("images") or data.get("output") or []
    stamp = time.strftime("%Y%m%d-%H%M%S")
    for idx, item in enumerate(items):
        url = item.get("url") if isinstance(item, dict) else (item if isinstance(item, str) else None)
        if not url:
            continue
        ext = ".png" if media_type == "image" else ".bin"
        dest = OUTPUT_DIR / f"{media_type}-{stamp}-{idx}{ext}"
        try:
            if url.startswith("http"):
                asyncio.run(download_stream(url, dest, provider))
            else:
                dest.write_bytes(url.encode("utf-8"))
            files.append(str(dest))
        except Exception:
            continue
    return files


async def generate_batch(prompts: list[str], preset: str, *,
                         provider: str = "openrouter", media_type: str = "image",
                         concurrency: int = 4) -> list[dict[str, Any]]:
    """Run several generations concurrently (bounded by connection pool)."""
    sem = asyncio.Semaphore(max(1, concurrency))

    async def _one(p: str) -> dict[str, Any]:
        async with sem:
            return await asyncio.to_thread(generate_sync, media_type, p, preset,
                                           provider=provider)

    return list(await asyncio.gather(*[_one(p) for p in prompts]))
