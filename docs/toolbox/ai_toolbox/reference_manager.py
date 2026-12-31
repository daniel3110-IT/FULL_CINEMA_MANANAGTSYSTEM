"""Reference-file encoding helpers for multi-modal provider payloads.

Turns validated reference files into base64 data blocks (or URL-safe strings)
for provider request payloads. Encode-only — never mutates the source files.

Used by ``generator.generate_sync`` when ``references`` are supplied and by
``parallel_engine`` for parallel multi-reference jobs.
"""

from __future__ import annotations

import base64
import mimetypes
from pathlib import Path
from typing import Any

from .validation import MAX_REFERENCES, validate_references

# Upper bound per reference file (20 MB) — keeps request payloads sane.
MAX_REFERENCE_BYTES = 20 * 1024 * 1024


def _mime_for(path: Path) -> str:
    """Best-effort MIME type for a reference file."""
    guessed, _ = mimetypes.guess_type(str(path))
    return guessed or "application/octet-stream"


def encode_reference(path: str | Path) -> dict[str, Any] | None:
    """Encode one reference file → payload dict, or None on read failure."""
    p = Path(str(path)).expanduser()
    try:
        raw = p.read_bytes()
    except OSError:
        return None
    if len(raw) > MAX_REFERENCE_BYTES:
        return None
    return {
        "name": p.name,
        "mime": _mime_for(p),
        "size": len(raw),
        "b64": base64.b64encode(raw).decode("ascii"),
    }


def encode_references(paths: list[str],
                      media_type: str) -> tuple[list[dict[str, Any]], list[str]]:
    """Validate + encode all reference paths.

    Returns ``(encoded_list, problems)``. Encoding stops at the first problem
    per file (invalid files are skipped, problems are surfaced to the caller).
    """
    problems = validate_references(paths, media_type)
    if problems:
        return [], problems
    encoded: list[dict[str, Any]] = []
    for raw in paths[:MAX_REFERENCES]:
        item = encode_reference(raw)
        if item is None:
            problems.append(f"Could not read reference: {Path(raw).name}")
            continue
        encoded.append(item)
    return encoded, problems


def references_for_payload(paths: list[str],
                           media_type: str) -> dict[str, Any]:
    """Return a payload-ready reference block (never raises)."""
    if not paths:
        return {}
    encoded, problems = encode_references(paths, media_type)
    if problems:
        return {"reference_errors": problems}
    return {"references": encoded, "reference_count": len(encoded)}
