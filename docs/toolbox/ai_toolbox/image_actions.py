"""Image-edit action presets (Higgsfield-style) — prompt templates.

Each action maps a slug to ``(label, template, default)``. ``template`` may
contain ``{prompt}`` (filled with the user's prompt or ``default``); actions
without the placeholder append the user's text as additional context.
Combined with the RGBA markup overlay for masked region edits.
"""

from __future__ import annotations

IMAGE_ACTIONS: dict[str, tuple[str, str, str]] = {
    "remove_object": (
        "Objekt entfernen",
        "Remove the marked/painted object completely and reconstruct the "
        "surrounding background naturally with seamless blending",
        "",
    ),
    "remove_people": (
        "Personen entfernen",
        "Remove all selected people from the image and rebuild the scene "
        "behind them naturally",
        "",
    ),
    "remove_text": (
        "Text/Logo entfernen",
        "Remove all text, logos and watermarks from the image and cleanly "
        "reconstruct the covered area",
        "",
    ),
    "replace_object": (
        "Bereich ersetzen",
        "Replace the marked area with: {prompt}. Match lighting, perspective, "
        "shadows and texture of the original scene",
        "a cinematic alternative element",
    ),
    "relight": (
        "Licht korrigieren (Relight)",
        "Relight the scene: {prompt}. Keep composition, geometry and identity "
        "unchanged",
        "dramatic cinematic lighting with warm key light",
    ),
    "background_replace": (
        "Hintergrund ersetzen",
        "Replace the background with: {prompt}. Keep the subject edges and "
        "lighting consistent",
        "a softly blurred cinema lobby at night",
    ),
    "extend": (
        "Bild erweitern (Outpaint)",
        "Outpaint and extend the image naturally: {prompt}. Continue textures, "
        "perspective and lighting seamlessly",
        "wider framing with more environment",
    ),
    "angles": (
        "Neuer Kamerawinkel",
        "Re-render the same subject from a different camera angle: {prompt}. "
        "Keep identity, style and lighting consistent",
        "three-quarter side view from a slightly lower angle",
    ),
    "enhance": (
        "Aufhübschen (Detail/Sharpness)",
        "Enhance the image: remove noise and artifacts, sharpen details and "
        "improve dynamic range while keeping the content unchanged",
        "",
    ),
}

_NONE_VALUES = {"", "-", "—", "none", "off", "keine aktion", "kein", "keine"}


def resolve_action(value: str | None) -> str | None:
    """Slug for a slug/label (None = unset, '' = unknown value)."""
    text = str(value or "").strip()
    if text.lower() in _NONE_VALUES:
        return None
    low = text.lower()
    if low in IMAGE_ACTIONS:
        return low
    for slug, (label, _template, _default) in IMAGE_ACTIONS.items():
        if label.lower() == low:
            return slug
    return ""


def apply_image_action(value: str | None, base_prompt: str = "") -> dict:
    """Compose ``base_prompt`` with an image action → {prompt, action, errors}."""
    base = str(base_prompt or "").strip()
    slug = resolve_action(value)
    if slug is None:
        return {"prompt": base, "action": None, "errors": []}
    if slug == "":
        return {"prompt": base, "action": None, "errors": [
            f"Unbekannte Bild-Aktion '{value}'. Verfügbar: "
            f"{', '.join(IMAGE_ACTIONS)}"]}
    _label, template, default = IMAGE_ACTIONS[slug]
    if "{prompt}" in template:
        composed = template.format(prompt=base or default)
    else:
        composed = template + (f". Additional context: {base}" if base else "")
    return {"prompt": composed, "action": slug, "errors": []}


def action_label(slug: str) -> str:
    entry = IMAGE_ACTIONS.get(slug)
    return entry[0] if entry else slug


def action_labels() -> list[str]:
    return [entry[0] for entry in IMAGE_ACTIONS.values()]


def list_actions() -> list[dict[str, str]]:
    return [{"slug": slug, "label": label}
            for slug, (label, _template, _default) in IMAGE_ACTIONS.items()]
