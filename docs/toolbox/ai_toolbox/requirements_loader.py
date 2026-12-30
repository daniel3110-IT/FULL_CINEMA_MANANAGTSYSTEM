"""External project requirements loader — asset types & file formats.

Defines what a project NEEDS: **file formats** (jpg, png, svg, mp4, mp3, wav,
Microsoft/OpenOffice documents …) and **asset types** (poster, banner, card,
promo video, sound/music, letter, postcard …). Editable in the GUI
(File -> Project Requirements…) and always extendable — every entry is a
free-form record.

Schema (``cinehaus.project_requirements.v1``)::

    {
      "schema": "cinehaus.project_requirements.v1",
      "project_name": "…",
      "description": "…",
      "updated_at": "…",
      "file_formats": [ {id, label, category, vendor, extensions} … ],
      "asset_types":  [ {id, label, category, media_type, description,
                         formats, default_options} … ]
    }
"""

from __future__ import annotations

import json
import time
from pathlib import Path
from typing import Any

SCHEMA_ID = "cinehaus.project_requirements.v1"
FORMAT_CATEGORIES = ("image", "vector", "video", "audio", "document")
ASSET_MEDIA_TYPES = ("image", "video", "audio", "sound", "document")


def empty_project(name: str = "") -> dict[str, Any]:
    """Return an empty, schema-valid requirements document."""
    return {
        "schema": SCHEMA_ID,
        "project_name": name,
        "description": "",
        "updated_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
        "file_formats": [],
        "asset_types": [],
    }


def _split_list(value: Any) -> list[str]:
    """Accept a comma-separated string or a list → cleaned string list."""
    if isinstance(value, str):
        return [v.strip() for v in value.split(",") if v.strip()]
    if isinstance(value, list):
        return [str(v).strip() for v in value if str(v).strip()]
    return []


def normalize_format(raw: dict[str, Any]) -> dict[str, Any]:
    """Coerce a raw dict into a complete file-format entry."""
    fid = str(raw.get("id") or "").strip().lower()
    exts = _split_list(raw.get("extensions"))
    if not exts and fid:
        exts = [f".{fid}"]
    return {
        "id": fid,
        "label": str(raw.get("label") or fid),
        "category": str(raw.get("category") or "document"),
        "vendor": str(raw.get("vendor") or ""),
        "extensions": [e if e.startswith(".") else f".{e}" for e in exts],
    }


def normalize_asset_type(raw: dict[str, Any]) -> dict[str, Any]:
    """Coerce a raw dict into a complete asset-type entry."""
    aid = str(raw.get("id") or "").strip()
    opts = raw.get("default_options")
    return {
        "id": aid,
        "label": str(raw.get("label") or aid),
        "category": str(raw.get("category") or "general"),
        "media_type": str(raw.get("media_type") or "image"),
        "description": str(raw.get("description") or ""),
        "formats": _split_list(raw.get("formats")),
        "default_options": dict(opts) if isinstance(opts, dict) else {},
    }


def validate_requirements(data: Any) -> list[str]:
    """Return a list of human-readable validation problems ([] = valid)."""
    problems: list[str] = []
    if not isinstance(data, dict):
        return ["Root must be a JSON object"]
    formats = data.get("file_formats")
    if not isinstance(formats, list):
        problems.append("Missing 'file_formats' list")
        formats = []
    seen_f: set[str] = set()
    for i, entry in enumerate(formats):
        if not isinstance(entry, dict) or not entry.get("id"):
            problems.append(f"file_formats[{i}] missing id")
            continue
        fid = str(entry["id"])
        if fid in seen_f:
            problems.append(f"duplicate file format id '{fid}'")
        seen_f.add(fid)
    assets = data.get("asset_types")
    if not isinstance(assets, list):
        problems.append("Missing 'asset_types' list")
        assets = []
    seen_a: set[str] = set()
    for i, entry in enumerate(assets):
        if not isinstance(entry, dict) or not entry.get("id"):
            problems.append(f"asset_types[{i}] missing id")
            continue
        aid = str(entry["id"])
        if aid in seen_a:
            problems.append(f"duplicate asset type id '{aid}'")
        seen_a.add(aid)
        for fmt in _split_list(entry.get("formats")):
            if seen_f and fmt not in seen_f:
                problems.append(
                    f"asset type '{aid}' references unknown format '{fmt}'")
    return problems


def load_requirements(path: str | Path) -> tuple[dict[str, Any], list[str]]:
    """Load and normalize an external requirements file.

    Also accepts combined config files (project data under ``project``).
    Returns ``(document, problems)``; a missing/invalid file yields an empty
    document plus the problems list.
    """
    p = Path(path)
    if not p.is_file():
        return empty_project(), [f"Requirements file not found: {p}"]
    try:
        raw = json.loads(p.read_text(encoding="utf-8"))
    except (OSError, ValueError) as exc:
        return empty_project(), [f"Cannot parse requirements file: {exc}"]
    section = raw
    if isinstance(raw, dict) and isinstance(raw.get("project"), dict) and not (
            "asset_types" in raw or "file_formats" in raw):
        section = raw["project"]
    problems = validate_requirements(section)
    doc = empty_project(str(section.get("project_name", "")))
    doc["schema"] = str(section.get("schema") or SCHEMA_ID)
    doc["description"] = str(section.get("description") or "")
    doc["file_formats"] = [
        normalize_format(e) for e in section.get("file_formats", [])
        if isinstance(e, dict)
    ]
    doc["asset_types"] = [
        normalize_asset_type(e) for e in section.get("asset_types", [])
        if isinstance(e, dict)
    ]
    return doc, problems


def _combined_base(path: Path) -> dict[str, Any] | None:
    """Existing combined project config at ``path`` (presets/manifest), else None."""
    if not path.is_file():
        return None
    try:
        raw = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        return None
    if isinstance(raw, dict) and ("presets" in raw or "manifest" in raw):
        return raw
    return None


def save_requirements(path: str | Path, doc: dict[str, Any]) -> None:
    """Write the requirements document back to its JSON file.

    When the target is a combined project config (presets/manifest present),
    only the requirement fields are updated — presets + manifest are kept.
    """
    p = Path(path)
    p.parent.mkdir(parents=True, exist_ok=True)
    doc = dict(doc)
    doc["schema"] = doc.get("schema") or SCHEMA_ID
    doc["updated_at"] = time.strftime("%Y-%m-%dT%H:%M:%S")
    merged = _combined_base(p)
    if merged is not None:
        merged["project_name"] = doc.get("project_name", "")
        merged["description"] = doc.get("description", "")
        merged["file_formats"] = doc.get("file_formats", [])
        merged["asset_types"] = doc.get("asset_types", [])
        merged["updated_at"] = doc["updated_at"]
        p.write_text(json.dumps(merged, indent=2, ensure_ascii=False), encoding="utf-8")
        return
    p.write_text(json.dumps(doc, indent=2, ensure_ascii=False), encoding="utf-8")


def asset_ids(doc: dict[str, Any]) -> list[str]:
    """Asset type ids in document order."""
    return [str(e.get("id", "")) for e in doc.get("asset_types", [])
            if isinstance(e, dict)]


def format_ids(doc: dict[str, Any]) -> list[str]:
    """File format ids in document order."""
    return [str(e.get("id", "")) for e in doc.get("file_formats", [])
            if isinstance(e, dict)]


def get_asset_type(doc: dict[str, Any], asset_id: str) -> dict[str, Any] | None:
    """Resolve one asset type by id."""
    for entry in doc.get("asset_types", []):
        if isinstance(entry, dict) and entry.get("id") == asset_id:
            return entry
    return None
