"""Non-secret configuration store for the AI Toolbox — the Toolbox-Config.

Stores ONLY non-secret data (custom providers, budget, active provider, output
dir, active project files). API keys NEVER live here — OS keyring only
(``secrets.py``). Paths inside the toolbox folder are stored RELATIVE to
``APP_DIR`` (e.g. ``config/configproject.confproject.json``) — no
machine-specific /home paths, identical in dev/test/prod.

Config file resolution order (``config_path()``):
  1. project-local ``config/config.json`` (all JSONs live in ``config/``)
  2. ``CINEHAUS_TOOLBOX_CONFIG_DIR`` env override → <dir>/config.json
  3. OS user config dir: $XDG_CONFIG_HOME/cinehaus-ai-toolbox/config.json
     (macOS: ~/Library/Application Support/…, Windows: %APPDATA%/…)
"""
from __future__ import annotations

import copy
import json
import os
import stat
import sys
import tempfile
import time
from pathlib import Path
from typing import Any

APP_DIRNAME = "cinehaus-ai-toolbox"
APP_DIR: Path = Path(__file__).resolve().parent
PROJECT_CONFIG_PATH: Path = APP_DIR / "config" / "config.json"

_EMPTY: dict[str, Any] = {
    "custom_providers": {},
    "budget": {"daily": {}, "monthly": {}},
    "providers_disabled": [],
    "active_provider": "",
    "output_dir": "",
    "active_project_config": "",
    "project_schema": "",
    "defaults": {},
    "updated_at": "",
}


def config_dir() -> Path:
    """OS-standard per-user config directory (override: CINEHAUS_TOOLBOX_CONFIG_DIR)."""
    override = os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR", "").strip()
    if override:
        return Path(override)
    home = Path(os.environ.get("HOME") or os.path.expanduser("~"))
    if sys.platform == "win32":
        return Path(os.environ.get("APPDATA") or str(home)) / APP_DIRNAME
    if sys.platform == "darwin":
        return home / "Library" / "Application Support" / APP_DIRNAME
    xdg = os.environ.get("XDG_CONFIG_HOME") or str(home / ".config")
    return Path(xdg) / APP_DIRNAME


def config_path() -> Path:
    """Path of the Toolbox-Config JSON.

    Preference: env override → project-local config.json (own Toolbox-Config
    file in docs/toolbox/ai_toolbox/config/) → OS user config dir.
    """
    override = os.environ.get("CINEHAUS_TOOLBOX_CONFIG_DIR", "").strip()
    if override:
        return Path(override) / "config.json"
    if PROJECT_CONFIG_PATH.is_file():
        return PROJECT_CONFIG_PATH
    return config_dir() / "config.json"


def _empty() -> dict[str, Any]:
    return copy.deepcopy(_EMPTY)


def load_config() -> dict[str, Any]:
    """Return the parsed config store. Missing/corrupt file → empty store."""
    path = config_path()
    if not path.is_file():
        return _empty()
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
        if not isinstance(data, dict):
            return _empty()
        for key, default in _EMPTY.items():
            data.setdefault(key, copy.deepcopy(default))
        return data
    except (OSError, ValueError):
        return _empty()


def save_config(data: dict[str, Any]) -> None:
    """Atomic write of the config store with 0600 permissions."""
    data = dict(data)
    data["updated_at"] = time.strftime("%Y-%m-%dT%H:%M:%S")
    path = config_path()
    path.parent.mkdir(parents=True, exist_ok=True)
    fd, tmp_name = tempfile.mkstemp(dir=str(path.parent), prefix=".config-", suffix=".tmp")
    try:
        with os.fdopen(fd, "w", encoding="utf-8") as fh:
            json.dump(data, fh, indent=2, ensure_ascii=False)
        if os.name == "posix":
            os.chmod(tmp_name, stat.S_IRUSR | stat.S_IWUSR)  # 0600
        os.replace(tmp_name, path)
    except BaseException:
        try:
            os.unlink(tmp_name)
        except OSError:
            pass
        raise


