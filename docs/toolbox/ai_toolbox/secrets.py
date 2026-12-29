"""Secure manual API-key store (``.secrets.json``, mode 0600).

Security-first: this module NEVER reads any parent ``.env`` or external
credential store. The operator enters keys manually through the Config
Settings Popup (``config_ui.py``). All writes are atomic (tempfile → rename)
and permissions are forced to owner read/write only (0600).
"""

from __future__ import annotations

import json
import os
import stat
import tempfile
import time
from pathlib import Path
from typing import Any

SECRETS_PATH: Path = Path(__file__).resolve().parent / ".secrets.json"

_EMPTY: dict[str, Any] = {
    "api_keys": {},
    "custom_providers": {},
    "budget": {"daily": {}, "monthly": {}},
    "updated_at": "",
}


def _empty_store() -> dict[str, Any]:
    import copy

    return copy.deepcopy(_EMPTY)


def load_secrets() -> dict[str, Any]:
    """Return the parsed secrets store. Missing/corrupt file → empty store."""
    if not SECRETS_PATH.is_file():
        return _empty_store()
    try:
        with SECRETS_PATH.open("r", encoding="utf-8") as fh:
            data = json.load(fh)
        if not isinstance(data, dict):
            return _empty_store()
        for key, default in _EMPTY.items():
            data.setdefault(key, _empty_store()[key])
        return data
    except (OSError, ValueError):
        return _empty_store()


def save_secrets(data: dict[str, Any]) -> None:
    """Atomic write of the secrets store with 0600 permissions."""
    data = dict(data)
    data["updated_at"] = time.strftime("%Y-%m-%dT%H:%M:%S")
    SECRETS_PATH.parent.mkdir(parents=True, exist_ok=True)
    fd, tmp_name = tempfile.mkstemp(
        dir=str(SECRETS_PATH.parent), prefix=".secrets-", suffix=".tmp"
    )
    try:
        with os.fdopen(fd, "w", encoding="utf-8") as fh:
            json.dump(data, fh, indent=2, ensure_ascii=False)
        os.chmod(tmp_name, stat.S_IRUSR | stat.S_IWUSR)  # 0600
        os.replace(tmp_name, SECRETS_PATH)
    except BaseException:
        try:
            os.unlink(tmp_name)
        except OSError:
            pass
        raise


def get_api_key(provider: str) -> str | None:
    """Return the raw API key for ``provider`` or None when not configured."""
    keys = load_secrets().get("api_keys", {})
    val = keys.get(provider)
    return str(val) if val else None


def set_api_key(provider: str, key: str) -> None:
    """Store/overwrite the API key for ``provider``."""
    store = load_secrets()
    store.setdefault("api_keys", {})[provider] = key
    save_secrets(store)


def remove_api_key(provider: str) -> None:
    """Delete the API key for ``provider`` if present."""
    store = load_secrets()
    if provider in store.get("api_keys", {}):
        del store["api_keys"][provider]
        save_secrets(store)


def mask_key(key: str | None) -> str:
    """Mask a secret for display: shows only the first/last characters."""
    if not key:
        return "(not configured)"
    if len(key) <= 6:
        return (key[:1] + "…") if key else ""
    return f"{key[:3]}…{key[-3:]}"


def is_configured(provider: str) -> bool:
    """True when an API key exists for ``provider`` (value never revealed)."""
    return bool(get_api_key(provider))


def list_provider_status() -> dict[str, bool]:
    """Map every provider that has a key → True (configured) or False."""
    keys = load_secrets().get("api_keys", {})
    return {name: bool(val) for name, val in keys.items()}


def get_custom_providers() -> dict[str, dict[str, Any]]:
    """Return the operator-defined custom provider definitions."""
    return dict(load_secrets().get("custom_providers", {}))


def add_custom_provider(name: str, endpoint: str, models: list[str], *,
                        auth_header_key: str = "Authorization",
                        auth_header_format: str = "Bearer {}") -> None:
    """Store a custom provider (OpenAI-compatible / local ComfyUI / Ollama)."""
    store = load_secrets()
    store.setdefault("custom_providers", {})[name] = {
        "label": name,
        "endpoint": endpoint,
        "models": list(models),
        "default_model": models[0] if models else "",
        "auth_header_key": auth_header_key,
        "auth_header_format": auth_header_format,
        "category": "custom",
    }
    save_secrets(store)


def remove_custom_provider(name: str) -> None:
    """Remove a custom provider definition if present."""
    store = load_secrets()
    if name in store.get("custom_providers", {}):
        del store["custom_providers"][name]
        save_secrets(store)


def get_budget_caps() -> dict[str, dict[str, float]]:
    """Return stored daily/monthly budget caps per provider."""
    caps = load_secrets().get("budget", {})
    return {"daily": dict(caps.get("daily", {})), "monthly": dict(caps.get("monthly", {}))}


def set_budget_cap(period: str, provider: str, amount: float) -> None:
    """Set a daily/monthly cap for ``provider``."""
    if period not in ("daily", "monthly"):
        raise ValueError("period must be 'daily' or 'monthly'")
    store = load_secrets()
    store.setdefault("budget", {}).setdefault(period, {})[provider] = float(amount)
    save_secrets(store)
