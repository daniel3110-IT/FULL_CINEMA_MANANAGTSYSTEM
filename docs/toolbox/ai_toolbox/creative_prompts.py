"""Compose user prompts with camera / effect / image-action presets.

Shared by the GUI (studio_request.py) and the CLI (cli_studio.py) — one code
path for prompt composition, unknown-preset errors and dry-run payloads.
"""

from __future__ import annotations

from pathlib import Path
from typing import Any

from .camera_presets import CAMERA_PRESETS, camera_label, camera_prompt, resolve_camera
from .effect_presets import EFFECT_PRESETS, effect_label, effect_prompt, resolve_effect
from .image_actions import IMAGE_ACTIONS, apply_image_action, resolve_action


def video_prompt_with_presets(base_prompt: str, camera: str | None = None,
                              effect: str | None = None) -> dict[str, Any]:
    """Append ``Camera movement: …`` / ``Visual effect: …`` to the prompt."""
    errors: list[str] = []
    parts = [str(base_prompt or "").strip()]
    camera_slug = resolve_camera(camera)
    effect_slug = resolve_effect(effect)
    if camera_slug == "":
        errors.append(f"Unbekanntes Kamera-Preset '{camera}'. Verfügbar: "
                      f"{', '.join(CAMERA_PRESETS)}")
    if effect_slug == "":
        errors.append(f"Unbekanntes Effekt-Preset '{effect}'. Verfügbar: "
                      f"{', '.join(EFFECT_PRESETS)}")
    if camera_slug:
        prompt = camera_prompt(camera_slug)
        if prompt:
            parts.append(f"Camera movement: {prompt}.")
    if effect_slug:
        prompt = effect_prompt(effect_slug)
        if prompt:
            parts.append(f"Visual effect: {prompt}.")
    return {
        "prompt": " ".join(p for p in parts if p),
        "camera": camera_slug or None,
        "effect": effect_slug or None,
        "camera_label": camera_label(camera_slug) if camera_slug else "",
        "effect_label": effect_label(effect_slug) if effect_slug else "",
        "errors": errors,
    }


def image_prompt_with_action(base_prompt: str,
                             action: str | None = None) -> dict[str, Any]:
    """Compose the prompt for an image-edit action (remove/relight/extend …)."""
    return apply_image_action(action, base_prompt)


def resolved_action(slug: str) -> str:
    """Label for an action slug ('' when unknown)."""
    for key, entry in IMAGE_ACTIONS.items():
        if key == slug:
            return entry[0]
    return ""


def validate_creative(action: str | None = None, camera: str | None = None,
                      effect: str | None = None) -> list[str]:
    """German error list for unknown preset names ([] = all valid)."""
    errors: list[str] = []
    if resolve_action(action) == "":
        errors.append(f"Unbekannte Bild-Aktion '{action}'. Verfügbar: "
                      f"{', '.join(IMAGE_ACTIONS)}")
    if resolve_camera(camera) == "":
        errors.append(f"Unbekanntes Kamera-Preset '{camera}'. Verfügbar: "
                      f"{', '.join(CAMERA_PRESETS)}")
    if resolve_effect(effect) == "":
        errors.append(f"Unbekanntes Effekt-Preset '{effect}'. Verfügbar: "
                      f"{', '.join(EFFECT_PRESETS)}")
    return errors


def filter_presets(kind: str = "all", query: str = "") -> list[dict[str, str]]:
    """Flat preset rows for GUI browser / CLI search.

    Row shape: ``{kind, slug, label, group, prompt}`` — ``kind`` is one of
    ``camera`` / ``effect`` / ``action``; ``query`` matches slug, label,
    group and prompt fragment (case-insensitive).
    """
    kind_low = (kind or "all").strip().lower()
    q = (query or "").strip().lower()
    rows: list[dict[str, str]] = []
    if kind_low in ("camera", "all"):
        for slug, (label, group, prompt) in CAMERA_PRESETS.items():
            rows.append({"kind": "camera", "slug": slug, "label": label,
                         "group": group, "prompt": prompt})
    if kind_low in ("effect", "all"):
        for slug, (label, prompt) in EFFECT_PRESETS.items():
            rows.append({"kind": "effect", "slug": slug, "label": label,
                         "group": "", "prompt": prompt})
    if kind_low in ("action", "all"):
        for slug, (label, template, _default) in IMAGE_ACTIONS.items():
            rows.append({"kind": "action", "slug": slug, "label": label,
                         "group": "", "prompt": template})
    if not q:
        return rows
    return [r for r in rows
            if q in r["slug"].lower() or q in r["label"].lower()
            or q in r["group"].lower() or q in r["prompt"].lower()]


def preview_text(req: dict[str, Any]) -> str:
    """Effective prompt + parameters as text (GUI twin of CLI ``--dry-run``)."""
    lines = [f"Medientyp: {req.get('media_type', '')}",
             f"Modell: {req.get('model') or '— (nicht gesetzt)'}"]
    if req.get("image_action"):
        lines.append(f"Bild-Aktion: {req['image_action']}")
    if req.get("camera"):
        lines.append(f"Kamera-Preset: {req['camera']}")
    if req.get("effect"):
        lines.append(f"Effekt-Preset: {req['effect']}")
    lines.extend(["", "Effektiver Prompt:", req.get("prompt") or "—", ""])
    if req.get("references"):
        lines.append("Referenzen: " + ", ".join(
            Path(str(r)).name for r in req["references"]))
    if req.get("reference_media"):
        lines.append("Quellmedien: " + ", ".join(
            Path(str(r)).name for r in req["reference_media"]))
    if req.get("media_type") in ("video", "video-edit"):
        lines.append(f"Auflösung: {req.get('resolution')} · Dauer: "
                     f"{req.get('duration')} · Audio: "
                     f"{'ja' if req.get('generate_audio') else 'nein'}")
    else:
        lines.append(f"Auflösung: {req.get('resolution')} · Varianten: "
                     f"{req.get('variants')} · Format: {req.get('output_format')}")
    if req.get("preset_errors"):
        lines.insert(0, "FEHLER: " + "; ".join(req["preset_errors"]) + "\n")
    return "\n".join(lines)


def plan_summary(req: dict[str, Any]) -> str:
    """Compact live plan for the left column (image + video, 2 lines).

    Line 1: planned kind, model, active presets/action and references;
    line 2: the effective prompt that will be sent.
    """
    flags: list[str] = []
    if req.get("image_action"):
        flags.append(f"Bild-Aktion={req['image_action']}")
    if req.get("camera"):
        flags.append(f"Kamera={req['camera']}")
    if req.get("effect"):
        flags.append(f"Effekt={req['effect']}")
    head = (f"Geplant: {req.get('media_type', '')} · Modell: "
            f"{req.get('model') or '— (nicht gesetzt)'}")
    if flags:
        head += " · " + " · ".join(flags)
    if req.get("reference_media"):
        head += " · Quelle: " + ", ".join(
            Path(str(r)).name for r in req["reference_media"])
    elif req.get("references"):
        head += " · Refs: " + ", ".join(
            Path(str(r)).name for r in req["references"])
    return head + "\n" + (req.get("prompt") or "—")
