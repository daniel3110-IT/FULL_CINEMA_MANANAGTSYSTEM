"""Multi-model slot configuration — configure 1 to 10 models simultaneously.

Each slot stores a non-secret model definition:

    {"slot": 1, "model_id": "fal-ai/flux/dev", "provider": "fal_ai",
     "enabled": true, "label": ""}

Slots 1–10 live in the non-secret ``config.json`` store (``model_slots`` key).
API keys remain in the OS keyring (``secrets.py``) and are looked up per
provider at generation time — the keyring fallback behaviour is unchanged.
"""

from __future__ import annotations

from typing import Any

from .config_store import load_config, save_config
from .validation import MAX_MODELS

MODEL_SLOTS_KEY = "model_slots"


def _empty_slot(index: int) -> dict[str, Any]:
    """Return a blank model-slot definition (1-based index)."""
    return {"slot": index, "model_id": "", "provider": "", "enabled": False,
            "label": ""}


def _normalize_slot(raw: Any, index: int) -> dict[str, Any]:
    """Coerce a raw dict into a complete slot definition."""
    if not isinstance(raw, dict):
        return _empty_slot(index)
    return {
        "slot": index,
        "model_id": str(raw.get("model_id") or "").strip(),
        "provider": str(raw.get("provider") or "").strip(),
        "enabled": bool(raw.get("enabled", False)),
        "label": str(raw.get("label") or "").strip(),
    }


def get_model_slots() -> list[dict[str, Any]]:
    """Return the configured model slots (always MAX_MODELS entries)."""
    raw = load_config().get(MODEL_SLOTS_KEY)
    items = raw if isinstance(raw, list) else []
    slots: list[dict[str, Any]] = []
    for i in range(1, MAX_MODELS + 1):
        match = next(
            (s for s in items if isinstance(s, dict) and s.get("slot") == i),
            None)
        slots.append(_normalize_slot(match, i))
    return slots


def save_model_slots(slots: list[dict[str, Any]]) -> None:
    """Persist up to MAX_MODELS model slots (extra entries are dropped)."""
    normalized: list[dict[str, Any]] = []
    for i, raw in enumerate(slots[:MAX_MODELS], start=1):
        slot = _normalize_slot(raw, i)
        slot["slot"] = i
        normalized.append(slot)
    store = load_config()
    store[MODEL_SLOTS_KEY] = normalized
    save_config(store)


def set_model_slot(index: int, *, model_id: str = "", provider: str = "",
                   enabled: bool = True, label: str = "") -> bool:
    """Update ONE slot (1-based index). False when index is out of range."""
    if not 1 <= int(index) <= MAX_MODELS:
        return False
    slots = get_model_slots()
    slots[int(index) - 1] = _normalize_slot(
        {"model_id": model_id, "provider": provider, "enabled": enabled,
         "label": label}, int(index))
    save_model_slots(slots)
    return True


def clear_model_slot(index: int) -> bool:
    """Reset ONE slot to the empty definition."""
    if not 1 <= int(index) <= MAX_MODELS:
        return False
    slots = get_model_slots()
    slots[int(index) - 1] = _empty_slot(int(index))
    save_model_slots(slots)
    return True


def enabled_model_slots() -> list[dict[str, Any]]:
    """Return only enabled slots that carry a model id."""
    return [s for s in get_model_slots()
            if s["enabled"] and s["model_id"]]


def model_ids_for_slots(slots: list[dict[str, Any]]) -> list[str]:
    """Extract the model ids from slots ('' entries dropped)."""
    return [s["model_id"] for s in slots if str(s.get("model_id") or "").strip()]


def provider_for_model(slots: list[dict[str, Any]],
                       model_id: str) -> str:
    """Look up the provider mapped to ``model_id`` ('' when unknown)."""
    for s in slots:
        if s.get("model_id") == model_id and s.get("provider"):
            return str(s["provider"])
    return ""
