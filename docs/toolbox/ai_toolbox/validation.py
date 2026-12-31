"""Strict reference-file validation — max 10 references per job.

Shared by the CLI flags (``--reference``, repeatable) and the GUI
reference-slot list (file picker / drag-and-drop). Validation is pure —
no filesystem writes, no network calls — so it can run inside any thread.

Supported formats per media type (Feature 1, Rev. 116):

* image  → png, jpg, jpeg, webp, gif, bmp
* video  → mp4, webm, avi, mov
* audio  → wav, mp3, flac, ogg, aac
* sound  → wav, mp3, flac, ogg, aac
* music  → wav, mp3, flac, ogg, aac
"""

from __future__ import annotations

from pathlib import Path
from typing import Any

MAX_REFERENCES = 10
MAX_MODELS = 10

_IMAGE_EXT = (".png", ".jpg", ".jpeg", ".webp", ".gif", ".bmp")
_VIDEO_EXT = (".mp4", ".webm", ".avi", ".mov")
_AUDIO_EXT = (".wav", ".mp3", ".flac", ".ogg", ".aac")

SUPPORTED_FORMATS: dict[str, tuple[str, ...]] = {
    "image": _IMAGE_EXT,
    "video": _VIDEO_EXT,
    "audio": _AUDIO_EXT,
    "sound": _AUDIO_EXT,
    "music": _AUDIO_EXT,
    "voice": _AUDIO_EXT,
}

# Audio-family media types share the audio extension list.
_AUDIO_FAMILY = ("audio", "sound", "music", "voice")


def allowed_extensions(media_type: str) -> tuple[str, ...]:
    """Return the allowed reference-file extensions for ``media_type``."""
    key = (media_type or "image").strip().lower()
    return SUPPORTED_FORMATS.get(key, _IMAGE_EXT)


def validate_reference_path(path: str | Path, media_type: str) -> str:
    """Validate ONE reference file → '' when valid, else the problem text."""
    p = Path(str(path)).expanduser()
    if not str(path).strip():
        return "Empty reference path"
    if not p.is_file():
        return f"Reference file not found: {p.name}"
    ext = p.suffix.lower()
    allowed = allowed_extensions(media_type)
    if ext not in allowed:
        return (f"Unsupported reference format {ext or '(none)'} for "
                f"{media_type} (allowed: {', '.join(allowed)})")
    return ""


def validate_references(paths: list[str], media_type: str) -> list[str]:
    """Validate a list of reference paths → list of problems ([] = valid)."""
    problems: list[str] = []
    if len(paths) > MAX_REFERENCES:
        problems.append(
            f"Too many references: {len(paths)} (max {MAX_REFERENCES})")
    for raw in paths[:MAX_REFERENCES + 1]:
        problem = validate_reference_path(raw, media_type)
        if problem:
            problems.append(problem)
    return problems


def validate_model_ids(models: list[str]) -> list[str]:
    """Validate a model-id list → list of problems ([] = valid)."""
    problems: list[str] = []
    if len(models) > MAX_MODELS:
        problems.append(
            f"Too many models: {len(models)} (max {MAX_MODELS})")
    for model in models:
        if not str(model or "").strip():
            problems.append("Empty model id in model list")
    return problems


def reference_kind(media_type: str) -> str:
    """Return the reference family label for ``media_type``."""
    key = (media_type or "image").strip().lower()
    if key == "image":
        return "image"
    if key == "video":
        return "video"
    if key in _AUDIO_FAMILY:
        return "audio"
    return "image"


def summarize_references(paths: list[str],
                         media_type: str) -> dict[str, Any]:
    """Return a validation summary for UI badges and CLI diagnostics."""
    problems = validate_references(paths, media_type)
    return {
        "count": len(paths),
        "max": MAX_REFERENCES,
        "valid": not problems,
        "problems": problems,
        "allowed_extensions": list(allowed_extensions(media_type)),
    }
