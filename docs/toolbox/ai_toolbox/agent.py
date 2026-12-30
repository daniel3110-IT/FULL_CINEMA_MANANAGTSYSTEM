"""Structured AI-agent mode — plan → synthesize → execute (key stays in vault).

The agent is a deterministic 3-step pipeline that turns a GUI request into a
schema-checked payload and finally calls the generator. It NEVER touches API
keys: the network call goes through ``secrets.VAULT.execute_authorized_request``
inside ``generator.py``, so the agent only ever receives the final result.
"""

from __future__ import annotations

import json
import time
from typing import Any

from .config_store import get_active_provider
from .providers import get_provider_def
from .secrets import VAULT

STEPS = ("plan", "synthesize", "execute")
_PAYLOAD_KEYS = ("intent", "media_type", "model", "prompt", "options")


def agent_ready(config_manager: Any) -> tuple[bool, str]:
    """True only when config+schema are valid AND a provider key is available."""
    if config_manager is None or not getattr(config_manager, "is_valid", False):
        return False, "Bitte Projekt-JSON & Schema-JSON laden."
    pid = get_active_provider()
    pdef = get_provider_def(pid) if pid else None
    if pdef is None:
        return False, "Kein Provider konfiguriert (File -> Config)."
    if pdef.requires_key and not VAULT.has_key(pid):
        return False, f"Kein API-Key für {pdef.label} im Keyring (File -> Config)."
    return True, ""


def build_plan(request: dict[str, Any]) -> dict[str, Any]:
    """Step 1 — plan: break the task into checkable goals from the requirements."""
    asset = request.get("asset_type") or {}
    preset = request.get("preset") or {}
    options = dict(request.get("options") or {})
    media = request.get("media_type") or asset.get("media_type") or "image"
    model = request.get("model") or preset.get("recommended_model") or "default"
    goals = [f"media: {media}", f"model: {model}"]
    if asset:
        goals.append(f"asset type: {asset.get('label') or asset.get('id', '')} "
                     f"({asset.get('category', 'general')})")
        formats = ", ".join(asset.get("formats") or [])
        if formats:
            goals.append(f"target formats: {formats}")
    if preset:
        label = f"{preset.get('area', '')} / {preset.get('name', '')}".strip(" /")
        if label:
            goals.append(f"preset: {label}")
    goals.append(f"options: {len(options)} parameter(s)")
    return {
        "intent": str(asset.get("description") or preset.get("description") or "").strip(),
        "goals": goals,
        "media_type": media,
        "model": model,
    }


def synthesize_payload(request: dict[str, Any], plan: dict[str, Any]) -> dict[str, Any]:
    """Step 2 — synthesize: structured payload (system/style, main, negative, options)."""
    system = str(request.get("system_prompt") or "").strip()
    main = str(request.get("prompt") or "").strip()
    negative = str(request.get("negative_prompt") or "").strip()
    options = dict(request.get("options") or {})
    if negative and not options.get("negative_prompt"):
        options["negative_prompt"] = negative
    final = " ".join(p for p in (system, main) if p).strip()
    return {
        "intent": plan.get("intent", ""),
        "media_type": plan.get("media_type", "image"),
        "model": str(request.get("model") or plan.get("model") or ""),
        "provider": str(request.get("provider") or "auto"),
        "batch_count": int(request.get("batch_count", 1) or 1),
        "prompt": {"system": system, "main": main, "negative": negative,
                   "final": final},
        "options": options,
        "created_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
    }


def validate_payload(payload: dict[str, Any]) -> list[str]:
    """Schema-Check — reject a payload that misses the agent contract."""
    problems = [f"missing '{k}'" for k in _PAYLOAD_KEYS if k not in payload]
    parts = payload.get("prompt") if isinstance(payload.get("prompt"), dict) else {}
    if not str(parts.get("final") or "").strip():
        problems.append("empty final prompt")
    if not str(payload.get("model") or "").strip():
        problems.append("empty model")
    return problems


def run_agent(request: dict[str, Any], config_manager: Any = None) -> dict[str, Any]:
    """Run the 3-step workflow; returns the generator result + ``steps`` report."""
    if config_manager is not None:
        ok, why = agent_ready(config_manager)
        if not ok:
            return {"ok": False, "files": [], "error": why, "steps": {}}
    plan = build_plan(request)
    payload = synthesize_payload(request, plan)
    problems = validate_payload(payload)
    if problems:
        return {"ok": False, "files": [],
                "error": "Agent payload invalid: " + "; ".join(problems),
                "steps": {"plan": plan, "payload": payload}}
    report = _write_report(plan, payload)
    from .generator import generate_sync

    options = dict(payload["options"])
    width, height = options.get("width"), options.get("height")
    preset = f"{width}x{height}" if width and height else "display_landscape"
    result = generate_sync(
        payload["media_type"], payload["prompt"]["final"], preset,
        provider=payload["provider"], model=payload["model"],
        count=payload["batch_count"], options=options)
    result["steps"] = {"plan": plan, "payload": payload, "report": report}
    return result


def _write_report(plan: dict[str, Any], payload: dict[str, Any]) -> str:
    """Persist the (secret-free) agent report next to the generated media."""
    from .generator import _active_output_dir

    try:
        out_dir = _active_output_dir(payload.get("options"))
        out_dir.mkdir(parents=True, exist_ok=True)
        path = out_dir / f"agent-report-{time.strftime('%Y%m%d-%H%M%S')}.json"
        path.write_text(
            json.dumps({"plan": plan, "payload": payload}, indent=2, ensure_ascii=False),
            encoding="utf-8")
        return str(path)
    except OSError:
        return ""
