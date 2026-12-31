"""OpenRouter API engine for the AI Toolbox studio workflows.

* 60-minute model discovery cache (``output/openrouter_models_cache.json``).
* ``POST /api/v1/images`` — text-to-image + multi-reference markup editing.
* ``POST /api/v1/videos`` — async submit/poll/download (cancel-aware).
* Re-exports the pure payload builders from ``openrouter_payloads``.
"""

from __future__ import annotations

import base64
import json
import time
import urllib.error
import urllib.request
import uuid
from pathlib import Path
from typing import Any, Callable

from .budget_guard import BudgetGuard
from .openrouter_payloads import (  # noqa: F401  (re-exported public API)
    build_image_payload, build_legacy_image_payload, build_video_payload,
    parse_usage_cost, validate_request)
from .providers import auth_headers
from .secrets import VAULT

OPENROUTER_BASE = "https://openrouter.ai/api/v1"
MODELS_URL = f"{OPENROUTER_BASE}/models"
IMAGES_URL = f"{OPENROUTER_BASE}/images"
LEGACY_IMAGES_URL = f"{OPENROUTER_BASE}/images/generations"
VIDEOS_URL = f"{OPENROUTER_BASE}/videos"
OUTPUT_DIR = Path(__file__).resolve().parent / "output"
MODELS_CACHE_PATH = OUTPUT_DIR / "openrouter_models_cache.json"
MODELS_TTL = 3600.0
POLL_INTERVAL = 5.0
VIDEO_TIMEOUT = 1800.0
VIDEO_DONE = {"completed", "succeeded", "success"}
VIDEO_FAILED = {"failed", "error", "cancelled", "canceled"}

_JSON_HEADERS = {"Content-Type": "application/json", "Accept": "application/json"}


def _raw_request(method: str, url: str, payload: dict[str, Any] | None = None,
                 headers: dict[str, str] | None = None,
                 timeout: float = 120.0) -> bytes:
    """Perform a single HTTP request and return the raw response body."""
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    req = urllib.request.Request(url, data=data, method=method,
                                 headers=dict(headers or {}))
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            return resp.read()
    except urllib.error.HTTPError as exc:
        detail = ""
        try:
            detail = exc.read().decode("utf-8", "replace")[:300]
        except OSError:
            detail = ""
        raise RuntimeError(f"OpenRouter HTTP {exc.code}: {detail or exc.reason}") from exc
    except urllib.error.URLError as exc:
        raise RuntimeError(f"OpenRouter nicht erreichbar: {exc.reason}") from exc


def _json_request(method: str, url: str, payload: dict[str, Any] | None = None,
                  headers: dict[str, str] | None = None,
                  timeout: float = 120.0) -> dict[str, Any]:
    body = _raw_request(method, url, payload, headers, timeout)
    if not body:
        return {}
    try:
        parsed = json.loads(body.decode("utf-8", "replace"))
    except ValueError as exc:
        raise RuntimeError("OpenRouter lieferte keine gültige JSON-Antwort.") from exc
    return parsed if isinstance(parsed, dict) else {"data": parsed}


def _authorized_json(method: str, url: str, payload: dict[str, Any] | None = None,
                     timeout: float = 150.0) -> dict[str, Any]:
    """JSON request with the OpenRouter key injected via the SecretVault."""
    def send(key: str) -> dict[str, Any]:
        headers = dict(_JSON_HEADERS)
        headers.update(auth_headers("openrouter", key))
        return _json_request(method, url, payload, headers, timeout)
    return VAULT.execute_authorized_request("openrouter", send, requires_key=True)


def _authorized_bytes(url: str, timeout: float = 300.0) -> bytes:
    """Authenticated binary download (fallback for /videos/{id}/content)."""
    def send(key: str) -> bytes:
        return _raw_request("GET", url, headers=auth_headers("openrouter", key),
                            timeout=timeout)
    return VAULT.execute_authorized_request("openrouter", send, requires_key=True)


def _load_cache() -> dict[str, dict[str, Any]]:
    """Return cached model metadata (empty dict when missing/expired)."""
    try:
        data = json.loads(MODELS_CACHE_PATH.read_text(encoding="utf-8"))
        fetched = float(data.get("fetched_at") or 0.0)
        if (time.time() - fetched) < MODELS_TTL and isinstance(data.get("models"), dict):
            return data["models"]
    except (OSError, ValueError, TypeError):
        pass
    return {}


def _save_cache(models: dict[str, dict[str, Any]]) -> None:
    try:
        OUTPUT_DIR.mkdir(parents=True, exist_ok=True)
        MODELS_CACHE_PATH.write_text(
            json.dumps({"fetched_at": time.time(), "models": models}),
            encoding="utf-8")
    except OSError:
        pass


