"""Custom model definitions with capabilities (Rev. 116c).

Split out of ``config_store.py`` to keep that file under the 350-line cap
(AGENTS.md §2d). Non-secret data — persisted in config.json under
``custom_models``; API keys stay in the OS keyring.
"""

from __future__ import annotations

from typing import Any

from .config_store import load_config, save_config

CUSTOM_MODELS_KEY = "custom_models"


def get_custom_models() -> list[dict[str, Any]]:
    """Return user-defined models with capabilities ([] when none)."""
    raw = load_config().get(CUSTOM_MODELS_KEY)
    if not isinstance(raw, list):
        return []
    out: list[dict[str, Any]] = []
    for m in raw:
        if not isinstance(m, dict) or not str(m.get("id") or "").strip():
            continue
        out.append({
            "id": str(m["id"]).strip(),
            "label": str(m.get("label") or m["id"]).strip(),
            "provider": str(m.get("provider") or "auto").strip(),
            "capabilities": [str(c) for c in (m.get("capabilities") or [])
                             if isinstance(c, str)],
        })
    return out


def save_custom_models(models: list[dict[str, Any]]) -> None:
    """Persist custom model definitions (non-secret) to config.json."""
    validated: list[dict[str, Any]] = []
    for m in models:
        if not isinstance(m, dict) or not str(m.get("id") or "").strip():
            continue
        validated.append({
            "id": str(m["id"]).strip(),
            "label": str(m.get("label") or m["id"]).strip(),
            "provider": str(m.get("provider") or "auto").strip(),
            "capabilities": [str(c) for c in (m.get("capabilities") or [])
                             if isinstance(c, str)],
        })
    store = load_config()
    store[CUSTOM_MODELS_KEY] = validated
    save_config(store)


def add_custom_model(model_id: str, label: str = "", provider: str = "auto",
                     capabilities: list[str] | None = None) -> None:
    """Add or update a custom model definition (with capabilities)."""
    models = [m for m in get_custom_models() if m.get("id") != model_id]
    models.append({
        "id": str(model_id).strip(),
        "label": str(label or model_id).strip(),
        "provider": str(provider or "auto").strip(),
        "capabilities": list(capabilities or []),
    })
    save_custom_models(models)


def remove_custom_model(model_id: str) -> bool:
    """Remove a custom model definition; True when one was removed."""
    models = get_custom_models()
    kept = [m for m in models if m.get("id") != model_id]
    if len(kept) == len(models):
        return False
    save_custom_models(kept)
    return True
