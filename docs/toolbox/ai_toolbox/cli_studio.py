"""Studio CLI adapter: routes new ``generate`` flags to the OpenRouter engine.

Legacy invocations (``--preset``/``--formats``/``--reference`` only) stay on the
existing ``generator.py`` pipeline — ``wants_studio`` only flips when a studio
type or one of the new flags is present.
"""

from __future__ import annotations

import json
from pathlib import Path
from typing import Any

from .budget_guard import estimate_request_cost  # noqa: F401  (re-export for callers)
from .creative_prompts import image_prompt_with_action, video_prompt_with_presets
from .media_utils import import_to_cinema_pool
from .openrouter_client import generate_images, generate_video

STUDIO_TYPES = ("image-edit", "video", "video-edit")
STUDIO_FLAGS = ("ref", "edit", "markup", "action", "camera", "effect",
                "aspect_ratio", "resolution", "format",
                "compression", "seed", "first_frame", "last_frame",
                "ref_media", "duration", "no_audio", "import_pool", "dry_run")
VIDEO_EXT = (".mp4", ".mov", ".webm", ".mkv")
# No built-in default models (Rev. 118): the operator enters the model id
# manually via --model / the GUI "Modelle" tab. Missing model → pre-flight error.


def wants_studio(ns: Any) -> bool:
    """True when the generate invocation targets the new studio pipeline."""
    if getattr(ns, "media_type", "image") in STUDIO_TYPES:
        return True
    if int(getattr(ns, "variants", 1) or 1) > 1:
        return True
    for name in STUDIO_FLAGS:
        value = getattr(ns, name, None)
        if isinstance(value, bool):
            if value:
                return True
        elif isinstance(value, (list, tuple)):
            if value:
                return True
        elif value not in (None, ""):
            return True
    return False


def _pool_category(media_type: str, explicit: str) -> str:
    if explicit:
        return explicit
    return "trailer" if media_type in ("video", "video-edit") else "poster"


def _import_pool(result: dict[str, Any], ns: Any,
                 media_type: str) -> dict[str, Any]:
    """Copy generated files into ``app/media/...`` (cinema media pool)."""
    imported: list[str] = []
    category = _pool_category(media_type,
                              getattr(ns, "pool_category", "") or "")
    for item in result.get("files") or []:
        try:
            imported.append(str(import_to_cinema_pool(Path(item), category)))
        except OSError:
            continue
    if imported:
        result["cinema_pool"] = imported
    return result


def _normalise_format(value: str) -> str:
    fmt = str(value or "png").lower().strip()
    return "jpeg" if fmt == "jpg" else fmt


def run_studio(ns: Any) -> int:
    """Execute a studio-style ``generate`` invocation; returns the exit code."""
    media_type = str(getattr(ns, "media_type", "image") or "image")
    edit_path = str(getattr(ns, "edit", "") or "").strip()
    if edit_path:
        # CLI twin of the preview buttons "Bild/Video bearbeiten".
        media_type = ("video-edit" if Path(edit_path).suffix.lower() in VIDEO_EXT
                      else "image-edit")
    prompt = ns.prompt
    action = str(getattr(ns, "action", "") or "").strip()
    camera = str(getattr(ns, "camera", "") or "").strip()
    effect = str(getattr(ns, "effect", "") or "").strip()
    if action:
        composed = image_prompt_with_action(prompt, action)
        if composed["errors"]:
            print(json.dumps({"ok": False, "error": "; ".join(composed["errors"])},
                             indent=2, ensure_ascii=False))
            return 1
        prompt = composed["prompt"]
        media_type = "image-edit"
        ref_inputs = (list(getattr(ns, "ref", None) or [])
                      + list(getattr(ns, "reference", None) or []))
        if edit_path:
            ref_inputs.append(edit_path)
        if not ref_inputs:
            print(json.dumps({"ok": False, "error": (
                f"Bild-Aktion '{action}' benötigt eine Referenzdatei "
                "(--ref <datei>).")}, indent=2, ensure_ascii=False))
            return 1
    if camera or effect:
        composed = video_prompt_with_presets(prompt, camera, effect)
        if composed["errors"]:
            print(json.dumps({"ok": False, "error": "; ".join(composed["errors"])},
                             indent=2, ensure_ascii=False))
            return 1
        prompt = composed["prompt"]
        if media_type not in ("video", "video-edit"):
            media_type = "video"
    model = str(getattr(ns, "model", "") or "").strip()
    dry_run = bool(getattr(ns, "dry_run", False))
    if media_type in ("image", "image-edit"):
        fmt = _normalise_format(getattr(ns, "format", "") or "png")
        refs = list(getattr(ns, "ref", None) or []) + list(getattr(ns, "reference", None) or [])
        if edit_path and edit_path not in refs:
            refs.insert(0, edit_path)
        result = generate_images(
            model=model, prompt=prompt,
            aspect_ratio=getattr(ns, "aspect_ratio", "") or None,
            resolution=getattr(ns, "resolution", "") or None,
            output_format=fmt,
            variants=int(getattr(ns, "variants", 1) or 1),
            output_compression=getattr(ns, "compression", None),
            seed=getattr(ns, "seed", None),
            references=refs or None,
            markup=getattr(ns, "markup", "") or None,
            dry_run=dry_run)
    else:
        generate_audio = not bool(getattr(ns, "no_audio", False))
        ref_media = list(getattr(ns, "ref_media", None) or [])
        if edit_path and edit_path not in ref_media:
            ref_media.insert(0, edit_path)
        result = generate_video(
            model=model, prompt=prompt,
            resolution=getattr(ns, "resolution", "") or None,
            aspect_ratio=getattr(ns, "aspect_ratio", "") or None,
            generate_audio=generate_audio,
            duration=getattr(ns, "duration", None),
            first_frame=getattr(ns, "first_frame", "") or None,
            last_frame=getattr(ns, "last_frame", "") or None,
            reference_media=ref_media or None,
            kind=media_type, dry_run=dry_run)
    if result.get("ok") and not dry_run and getattr(ns, "import_pool", False):
        result = _import_pool(result, ns, media_type)
    print(json.dumps(result, indent=2, ensure_ascii=False))
    return 0 if result.get("ok") else 1