def _model_meta(item: dict[str, Any]) -> dict[str, Any]:
    mid = str(item.get("id") or "")
    meta: dict[str, Any] = {
        "id": mid,
        "name": item.get("name") or mid,
        "pricing": item.get("pricing") or {},
        "architecture": item.get("architecture") or {},
    }
    for key in ("supported_aspect_ratios", "supported_resolutions",
                "supported_durations", "input_image_role"):
        if key in item:
            meta[key] = item.get(key)
    return meta


def get_models_catalog(force_refresh: bool = False) -> dict[str, dict[str, Any]]:
    """Model metadata map (60-minute local cache; stale cache on network errors)."""
    if not force_refresh:
        cached = _load_cache()
        if cached:
            return cached
    try:
        resp = _json_request("GET", MODELS_URL, timeout=30.0)
    except RuntimeError:
        return _load_cache()
    models: dict[str, dict[str, Any]] = {}
    for item in resp.get("data") or []:
        if isinstance(item, dict) and item.get("id"):
            meta = _model_meta(item)
            models[meta["id"]] = meta
    if models:
        _save_cache(models)
    return models


def _validation_catalog(online: bool) -> dict[str, dict[str, Any]]:
    """Catalog for pre-flight checks (dry-run stays offline via local cache)."""
    return get_models_catalog() if online else _load_cache()


def _guard(guard: Any) -> Any:
    return guard if guard is not None else BudgetGuard()


def _stamp() -> str:
    return time.strftime("%Y%m%d-%H%M%S") + "-" + uuid.uuid4().hex[:4]


def _ext_for(output_format: str) -> str:
    return {"jpeg": ".jpg", "jpg": ".jpg", "webp": ".webp"}.get(
        str(output_format or "").lower(), ".png")


def _save_image_items(items: list[Any], output_format: str,
                      out_dir: str | Path | None) -> list[str]:
    """Persist ``data[]`` entries (b64_json or url download) to disk."""
    target = Path(out_dir) if out_dir else OUTPUT_DIR
    target.mkdir(parents=True, exist_ok=True)
    ext = _ext_for(output_format)
    stamp = _stamp()
    files: list[str] = []
    for idx, item in enumerate(items):
        if not isinstance(item, dict):
            continue
        raw: bytes | None = None
        b64 = item.get("b64_json") or item.get("b64")
        if b64:
            raw = base64.b64decode(b64)
        elif item.get("url"):
            try:
                raw = _raw_request("GET", str(item["url"]), timeout=180.0)
            except RuntimeError:
                raw = None
        if not raw:
            continue
        path = target / f"studio-{stamp}-{idx + 1}{ext}"
        path.write_bytes(raw)
        files.append(str(path))
    return files


def generate_images(*, model: str, prompt: str, aspect_ratio: str | None = None,
                    resolution: str | None = None, output_format: str = "png",
                    variants: int = 1, output_compression: int | None = None,
                    seed: int | None = None,
                    references: list[str] | None = None,
                    markup: str | None = None, dry_run: bool = False,
                    out_dir: str | Path | None = None,
                    guard: Any = None) -> dict[str, Any]:
    """Text-to-image / image-edit via ``POST /api/v1/images``.

    Falls back to the proven legacy ``POST /api/v1/images/generations`` route
    (width/height/n + base64 ``references`` block) when the studio endpoint
    rejects the request (HTTP 400/404/405/422).
    """
    refs = list(references or [])
    kind = "image-edit" if (refs or markup) else "image"
    g = _guard(guard)
    estimate = g.estimate(kind, resolution=resolution, variants=variants)
    if not dry_run and not str(model or "").strip():
        return {"ok": False, "estimate": estimate,
                "error": "Kein Modell angegeben — bitte Modell-ID eintragen "
                         "(--model … bzw. GUI-Tab 'Modelle', Slot #1)."}
    payload = build_image_payload(
        model=model, prompt=prompt, aspect_ratio=aspect_ratio, resolution=resolution,
        output_format=output_format, variants=variants,
        output_compression=output_compression, seed=seed,
        reference_images=refs or None, markup_overlay=markup, dry_run=dry_run)
    errors = validate_request(kind, model=model, resolution=resolution,
                              aspect_ratio=aspect_ratio, references=len(refs),
                              catalog=_validation_catalog(not dry_run))
    if errors:
        return {"ok": False, "error": "Pre-Flight: " + " ".join(errors),
                "errors": errors, "estimate": estimate}
    if dry_run:
        return {"ok": True, "dry_run": True, "kind": kind, "endpoint": IMAGES_URL,
                "payload": payload, "estimate": estimate}
    allowed, reason = g.allow(estimate)
    if not allowed:
        return {"ok": False, "error": f"Budget-Guardrail: {reason}",
                "estimate": estimate}
    route = "api/v1/images"
    try:
        resp = _authorized_json("POST", IMAGES_URL, payload)
    except (RuntimeError, PermissionError) as exc:
        if not isinstance(exc, RuntimeError) or not _is_route_mismatch(str(exc)):
            return {"ok": False, "error": str(exc), "estimate": estimate}
        route = "api/v1/images/generations"
        legacy_payload = build_legacy_image_payload(
            model=model, prompt=prompt, aspect_ratio=aspect_ratio,
            resolution=resolution, variants=variants,
            reference_images=refs or None)
        try:
            resp = _authorized_json("POST", LEGACY_IMAGES_URL, legacy_payload)
        except (RuntimeError, PermissionError) as fallback_exc:
            return {"ok": False, "estimate": estimate,
                    "error": f"{exc} — Fallback fehlgeschlagen: {fallback_exc}"}
    files = _save_image_items(resp.get("data") or [], output_format, out_dir)
    if not files:
        return {"ok": False, "estimate": estimate,
                "error": "OpenRouter lieferte keine Bilddaten zurück."}
    cost = parse_usage_cost(resp)
    g.record_job({"kind": kind, "model": model, "prompt": prompt[:200],
                  "files": files, "cost": cost, "estimate": estimate})
    return {"ok": True, "files": files, "cost": cost, "estimate": estimate,
            "route": route, "usage": resp.get("usage") or {}}


