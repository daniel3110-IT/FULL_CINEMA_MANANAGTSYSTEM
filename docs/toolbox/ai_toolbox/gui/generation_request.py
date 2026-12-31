"""Shared GUI request → generator bridge (single Generate *and* Batch path).

Keeps the GUI request vocabulary in ONE place: ``MainWindow.start_generation``
and Tools → *Batch generate from prompts file…* both call
``run_generation_request`` so preset sizing, the free-form Extra-JSON merge,
agent dispatch and the ``generate_sync`` call can never drift apart.
"""

from __future__ import annotations

from typing import Any


def normalize_request(request: dict[str, Any]) -> dict[str, Any]:
    """Copy the request and merge the free-form ``extra`` JSON into ``options``."""
    options = dict(request.get("options") or {})
    extra = options.pop("extra", None)
    if isinstance(extra, dict):
        options.update(extra)
    return {**request, "options": options}


def preset_name(options: dict[str, Any]) -> str:
    """Size preset passed to ``generate_sync`` (explicit WxH wins)."""
    width, height = options.get("width"), options.get("height")
    return f"{width}x{height}" if width and height else "display_landscape"


def run_generation_request(request: dict[str, Any],
                            config_manager: Any = None) -> dict[str, Any]:
    """Execute one GUI request — agent pipeline or a direct provider call.

    Runs inside the worker thread; never raises for provider/network problems
    (``generate_sync`` returns a structured ``{"ok": False, "error": …}``).
    Parallel-mode requests (Rev. 116) run through ``parallel_engine``.
    """
    request = normalize_request(request)
    options = request["options"]
    if request.get("parallel"):
        return run_parallel_request(request)
    if request.get("agent_mode"):
        # 3-step agent workflow; the API key stays inside the SecretVault.
        from ..agent import run_agent

        return run_agent(request, config_manager)
    from ..generator import generate_sync

    return generate_sync(
        request["media_type"], request["prompt"], preset_name(options),
        provider=request.get("provider") or "auto", model=request["model"],
        count=int(request.get("batch_count", 1) or 1), options=options,
        references=request.get("references") or None)


def build_parallel_jobs(request: dict[str, Any]) -> list[dict[str, Any]]:
    """Expand a parallel GUI request into ``parallel_engine`` job dicts."""
    cfg = dict(request.get("parallel_config") or {})
    media_types = cfg.get("media_types") or [request["media_type"]]
    presets = cfg.get("presets") or [preset_name(request["options"])]
    formats = cfg.get("formats") or [""]
    model_specs = cfg.get("models") or [{
        "model_id": request.get("model") or "",
        "provider": request.get("provider") or "auto",
    }]
    jobs: list[dict[str, Any]] = []
    for media_type in media_types:
        for spec in model_specs:
            jobs.append({
                "media_type": media_type,
                "prompt": request["prompt"],
                "models": [spec["model_id"]] if spec.get("model_id") else [],
                "presets": presets,
                "formats": formats,
                "references": request.get("references") or [],
                "provider": (spec.get("provider")
                             or request.get("provider") or "auto"),
                "options": request.get("options") or {},
                "count": int(request.get("batch_count", 1) or 1),
            })
    return jobs


def run_parallel_request(request: dict[str, Any]) -> dict[str, Any]:
    """Run a parallel multi-media/multi-model/multi-format GUI request."""
    from ..parallel_engine import run_batch_sync

    cfg = dict(request.get("parallel_config") or {})
    jobs = build_parallel_jobs(request)
    concurrency = int(cfg.get("concurrency") or 4)
    return run_batch_sync(jobs, concurrency=concurrency)
