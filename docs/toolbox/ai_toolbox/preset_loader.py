"""External project preset loader — presets fully decoupled from source code.

Preset files live OUTSIDE the application source (any project-specific
``.json`` chosen by the operator; last used path persisted in config_store).
Schema (``cinehaus.project_presets.v1``)::

    {
      "schema": "cinehaus.project_presets.v1",
      "project_name": "My Film",
      "presets": {
        "image":  {"storyboard": [PresetEntry, ...], "concept_art": [...]},
        "video":  {"vfx_plate": [...]},
        "audio":  {"voiceover": [...]},
        "sound":  {"foley": [...], "ambience": [...]}
      }
    }

PresetEntry: id, name, media_type, area, description, prompt_prefix,
prompt_suffix, negative_prompt, recommended_model, default_options (dict).
"""

from __future__ import annotations

import json
import time
from pathlib import Path
from typing import Any

SCHEMA_ID = "cinehaus.project_presets.v1"
MEDIA_TYPES = ("image", "video", "audio", "sound", "music")

_REQUIRED_ENTRY_KEYS = ("id", "name", "media_type", "area")


def empty_project(name: str = "") -> dict[str, Any]:
    """Return an empty, schema-valid project preset document."""
    return {
        "schema": SCHEMA_ID,
        "project_name": name,
        "updated_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
        "presets": {mt: {} for mt in MEDIA_TYPES},
    }


def normalize_entry(raw: dict[str, Any], media_type: str, area: str) -> dict[str, Any]:
    """Coerce a raw dict into a complete PresetEntry (fills defaults)."""
    opts = raw.get("default_options")
    return {
        "id": str(raw.get("id") or f"{area}_{media_type}_preset"),
        "name": str(raw.get("name") or raw.get("id") or "Preset"),
        "media_type": str(raw.get("media_type") or media_type),
        "area": str(raw.get("area") or area),
        "description": str(raw.get("description") or ""),
        "prompt_prefix": str(raw.get("prompt_prefix") or ""),
        "prompt_suffix": str(raw.get("prompt_suffix") or ""),
        "negative_prompt": str(raw.get("negative_prompt") or ""),
        "recommended_model": str(raw.get("recommended_model") or ""),
        "default_options": dict(opts) if isinstance(opts, dict) else {},
    }


def validate_preset_file(data: Any) -> list[str]:
    """Return a list of human-readable validation problems ([] = valid)."""
    problems: list[str] = []
    if not isinstance(data, dict):
        return ["Root must be a JSON object"]
    presets = data.get("presets")
    if not isinstance(presets, dict):
        return ["Missing 'presets' object"]
    for mt, areas in presets.items():
        if mt not in MEDIA_TYPES:
            problems.append(f"Unknown media type '{mt}' (allowed: {', '.join(MEDIA_TYPES)})")
            continue
        if not isinstance(areas, dict):
            problems.append(f"presets.{mt} must be an object of area -> preset list")
            continue
        for area, entries in areas.items():
            if not isinstance(entries, list):
                problems.append(f"presets.{mt}.{area} must be a list")
                continue
            for idx, entry in enumerate(entries):
                if not isinstance(entry, dict):
                    problems.append(f"presets.{mt}.{area}[{idx}] must be an object")
                    continue
                missing = [k for k in _REQUIRED_ENTRY_KEYS if not entry.get(k)]
                if missing:
                    problems.append(
                        f"presets.{mt}.{area}[{idx}] missing: {', '.join(missing)}")
    return problems


def load_project_presets(path: str | Path) -> tuple[dict[str, Any], list[str]]:
    """Load and normalize an external preset file.

    Returns ``(document, problems)``. A missing/invalid file yields an empty
    document plus the problems list — callers decide how to surface it.
    """
    p = Path(path)
    if not p.is_file():
        return empty_project(), [f"Preset file not found: {p}"]
    try:
        raw = json.loads(p.read_text(encoding="utf-8"))
    except (OSError, ValueError) as exc:
        return empty_project(), [f"Cannot parse preset file: {exc}"]
    section = project_section(raw)
    problems = validate_preset_file(section)
    doc = empty_project(str(section.get("project_name", "")))
    doc["schema"] = str(section.get("schema") or SCHEMA_ID)
    presets = section.get("presets") if isinstance(section.get("presets"), dict) else {}
    for mt in MEDIA_TYPES:
        areas = presets.get(mt) if isinstance(presets.get(mt), dict) else {}
        for area, entries in areas.items():
            if not isinstance(entries, list):
                continue
            doc["presets"][mt][area] = [
                normalize_entry(e, mt, area) for e in entries if isinstance(e, dict)
            ]
    return doc, problems


