"""Unified project-config manager — the ONE place that reads + validates JSON.

Nothing in the GUI (asset types, presets) is exposed unless BOTH the project
config JSON (``configproject.confproject.json``) AND the JSON schema
(``configproject.schema.json``) were loaded and the document validates against
the schema. Validation uses ``jsonschema`` when installed and falls back to a
built-in validator for the schema subset used here (``type``, ``enum``,
``required``, ``properties``, ``items``, ``additionalProperties``, ``$ref``).

Usage::

    cm = ConfigManager()
    if cm.load(config_store.get_active_project_config()):
        types = cm.get_asset_types()       # [] when invalid
        presets = cm.get_presets("image")  # [] when invalid
    else:
        print(cm.last_error)
"""

from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from .preset_loader import project_section

DEFAULT_SCHEMA_PATH: Path = Path(__file__).resolve().parent / "config" / "configproject.schema.json"
CONFIG_SCHEMA_ID = "cinehaus.project_config.v1"


# --- validation (jsonschema when available, built-in subset otherwise) --------
def _type_ok(node: Any, expected: str) -> bool:
    if expected == "object":
        return isinstance(node, dict)
    if expected == "array":
        return isinstance(node, list)
    if expected == "string":
        return isinstance(node, str)
    if expected == "integer":
        return isinstance(node, int) and not isinstance(node, bool)
    if expected == "number":
        return isinstance(node, (int, float)) and not isinstance(node, bool)
    if expected == "boolean":
        return isinstance(node, bool)
    if expected == "null":
        return node is None
    return True


def _resolve_ref(ref: str, root: dict[str, Any]) -> Any:
    target: Any = root
    for part in ref[2:].split("/"):  # "#/$defs/Name" → ["$defs", "Name"]
        target = target.get(part) if isinstance(target, dict) else None
    return target


def _manual_validate(node: Any, schema: Any, root: dict[str, Any],
                     path: str = "$") -> list[str]:
    """Validate the JSON-Schema subset used by configproject.schema.json."""
    problems: list[str] = []
    if not isinstance(schema, dict):
        return problems
    ref = schema.get("$ref")
    if isinstance(ref, str) and ref.startswith("#/"):
        problems.extend(_manual_validate(node, _resolve_ref(ref, root), root, path))
    expected = schema.get("type")
    if isinstance(expected, str) and not _type_ok(node, expected):
        return problems + [f"{path}: expected {expected}"]
    allowed = schema.get("enum")
    if isinstance(allowed, list) and node not in allowed:
        problems.append(f"{path}: value {node!r} not in {allowed}")
    if isinstance(node, dict):
        for key in schema.get("required") or []:
            if key not in node:
                problems.append(f"{path}: missing required '{key}'")
        props = schema.get("properties") or {}
        for key, sub in props.items():
            if key in node:
                problems.extend(_manual_validate(node[key], sub, root, f"{path}.{key}"))
        extra = schema.get("additionalProperties")
        if isinstance(extra, dict):
            for key, value in node.items():
                if key not in props:
                    problems.extend(_manual_validate(value, extra, root, f"{path}.{key}"))
    if isinstance(node, list) and isinstance(schema.get("items"), dict):
        for idx, item in enumerate(node):
            problems.extend(
                _manual_validate(item, schema["items"], root, f"{path}[{idx}]"))
    return problems


def validate_document(raw: Any, schema: Any) -> list[str]:
    """Validate ``raw`` against ``schema`` → list of problems ([] = valid)."""
    if not isinstance(schema, dict):
        return ["Schema is not a JSON object"]
    try:
        import jsonschema  # type: ignore
    except Exception:
        return _manual_validate(raw, schema, schema)
    try:
        validator_cls = jsonschema.validators.validator_for(schema)
        validator_cls(schema).validate(raw)
        return []
    except jsonschema.ValidationError as exc:
        return [str(exc.message)]
    except Exception:
        return _manual_validate(raw, schema, schema)


def combined_document(requirements: dict[str, Any] | None = None,
                      presets: dict[str, Any] | None = None) -> dict[str, Any]:
    """Assemble a combined project document from normalized section docs.

    ``presets`` is the presets MAPPING (media_type → area → entries).
    """
    req = requirements or {}
    return {
        "schema": CONFIG_SCHEMA_ID,
        "project_name": str(req.get("project_name") or ""),
        "description": str(req.get("description") or ""),
        "file_formats": [e for e in req.get("file_formats", []) if isinstance(e, dict)],
        "asset_types": [e for e in req.get("asset_types", []) if isinstance(e, dict)],
        "presets": dict(presets or {}) if isinstance(presets, dict) else {},
    }


_PROJECT_TYPES: dict[str, type] = {
    "file_formats": list, "asset_types": list, "presets": dict,
}


def configured_schema_path() -> Path:
    """Schema file from config.json (``project_schema``) or DEFAULT_SCHEMA_PATH."""
    from .config_store import _resolved_value, load_config

    value = str(load_config().get("project_schema", "") or "").strip()
    return Path(_resolved_value(value)) if value else DEFAULT_SCHEMA_PATH


def get_project_schema() -> str:
    """Resolved schema file path ('' → the default schema is in use)."""
    from .config_store import _resolved_value, load_config

    value = str(load_config().get("project_schema", "") or "").strip()
    return _resolved_value(value) if value else ""


def set_project_schema(path: str) -> None:
    """Persist the schema file path (portable relative; '' → default)."""
    from .config_store import _portable_value, load_config, save_config

    store = load_config()
    store["project_schema"] = _portable_value(str(path or ""))
    save_config(store)


def activate_schema(path: str | Path) -> "ConfigManager":
    """Store ``path`` as the project schema and return a ConfigManager for it."""
    set_project_schema(path)
    return ConfigManager()


