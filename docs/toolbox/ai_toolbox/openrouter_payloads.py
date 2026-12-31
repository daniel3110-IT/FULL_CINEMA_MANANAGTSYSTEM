"""Pure payload builders + pre-flight validation for the OpenRouter studio API.

No network access here — every function is deterministic and unit-testable.
OpenRouter media endpoints (Rev. 118):
    POST /api/v1/images  (text-to-image & multi-reference markup editing)
    POST /api/v1/videos  (text/frame/reference video + asynchronous polling)
"""

from __future__ import annotations

from pathlib import Path
from typing import Any

from .media_utils import encode_to_data_uri

IMAGE_ASPECTS = ("1:1", "2:3", "3:2", "16:9", "9:16", "21:9")
IMAGE_RESOLUTIONS = ("1K", "2K", "4K")
VIDEO_RESOLUTIONS = ("480p", "720p", "1080p")
IMAGE_FORMATS = ("png", "webp", "jpeg")
MAX_REFERENCES = 10
VIDEO_MIN_SECONDS = 2
VIDEO_MAX_SECONDS = 30


def _ref_url(ref: str | Path, dry_run: bool) -> str:
    text = str(ref)
    if dry_run and not text.lower().startswith(("http://", "https://", "data:")):
        if not Path(text).is_file():
            return f"dry-run://{text}"
    return encode_to_data_uri(text)


def _image_block(ref: str | Path, dry_run: bool) -> dict[str, Any]:
    return {"type": "image_url", "image_url": {"url": _ref_url(ref, dry_run)}}


def build_image_payload(*, model: str, prompt: str, aspect_ratio: str | None = None,
                        resolution: str | None = None, output_format: str = "png",
                        variants: int = 1, output_compression: int | None = None,
                        seed: int | None = None,
                        reference_images: list[str] | None = None,
                        markup_overlay: str | None = None,
                        dry_run: bool = False) -> dict[str, Any]:
    """Build the POST /api/v1/images payload (text-to-image & image-edit)."""
    payload: dict[str, Any] = {
        "model": model,
        "prompt": prompt,
        "output_format": output_format or "png",
        "n": max(1, min(4, int(variants or 1))),
    }
    if aspect_ratio:
        payload["aspect_ratio"] = aspect_ratio
    if resolution:
        payload["resolution"] = resolution
    fmt = str(output_format or "").lower()
    if output_compression is not None and fmt in ("jpeg", "webp"):
        payload["output_compression"] = max(0, min(100, int(output_compression)))
    if seed is not None:
        payload["seed"] = int(seed)
    refs = [r for r in (reference_images or []) if str(r).strip()]
    if refs:
        payload["input_references"] = [_image_block(r, dry_run) for r in refs]
    if markup_overlay:
        payload["markup"] = _image_block(markup_overlay, dry_run)
    return payload


def build_video_payload(*, model: str, prompt: str,
                        resolution: str | None = None,
                        aspect_ratio: str | None = None,
                        generate_audio: bool | None = None,
                        duration: int | None = None,
                        first_frame: str | None = None,
                        last_frame: str | None = None,
                        reference_media: list[str] | None = None,
                        dry_run: bool = False) -> dict[str, Any]:
    """Build the POST /api/v1/videos payload (video gen & video-to-video)."""
    payload: dict[str, Any] = {"model": model, "prompt": prompt}
    if resolution:
        payload["resolution"] = resolution
    if aspect_ratio:
        payload["aspect_ratio"] = aspect_ratio
    if generate_audio is not None:
        payload["generate_audio"] = bool(generate_audio)
    if duration is not None:
        payload["duration"] = int(duration)
    frames: list[dict[str, Any]] = []
    if first_frame:
        block = _image_block(first_frame, dry_run)
        block["frame_type"] = "first_frame"
        frames.append(block)
    if last_frame:
        block = _image_block(last_frame, dry_run)
        block["frame_type"] = "last_frame"
        frames.append(block)
    if frames:
        payload["frame_images"] = frames
    refs = [r for r in (reference_media or []) if str(r).strip()]
    if refs:
        payload["input_references"] = [_image_block(r, dry_run) for r in refs]
    return payload