# --- custom providers -------------------------------------------------------

def get_custom_providers() -> dict[str, dict[str, Any]]:
    """Return the operator-defined custom provider definitions."""
    return dict(load_config().get("custom_providers", {}))


def add_custom_provider(name: str, endpoint: str, models: list[str], *,
                        auth_header_key: str = "Authorization",
                        auth_header_format: str = "Bearer {}",
                        media_types: list[str] | None = None) -> None:
    """Store a custom provider (OpenAI-compatible / local ComfyUI / Ollama)."""
    store = load_config()
    store.setdefault("custom_providers", {})[name] = {
        "label": name,
        "endpoint": endpoint,
        "models": list(models),
        "default_model": models[0] if models else "",
        "auth_header_key": auth_header_key,
        "auth_header_format": auth_header_format,
        "category": "custom",
        "media_types": list(media_types or ["image"]),
    }
    save_config(store)


def remove_custom_provider(name: str) -> None:
    """Remove a custom provider definition if present."""
    store = load_config()
    if name in store.get("custom_providers", {}):
        del store["custom_providers"][name]
        save_config(store)


# --- provider enable/disable ------------------------------------------------

def get_disabled_providers() -> list[str]:
    """Provider ids the operator has disabled."""
    return list(load_config().get("providers_disabled", []))


def set_provider_enabled(provider_id: str, enabled: bool) -> None:
    """Enable or disable a provider without deleting its definition."""
    store = load_config()
    disabled = list(store.get("providers_disabled", []))
    if enabled and provider_id in disabled:
        disabled.remove(provider_id)
    elif not enabled and provider_id not in disabled:
        disabled.append(provider_id)
    store["providers_disabled"] = disabled
    save_config(store)


def is_provider_enabled(provider_id: str) -> bool:
    """True unless the operator explicitly disabled the provider."""
    return provider_id not in get_disabled_providers()


# --- budget caps ------------------------------------------------------------

def get_budget_caps() -> dict[str, dict[str, float]]:
    """Return stored daily/monthly budget caps per provider."""
    caps = load_config().get("budget", {})
    return {"daily": dict(caps.get("daily", {})), "monthly": dict(caps.get("monthly", {}))}


def set_budget_cap(period: str, provider: str, amount: float) -> None:
    """Set a daily/monthly cap for ``provider``."""
    if period not in ("daily", "monthly"):
        raise ValueError("period must be 'daily' or 'monthly'")
    store = load_config()
    store.setdefault("budget", {}).setdefault(period, {})[provider] = float(amount)
    save_config(store)


def get_budget_total() -> float:
    """Optional overall budget for generation (USD; 0.0 = not set → unlimited)."""
    budget = load_config().get("budget", {})
    try:
        return max(0.0, float((budget or {}).get("total", 0) or 0))
    except (TypeError, ValueError, AttributeError):
        return 0.0


def set_budget_total(amount: float | None) -> None:
    """Persist (or clear with None/0) the optional overall generation budget."""
    store = load_config()
    budget = store.get("budget") if isinstance(store.get("budget"), dict) else {}
    budget.setdefault("daily", {})
    budget.setdefault("monthly", {})
    try:
        value = round(float(amount or 0), 2)
    except (TypeError, ValueError):
        value = 0.0
    if value > 0:
        budget["total"] = value
    else:
        budget.pop("total", None)
    store["budget"] = budget
    save_config(store)


# --- active generation provider ----------------------------------------------

def get_active_provider() -> str:
    """Provider id selected in Config -> Providers & Keys ('' → not set)."""
    return str(load_config().get("active_provider", "") or "")


def set_active_provider(provider_id: str) -> None:
    """Persist the active provider chosen via the Config dropdown."""
    store = load_config()
    store["active_provider"] = str(provider_id or "")
    save_config(store)


