"""Batch configuration loader — JSON (stdlib) with optional YAML input.

A batch config describes parallel multi-media / multi-model / multi-format
jobs in one file (Feature 3, Rev. 116)::

    {
      "parallel": true,
      "jobs": [
        {"media_type": "image", "prompt": "Cinema poster",
         "models": ["stabilityai/stable-diffusion-3.5-large"],
         "presets": ["movie_poster", "display_landscape"],
         "formats": ["png", "webp"], "references": []},
        {"media_type": "music", "prompt": "Ambient theatre intro",
         "models": ["eleven_multilingual_v2"], "presets": ["display_landscape"]}
      ]
    }

JSON is always available (stdlib ``json``); YAML is parsed with ``yaml``
when installed and silently refused otherwise (no hard dependency).
"""

from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from .validation import MAX_MODELS, MAX_REFERENCES, validate_references

DEFAULT_CONCURRENCY = 4

_JOB_KEYS = ("media_type", "prompt", "models", "presets", "formats",
             "references", "provider", "options", "asset_type", "count")


def load_batch_file(path: str | Path) -> tuple[dict[str, Any] | None, str]:
    """Read a batch config file → ``(document, error)``; error '' when ok."""
    p = Path(str(path)).expanduser()
    if not p.is_file():
        return None, f"Batch config not found: {p}"
    try:
        text = p.read_text(encoding="utf-8")
    except OSError as exc:
        return None, f"Batch config unreadable: {exc}"
    suffix = p.suffix.lower()
    if suffix in (".yaml", ".yml"):
        try:
            import yaml  # type: ignore
        except Exception:
            return None, ("YAML batch configs need the PyYAML package — "
                          "use JSON instead or pip install pyyaml")
        try:
            doc = yaml.safe_load(text)
        except Exception as exc:
            return None, f"YAML parse error: {exc}"
    else:
        try:
            doc = json.loads(text)
        except ValueError as exc:
            return None, f"JSON parse error: {exc}"
    if not isinstance(doc, dict):
        return None, "Batch config must be a JSON/YAML object"
    return doc, ""


def _as_list(value: Any) -> list[str]:
    """Coerce a string or list value into a clean string list."""
    if value is None:
        return []
    if isinstance(value, str):
        return [v.strip() for v in value.split(",") if v.strip()]
    if isinstance(value, (list, tuple)):
        return [str(v).strip() for v in value if str(v).strip()]
    return []


def normalize_job(raw: dict[str, Any]) -> dict[str, Any]:
    """Coerce one raw job dict into the canonical job shape."""
    media_type = str(raw.get("media_type") or "image").strip().lower()
    job: dict[str, Any] = {
        "media_type": media_type,
        "prompt": str(raw.get("prompt") or "").strip(),
        "models": _as_list(raw.get("models"))[:MAX_MODELS],
        "presets": _as_list(raw.get("presets")) or ["movie_poster"],
        "formats": _as_list(raw.get("formats")),
        "references": _as_list(raw.get("references"))[:MAX_REFERENCES],
        "provider": str(raw.get("provider") or "auto"),
        "options": dict(raw.get("options") or {}) if isinstance(
            raw.get("options"), dict) else {},
        "asset_type": str(raw.get("asset_type") or ""),
        "count": max(1, int(raw.get("count") or 1)),
    }
    return job


def validate_batch_document(doc: dict[str, Any]) -> list[str]:
    """Validate a batch document → list of problems ([] = valid)."""
    problems: list[str] = []
    jobs = doc.get("jobs")
    if not isinstance(jobs, list) or not jobs:
        return ["Batch config needs a non-empty 'jobs' list"]
    for idx, raw in enumerate(jobs):
        if not isinstance(raw, dict):
            problems.append(f"jobs[{idx}]: not an object")
            continue
        job = normalize_job(raw)
        if not job["prompt"]:
            problems.append(f"jobs[{idx}]: missing prompt")
        if len(_as_list(raw.get("models"))) > MAX_MODELS:
            problems.append(
                f"jobs[{idx}]: too many models (max {MAX_MODELS})")
        if len(_as_list(raw.get("references"))) > MAX_REFERENCES:
            problems.append(
                f"jobs[{idx}]: too many references (max {MAX_REFERENCES})")
        if job["references"]:
            problems.extend(
                f"jobs[{idx}]: {p}" for p in
                validate_references(job["references"], job["media_type"]))
    return problems


def parse_batch_config(doc: dict[str, Any]) -> tuple[list[dict[str, Any]],
                                                      list[str]]:
    """Turn a validated batch document into normalized jobs + problems."""
    problems = validate_batch_document(doc)
    if problems:
        return [], problems
    jobs = [normalize_job(raw) for raw in doc.get("jobs", [])
            if isinstance(raw, dict)]
    return jobs, []


def is_parallel_document(doc: dict[str, Any]) -> bool:
    """True when the document asks for parallel execution (default True)."""
    return bool(doc.get("parallel", True))


def concurrency_from_document(doc: dict[str, Any]) -> int:
    """Bound the batch concurrency from the document (1–16)."""
    try:
        value = int(doc.get("concurrency") or DEFAULT_CONCURRENCY)
    except (TypeError, ValueError):
        value = DEFAULT_CONCURRENCY
    return max(1, min(16, value))


def build_batch_payload(prompt: str, media_type: str, *,
                        models: list[str], presets: list[str],
                        formats: list[str] | None = None,
                        references: list[str] | None = None,
                        provider: str = "auto",
                        options: dict[str, Any] | None = None) -> dict[str, Any]:
    """Build an in-memory batch document from CLI flag values."""
    return {
        "parallel": True,
        "jobs": [{
            "media_type": media_type, "prompt": prompt, "models": models,
            "presets": presets, "formats": formats or [],
            "references": references or [], "provider": provider,
            "options": options or {},
        }],
    }