def _is_route_mismatch(error_text: str) -> bool:
    """True for HTTP statuses that indicate an unsupported payload/route."""
    return any(code in error_text
               for code in ("HTTP 400", "HTTP 404", "HTTP 405", "HTTP 422"))


def submit_video(*, model: str, prompt: str, resolution: str | None = None,
                 aspect_ratio: str | None = None,
                 generate_audio: bool | None = None, duration: int | None = None,
                 first_frame: str | None = None, last_frame: str | None = None,
                 reference_media: list[str] | None = None,
                 kind: str | None = None, dry_run: bool = False,
                 guard: Any = None) -> dict[str, Any]:
    """Validate + submit a video job (``POST /api/v1/videos``)."""
    refs = list(reference_media or [])
    job_kind = kind or ("video-edit" if refs else "video")
    g = _guard(guard)
    estimate = g.estimate(job_kind, resolution=resolution, duration=duration)
    if not dry_run and not str(model or "").strip():
        return {"ok": False, "estimate": estimate,
                "error": "Kein Modell angegeben — bitte Modell-ID eintragen "
                         "(--model … bzw. GUI-Tab 'Modelle', Slot #1)."}
    payload = build_video_payload(
        model=model, prompt=prompt, resolution=resolution, aspect_ratio=aspect_ratio,
        generate_audio=generate_audio, duration=duration, first_frame=first_frame,
        last_frame=last_frame, reference_media=refs or None, dry_run=dry_run)
    errors = validate_request(job_kind, model=model, resolution=resolution,
                              aspect_ratio=aspect_ratio, duration=duration,
                              references=len(refs),
                              catalog=_validation_catalog(not dry_run))
    if errors:
        return {"ok": False, "error": "Pre-Flight: " + " ".join(errors),
                "errors": errors, "estimate": estimate}
    if dry_run:
        return {"ok": True, "dry_run": True, "kind": job_kind, "endpoint": VIDEOS_URL,
                "payload": payload, "estimate": estimate}
    allowed, reason = g.allow(estimate)
    if not allowed:
        return {"ok": False, "error": f"Budget-Guardrail: {reason}",
                "estimate": estimate}
    try:
        resp = _authorized_json("POST", VIDEOS_URL, payload)
    except (RuntimeError, PermissionError) as exc:
        return {"ok": False, "error": str(exc), "estimate": estimate}
    video_id = str(resp.get("id") or resp.get("request_id") or "")
    polling = str(resp.get("polling_url") or resp.get("url") or "")
    if not polling and video_id:
        polling = f"{VIDEOS_URL}/{video_id}"
    if not polling:
        return {"ok": False, "estimate": estimate,
                "error": "OpenRouter lieferte keine Polling-URL zurück."}
    return {"ok": True, "id": video_id, "polling_url": polling,
            "estimate": estimate, "raw": resp}