def validate_request(kind: str, *, model: str = "", resolution: str | None = None,
                     aspect_ratio: str | None = None, duration: int | None = None,
                     references: int = 0,
                     catalog: dict[str, dict[str, Any]] | None = None) -> list[str]:
    """Return German pre-flight error messages (empty list = request is valid)."""
    errors: list[str] = []
    kind = (kind or "").lower()
    is_video = kind in ("video", "video-edit")
    if references > MAX_REFERENCES:
        errors.append(f"Maximal {MAX_REFERENCES} Referenzdateien erlaubt "
                      f"(angefragt: {references}).")
    if resolution:
        allowed = VIDEO_RESOLUTIONS if is_video else IMAGE_RESOLUTIONS
        if resolution not in allowed:
            errors.append(
                f"Auflösung '{resolution}' wird nicht unterstützt — erlaubt: "
                f"{', '.join(allowed)}.")
    if aspect_ratio and aspect_ratio not in IMAGE_ASPECTS:
        errors.append(f"Seitenverhältnis '{aspect_ratio}' ungültig — erlaubt: "
                      f"{', '.join(IMAGE_ASPECTS)}.")
    if duration is not None:
        if kind not in ("video", "video-edit"):
            errors.append("Dauer (--duration) ist nur für Video-Anfragen zulässig.")
        elif duration == -1 and kind != "video-edit":
            errors.append("Auto-Länge (-1) ist nur für Videobearbeitung "
                          "(video-edit) zulässig.")
        elif duration != -1 and not (VIDEO_MIN_SECONDS <= duration <= VIDEO_MAX_SECONDS):
            errors.append(
                f"Dauer muss zwischen {VIDEO_MIN_SECONDS} und {VIDEO_MAX_SECONDS} "
                "Sekunden liegen oder -1 (Auto-Länge wie Quellvideo) sein.")
    if kind == "image-edit" and references == 0:
        errors.append("Bildbearbeitung benötigt mindestens eine Referenzdatei (--ref).")
    if kind == "video-edit" and references == 0:
        errors.append("Videobearbeitung benötigt ein Quellvideo (--ref-media).")
    errors.extend(_catalog_errors(model, resolution, aspect_ratio, duration, catalog))
    return errors


def _catalog_errors(model: str, resolution: str | None, aspect_ratio: str | None,
                    duration: int | None,
                    catalog: dict[str, dict[str, Any]] | None) -> list[str]:
    if not model or not catalog:
        return []
    meta = catalog.get(model)
    if not meta:
        return []
    errors: list[str] = []
    res_list = meta.get("supported_resolutions") or []
    if resolution and res_list and resolution not in res_list:
        errors.append(f"Modell '{model}' unterstützt Auflösung '{resolution}' nicht "
                      f"(erlaubt: {', '.join(map(str, res_list))}).")
    ar_list = meta.get("supported_aspect_ratios") or []
    if aspect_ratio and ar_list and aspect_ratio not in ar_list:
        errors.append(f"Modell '{model}' unterstützt Seitenverhältnis '{aspect_ratio}' "
                      f"nicht (erlaubt: {', '.join(map(str, ar_list))}).")
    dur_list = meta.get("supported_durations") or []
    if duration is not None and dur_list and duration not in dur_list and duration != -1:
        errors.append(f"Modell '{model}' unterstützt Dauer {duration}s nicht "
                      f"(erlaubt: {', '.join(map(str, dur_list))}).")
    return errors


def parse_usage_cost(response: dict[str, Any]) -> float:
    """Extract usage.cost from an OpenRouter response (0.0 when absent)."""
    try:
        return float((response.get("usage") or {}).get("cost") or 0.0)
    except (TypeError, ValueError):
        return 0.0


LEGACY_LONG_SIDES = {"1K": 1024, "2K": 2048, "4K": 4096}


def _legacy_dimensions(aspect_ratio: str | None,
                       resolution: str | None) -> tuple[int, int]:
    """Pixel size for the legacy ``/images/generations`` route (width/height)."""
    long_side = LEGACY_LONG_SIDES.get(str(resolution or "2K").upper(), 2048)
    try:
        w_part, h_part = (int(x) for x in str(aspect_ratio or "2:3").split(":", 1))
        if w_part <= 0 or h_part <= 0:
            raise ValueError
    except ValueError:
        w_part, h_part = 2, 3
    scale = long_side / max(w_part, h_part)
    return max(64, int(round(w_part * scale))), max(64, int(round(h_part * scale)))


def build_legacy_image_payload(*, model: str, prompt: str,
                               aspect_ratio: str | None = None,
                               resolution: str | None = None,
                               variants: int = 1,
                               reference_images: list[str] | None = None
                               ) -> dict[str, Any]:
    """Fallback payload for the proven ``POST /api/v1/images/generations`` route.

    Mirrors the legacy ``generator.py`` contract (width/height/n + base64
    ``references`` block) used by the successful production runs.
    """
    width, height = _legacy_dimensions(aspect_ratio, resolution)
    payload: dict[str, Any] = {
        "model": model, "prompt": prompt, "width": width, "height": height,
        "n": max(1, min(4, int(variants or 1))),
    }
    refs = [str(r) for r in (reference_images or []) if str(r).strip()]
    if refs:
        from .reference_manager import references_for_payload
        block = references_for_payload(refs, "image")
        if block.get("references"):
            payload["references"] = block["references"]
            payload["reference_count"] = block.get("reference_count",
                                                   len(block["references"]))
    return payload