class ConfigManager:
    """Loads project config + schema; gates every project-dependent feature."""

    def __init__(self, schema_path: str | Path | None = None) -> None:
        self.schema_path = (Path(schema_path) if schema_path
                            else configured_schema_path())
        self.reset()

    def reset(self) -> None:
        """Drop all state — nothing is available until a load succeeds."""
        self.is_valid = False
        self.last_error = ""
        self.problems: list[str] = []
        self.source_path = ""
        self.project_data: dict[str, Any] = {}
        self.schema_data: dict[str, Any] = {}

    def load(self, path: str | Path | None) -> bool:
        """Read project config JSON + schema JSON and validate. True when valid."""
        self.reset()
        if not path:
            self.last_error = "Kein Projekt-Konfigurationspfad gesetzt."
            return False
        self.source_path = str(path)
        try:
            raw = json.loads(Path(path).read_text(encoding="utf-8"))
        except (OSError, ValueError) as exc:
            self.last_error = f"Projekt-Konfiguration nicht lesbar: {exc}"
            return False
        return self._apply(raw)

    def load_document(self, doc: Any, source: str = "<memory>") -> bool:
        """Validate an in-memory combined document (legacy presets/requirements)."""
        self.reset()
        self.source_path = source
        return self._apply(doc)

    def _load_schema(self) -> dict[str, Any] | None:
        try:
            schema = json.loads(self.schema_path.read_text(encoding="utf-8"))
        except (OSError, ValueError) as exc:
            self.last_error = f"Schema nicht geladen ({self.schema_path.name}): {exc}"
            return None
        if not isinstance(schema, dict) or not isinstance(schema.get("properties"), dict):
            self.last_error = f"Schema ungültig: {self.schema_path.name}"
            return None
        return schema

    def _apply(self, raw: Any) -> bool:
        schema = self._load_schema()
        if schema is None:
            return False
        problems = validate_document(raw, schema)
        section = project_section(raw) if isinstance(raw, dict) else {}
        missing = [key for key, expected in _PROJECT_TYPES.items()
                   if not isinstance(section.get(key), expected)]
        if missing:
            problems.append("Projekt-Konfiguration unvollständig: " + ", ".join(missing))
        if problems:
            self.problems = problems
            self.last_error = problems[0]
            return False
        self.project_data = section
        self.schema_data = schema
        self.is_valid = True
        return True

    # --- gated accessors ([] / '' unless valid) ---------------------------------
    def get_asset_types(self) -> list[dict[str, Any]]:
        """Asset types — only when config + schema are loaded and valid."""
        if not self.is_valid:
            return []
        return [e for e in self.project_data.get("asset_types", []) if isinstance(e, dict)]

    def get_presets(self, media_type: str | None = None) -> list[dict[str, Any]]:
        """Preset entries — only when config + schema are loaded and valid."""
        if not self.is_valid:
            return []
        out: list[dict[str, Any]] = []
        presets = self.project_data.get("presets")
        for mt, areas in (presets if isinstance(presets, dict) else {}).items():
            if media_type and mt != media_type:
                continue
            if not isinstance(areas, dict):
                continue
            for entries in areas.values():
                if isinstance(entries, list):
                    out.extend(e for e in entries if isinstance(e, dict))
        return out

    def project_name(self) -> str:
        """Project title from the validated config ('' when invalid)."""
        if not self.is_valid:
            return ""
        return str(self.project_data.get("project_name") or "")


def _resolve_toolbox_path(value: str) -> Path:
    """Resolve a CLI/GUI path: absolute, toolbox-relative (APP_DIR) or cwd."""
    from .config_paths import APP_DIR

    candidate = Path(str(value).strip()).expanduser()
    if candidate.is_absolute():
        return candidate
    toolbox_candidate = APP_DIR / candidate
    if toolbox_candidate.is_file():
        return toolbox_candidate.resolve()
    cwd_candidate = Path.cwd() / candidate
    if cwd_candidate.is_file():
        return cwd_candidate.resolve()
    return toolbox_candidate.resolve()


def validate_project_files(project: str | Path | None = None,
                           schema: str | Path | None = None) -> dict[str, Any]:
    """Validate project config JSON against the schema (shared GUI + CLI path).

    Defaults: active project config (or the bundled confproject file) and the
    configured schema (or ``configproject.schema.json``). Returns
    ``{ok, project, schema, project_name, asset_types, presets, error}``.
    """
    from .config_store import get_active_project_config, portable_path

    project_raw = str(project or "").strip()
    schema_raw = str(schema or "").strip()
    schema_path = (_resolve_toolbox_path(schema_raw) if schema_raw
                   else configured_schema_path())
    result: dict[str, Any] = {
        "ok": False, "project": "", "schema": portable_path(str(schema_path)),
        "project_name": "", "asset_types": 0, "presets": 0, "error": "",
    }
    if project_raw:
        project_path = _resolve_toolbox_path(project_raw)
    else:
        active = get_active_project_config()
        if active:
            project_path = _resolve_toolbox_path(active)
        else:
            bundled = DEFAULT_SCHEMA_PATH.parent / "configproject.confproject.json"
            project_path = bundled
    result["project"] = portable_path(str(project_path))
    if not project_path.is_file():
        result["error"] = f"Projekt-Konfiguration nicht gefunden: {result['project']}"
        return result
    manager = ConfigManager(schema_path=schema_path)
    if manager.load(project_path):
        result.update(ok=True, project_name=manager.project_name(),
                      asset_types=len(manager.get_asset_types()),
                      presets=len(manager.get_presets()))
    else:
        result["error"] = manager.last_error or "Projekt-Konfiguration ungültig."
    return result