def project_section(raw: Any) -> dict[str, Any]:
    """Return the section holding project data.

    Combined config files (configproject.schemaexample.json / config.json) keep the
    project data (file_formats, asset_types, presets) under the ``project``
    key; standalone presets/requirements files are their own section.
    """
    if isinstance(raw, dict):
        if isinstance(raw.get("presets"), dict) or "asset_types" in raw \
                or "file_formats" in raw:
            return raw
        project = raw.get("project")
        if isinstance(project, dict):
            return project
        return raw
    return {}


def _combined_base(path: Path) -> dict[str, Any] | None:
    """Existing combined project config at ``path`` (asset_types/file_formats)."""
    if not path.is_file():
        return None
    try:
        raw = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return None
    if isinstance(raw, dict) and ("asset_types" in raw or "file_formats" in raw):
        return raw
    return None


def save_project_presets(path: str | Path, doc: dict[str, Any]) -> None:
    """Write the project preset document back to its external JSON file.

    When the target is a combined project config (asset_types/file_formats
    present), only the presets are updated — requirements + manifest are kept.
    """
    p = Path(path)
    p.parent.mkdir(parents=True, exist_ok=True)
    doc = dict(doc)
    doc["schema"] = doc.get("schema") or SCHEMA_ID
    doc["updated_at"] = time.strftime("%Y-%m-%dT%H:%M:%S")
    merged = _combined_base(p)
    if merged is not None:
        merged["presets"] = doc.get("presets", {})
        merged["updated_at"] = doc["updated_at"]
        p.write_text(json.dumps(merged, indent=2, ensure_ascii=False), encoding="utf-8")
        return
    p.write_text(json.dumps(doc, indent=2, ensure_ascii=False), encoding="utf-8")


def iter_entries(doc: dict[str, Any], media_type: str | None = None) -> list[dict[str, Any]]:
    """Flat list of preset entries, optionally filtered by media type."""
    out: list[dict[str, Any]] = []
    presets = doc.get("presets", {}) if isinstance(doc, dict) else {}
    for mt, areas in presets.items():
        if media_type and mt != media_type:
            continue
        if not isinstance(areas, dict):
            continue
        for entries in areas.values():
            if isinstance(entries, list):
                out.extend(e for e in entries if isinstance(e, dict))
    return out


def areas_for(doc: dict[str, Any], media_type: str) -> list[str]:
    """Area names available for a media type (sorted)."""
    areas = doc.get("presets", {}).get(media_type, {})
    return sorted(areas.keys()) if isinstance(areas, dict) else []


def compose_prompt(entry: dict[str, Any], prompt: str) -> str:
    """Build the final prompt from prefix + user prompt + suffix."""
    prefix = str(entry.get("prompt_prefix") or "").strip()
    suffix = str(entry.get("prompt_suffix") or "").strip()
    body = prompt.strip()
    parts = [p for p in (prefix, body, suffix) if p]
    return " ".join(parts)


def detect_json_kind(path: str | Path) -> str:
    """Classify a JSON file for the GUI loading flows.

    Returns ``"presets"`` (has a presets object), ``"requirements"``
    (cinehaus.project_requirements schema / asset_types / file_formats),
    ``"combined"`` (full config file with the project data under ``project``),
    ``"schema"`` (JSON Schema document) or ``"unknown"``.
    """
    try:
        raw = json.loads(Path(path).read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return "unknown"
    if not isinstance(raw, dict):
        return "unknown"
    has_presets = isinstance(raw.get("presets"), dict)
    has_req = "asset_types" in raw or "file_formats" in raw
    if has_presets and has_req:
        return "combined"
    if has_presets:
        return "presets"
    schema = str(raw.get("schema") or "")
    if schema.startswith("cinehaus.project_requirements") or has_req:
        return "requirements"
    project = raw.get("project")
    if isinstance(project, dict) and (
            isinstance(project.get("presets"), dict)
            or "asset_types" in project or "file_formats" in project):
        return "combined"
    if "$schema" in raw and "properties" in raw:
        return "schema"
    return "unknown"