def poll_video(polling_url: str, *, video_id: str = "",
               interval: float = POLL_INTERVAL, timeout: float = VIDEO_TIMEOUT,
               cancel_event: Any = None,
               on_update: Callable[[str, int], None] | None = None,
               sleep_fn: Callable[[float], None] = time.sleep,
               clock: Callable[[], float] = time.time) -> dict[str, Any]:
    """Poll a video job until completion/failure/cancel/timeout."""
    start = clock()
    last_status = ""
    while True:
        if cancel_event is not None and cancel_event.is_set():
            return {"ok": False, "cancelled": True, "status": last_status,
                    "error": "Video-Job abgebrochen (Cancel)."}
        try:
            resp = _authorized_json("GET", polling_url)
        except (RuntimeError, PermissionError) as exc:
            return {"ok": False, "error": str(exc), "status": last_status}
        last_status = str(resp.get("status") or "").lower()
        elapsed = int(clock() - start)
        if on_update is not None:
            try:
                on_update(last_status, elapsed)
            except Exception:  # a GUI callback must never kill polling
                pass
        if last_status in VIDEO_DONE:
            return {"ok": True, "status": last_status, "raw": resp,
                    "id": video_id or str(resp.get("id") or "")}
        if last_status in VIDEO_FAILED:
            return {"ok": False, "status": last_status, "raw": resp,
                    "error": resp.get("error")
                    or f"Video-Job fehlgeschlagen ({last_status})."}
        if elapsed >= timeout:
            return {"ok": False, "status": last_status, "raw": resp,
                    "error": f"Timeout nach {timeout:.0f}s "
                             f"(Status: {last_status or 'unbekannt'})."}
        sleep_fn(interval)


def download_video(done: dict[str, Any], *, video_id: str = "",
                   out_dir: str | Path | None = None) -> dict[str, Any]:
    """Download the finished MP4 (``unsigned_urls[0]`` or ``/content`` fallback)."""
    raw = done.get("raw") or {}
    urls = raw.get("unsigned_urls") or raw.get("urls") or []
    vid = video_id or str(done.get("id") or raw.get("id") or "")
    try:
        if urls and urls[0]:
            data = _raw_request("GET", str(urls[0]), timeout=300.0)
        elif vid:
            data = _authorized_bytes(f"{VIDEOS_URL}/{vid}/content")
        else:
            return {"ok": False, "error": "Keine Video-URL und keine Video-ID vorhanden."}
    except (RuntimeError, PermissionError) as exc:
        return {"ok": False, "error": str(exc)}
    if not data:
        return {"ok": False, "error": "Leere Video-Antwort erhalten."}
    target = Path(out_dir) if out_dir else OUTPUT_DIR
    target.mkdir(parents=True, exist_ok=True)
    path = target / f"studio-video-{_stamp()}.mp4"
    path.write_bytes(data)
    return {"ok": True, "files": [str(path)], "cost": parse_usage_cost(raw)}


def generate_video(*, model: str, prompt: str, resolution: str | None = None,
                   aspect_ratio: str | None = None,
                   generate_audio: bool | None = None,
                   duration: int | None = None, first_frame: str | None = None,
                   last_frame: str | None = None,
                   reference_media: list[str] | None = None,
                   kind: str | None = None, dry_run: bool = False,
                   out_dir: str | Path | None = None, guard: Any = None,
                   cancel_event: Any = None,
                   on_update: Callable[[str, int], None] | None = None,
                   interval: float = POLL_INTERVAL, timeout: float = VIDEO_TIMEOUT,
                   sleep_fn: Callable[[float], None] = time.sleep,
                   clock: Callable[[], float] = time.time) -> dict[str, Any]:
    """Full 3-step lifecycle: submit -> poll -> download (+ job history)."""
    job_kind = kind or ("video-edit" if reference_media else "video")
    submitted = submit_video(
        model=model, prompt=prompt, resolution=resolution, aspect_ratio=aspect_ratio,
        generate_audio=generate_audio, duration=duration, first_frame=first_frame,
        last_frame=last_frame, reference_media=reference_media, kind=job_kind,
        dry_run=dry_run, guard=guard)
    if not submitted.get("ok") or submitted.get("dry_run"):
        return submitted
    polled = poll_video(submitted["polling_url"], video_id=submitted.get("id", ""),
                        interval=interval, timeout=timeout, cancel_event=cancel_event,
                        on_update=on_update, sleep_fn=sleep_fn, clock=clock)
    if not polled.get("ok"):
        polled.setdefault("estimate", submitted.get("estimate", 0.0))
        return polled
    downloaded = download_video(polled, video_id=submitted.get("id", ""),
                                out_dir=out_dir)
    if not downloaded.get("ok"):
        downloaded.setdefault("estimate", submitted.get("estimate", 0.0))
        return downloaded
    result = {"ok": True, "files": downloaded["files"],
              "cost": downloaded.get("cost") or parse_usage_cost(polled.get("raw") or {}),
              "estimate": submitted.get("estimate", 0.0),
              "id": submitted.get("id", ""),
              "status": polled.get("status", "completed")}
    _guard(guard).record_job({
        "kind": job_kind, "model": model, "prompt": prompt[:200],
        "files": result["files"], "cost": result["cost"],
        "estimate": result["estimate"]})
    return result