# --- defaults ----------------------------------------------------------------

def get_output_dir() -> str:
    """Configured default output directory ('' → toolbox default output dir)."""
    return _resolved_value(str(load_config().get("output_dir", "") or ""))


def set_output_dir(path: str) -> None:
    """Persist the default output directory (relative to the app dir when inside)."""
    store = load_config()
    store["output_dir"] = _portable_value(str(path or ""))
    save_config(store)


def _portable_value(value: str) -> str:
    """Store paths inside the toolbox folder relative (dev/test/prod-safe);
    paths outside stay absolute, relative input is kept as-is."""
    if not value:
        return ""
    p = Path(value).expanduser()
    if not p.is_absolute():
        return str(p)
    try:
        return str(p.resolve().relative_to(APP_DIR.resolve()))
    except (ValueError, OSError):
        return str(p)


def portable_path(value: str) -> str:
    """Display/storage form of a path: relative to the app dir when inside."""
    return _portable_value(str(value or ""))


def _resolved_value(value: str) -> str:
    """Resolve a stored config path (relative → relative to the app folder)."""
    if not value:
        return ""
    p = Path(value).expanduser()
    if not p.is_absolute():
        p = APP_DIR / p
    return str(p.resolve())


def get_defaults() -> dict[str, Any]:
    """Optional fixed generation defaults (Config -> Defaults), {} when unset."""
    defaults = load_config().get("defaults")
    return dict(defaults) if isinstance(defaults, dict) else {}


def get_default_batch_count() -> int:
    """Fixed variants-per-generation from config (0 = not set → Advanced value)."""
    try:
        count = int(get_defaults().get("batch_count") or 0)
    except (TypeError, ValueError):
        return 0
    return count if 1 <= count <= 4 else 0


def set_default_batch_count(count: int | None) -> None:
    """Persist (or clear with None/0) the fixed variants-per-generation default."""
    store = load_config()
    defaults = store.get("defaults") if isinstance(store.get("defaults"), dict) else {}
    try:
        value = int(count or 0)
    except (TypeError, ValueError):
        value = 0
    if 1 <= value <= 4:
        defaults["batch_count"] = value
    else:
        defaults.pop("batch_count", None)
    store["defaults"] = defaults
    save_config(store)


def get_active_project_config() -> str:
    """Path of the active combined project config ('' → none). Honours legacy
    presets/requirements keys and old config/-relative names."""
    cfg = load_config()
    value = str(cfg.get("active_project_config", "") or "").strip()
    if not value:
        value = str(cfg.get("active_project_presets", "") or cfg.get("active_project_requirements", "") or "")
    if not value:
        return ""
    resolved = _resolved_value(value)
    if not Path(resolved).is_file():
        # Legacy configs stored names relative to the config/ folder itself.
        legacy = config_path().parent / value
        if legacy.is_file():
            return str(legacy.resolve())
    return resolved


def set_active_project_config(path: str) -> None:
    """Persist the active project config path (portable, relative — e.g.
    ``config/configproject.confproject.json``). '' = unload; legacy keys are
    dropped so the config carries exactly ONE project config entry."""
    store = load_config()
    store["active_project_config"] = _portable_value(str(path or ""))
    store.pop("active_project_presets", None)
    store.pop("active_project_requirements", None)
    save_config(store)


def get_active_project_presets() -> str:
    """Path of the active project config supplying presets (combined file)."""
    return get_active_project_config()


def set_active_project_presets(path: str) -> None:
    """Persist the active project config (single combined file, one config key)."""
    set_active_project_config(path)


def get_active_project_requirements() -> str:
    """Path of the active project config supplying requirements (combined file)."""
    return get_active_project_config()


def set_active_project_requirements(path: str) -> None:
    """Persist the active project config (single combined file, one config key)."""
    set_active_project_config(path)
