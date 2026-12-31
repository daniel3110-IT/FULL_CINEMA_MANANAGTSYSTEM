"""Request collection for the studio UI (tk state vars -> API parameters)."""

from __future__ import annotations

from typing import Any

from ..creative_prompts import image_prompt_with_action, video_prompt_with_presets
from .tabs_base import MEDIA_LABEL_TO_TYPE, ensure_var


def prompt_tokens(prompt: str) -> int:
    """Rough token estimate used by the footer and prompt counter."""
    return len(prompt.split()) if prompt else 0


def collect_request(state: dict[str, Any], prompt: str, *,
                    markup_path: str | None = None,
                    has_refs: bool = False) -> dict[str, Any]:
    """Build the studio request dict from the shared UI state."""
    media_type = MEDIA_LABEL_TO_TYPE.get(
        ensure_var(state, "v_media_type", default="Image").get(), "image")
    is_video = media_type in ("video", "video-edit")
    req: dict[str, Any] = {
        "media_type": media_type,
        "prompt": prompt,
        "model": ensure_var(state, "v_model").get().strip(),
        "aspect_ratio": ensure_var(state, "v_aspect_ratio", default="2:3").get(),
    }
    if is_video:
        req["resolution"] = ensure_var(state, "v_video_res", default="1080p").get()
        req["generate_audio"] = bool(
            ensure_var(state, "v_generate_audio", "bool", True).get())
        auto = bool(ensure_var(state, "v_auto_duration", "bool", False).get())
        req["duration"] = -1 if auto else int(
            float(ensure_var(state, "v_duration", "dbl", 8.0).get()))
        req["first_frame"] = state.get("first_frame") or None
        req["last_frame"] = state.get("last_frame") or None
        req["reference_media"] = list(state.get("ref_media") or []) or None
    else:
        req["resolution"] = ensure_var(state, "v_resolution", default="2K").get()
        req["variants"] = int(ensure_var(state, "v_variants", default="1").get() or 1)
        fmt = ensure_var(state, "v_output_format", default="png").get()
        req["output_format"] = fmt
        req["output_compression"] = (
            int(float(ensure_var(state, "v_compression", "dbl", 80).get()))
            if fmt in ("webp", "jpeg") else None)
        seed_text = ensure_var(state, "v_seed").get().strip()
        req["seed"] = int(seed_text) if seed_text.isdigit() else None
        req["references"] = list(state.get("refs") or []) or None
        req["markup"] = markup_path if has_refs else None
    if is_video:
        composed = video_prompt_with_presets(
            req["prompt"],
            ensure_var(state, "v_camera", default="Kein Preset").get(),
            ensure_var(state, "v_effect", default="Kein Preset").get())
        req["prompt"] = composed["prompt"]
        if composed.get("camera"):
            req["camera"] = composed["camera"]
        if composed.get("effect"):
            req["effect"] = composed["effect"]
        if composed["errors"]:
            req["preset_errors"] = composed["errors"]
    else:
        composed_img = image_prompt_with_action(
            req["prompt"],
            ensure_var(state, "v_image_action", default="Keine Aktion").get())
        req["prompt"] = composed_img["prompt"]
        if composed_img.get("action"):
            req["image_action"] = composed_img["action"]
            req["media_type"] = "image-edit"
        if composed_img["errors"]:
            req["preset_errors"] = composed_img["errors"]
    return req


def estimate_text(req: dict[str, Any], estimate: float) -> str:
    """Footer line: variant/video detail + USD estimate + prompt tokens."""
    tokens = prompt_tokens(req["prompt"])
    if req["media_type"] in ("video", "video-edit"):
        detail = f"1 video • {req.get('resolution', '')}"
    else:
        detail = f"{req.get('variants', 1)} variant(s)"
    text = f"Estimate: {detail} • ~${estimate:.4f} • prompt ~ {tokens} tokens"
    return text
