"""Media helpers for the AI Toolbox studio pipeline.

* ``encode_to_data_uri`` — pass-through for URLs/data-URIs, base64 data-URI for local files.
* ``build_markup_rgba`` / ``save_markup_overlay`` — transparent RGBA markup PNG export.
* ``import_to_cinema_pool`` — copy finished assets into the CineHouse media tree.
"""

from __future__ import annotations

import base64
import mimetypes
import re
from pathlib import Path
from typing import Any, Iterable

ROOT = Path(__file__).resolve().parents[3]

_EXTRA_MIME = {
    ".webp": "image/webp",
    ".png": "image/png",
    ".jpg": "image/jpeg",
    ".jpeg": "image/jpeg",
    ".mp4": "video/mp4",
    ".mov": "video/quicktime",
    ".webm": "video/webm",
}

POOL_TARGETS = {
    "poster": "app/media/movies/poster",
    "placeholderposter": "app/media/movies/placeholderposter",
    "trailer": "app/media/movies/trailer",
    "display": "app/media/displays",
}


def _is_passthrough(source: str) -> bool:
    low = source.strip().lower()
    return low.startswith(("http://", "https://", "data:"))


def encode_to_data_uri(source: str | Path) -> str:
    """Return a base64 data URI for a local file, or pass URLs/data URIs through."""
    src = str(source).strip()
    if _is_passthrough(src):
        return src
    path = Path(src)
    if not path.is_file():
        raise FileNotFoundError(f"Datei nicht gefunden: {path}")
    mime = _EXTRA_MIME.get(path.suffix.lower())
    if mime is None:
        mime = mimetypes.guess_type(str(path))[0] or "application/octet-stream"
    data = base64.b64encode(path.read_bytes()).decode("ascii")
    return f"data:{mime};base64,{data}"


def _slug(value: str) -> str:
    slug = re.sub(r"[^a-z0-9]+", "_", value.lower()).strip("_")
    return slug or "asset"


def import_to_cinema_pool(file_path: Path, asset_category: str = "poster",
                          slug: str = "") -> Path:
    """Copy a finished asset cleanly named into the CineHouse media tree."""
    src = Path(file_path)
    if not src.is_file():
        raise FileNotFoundError(f"Datei nicht gefunden: {src}")
    target_rel = POOL_TARGETS.get(asset_category, POOL_TARGETS["poster"])
    target_dir = ROOT / target_rel
    target_dir.mkdir(parents=True, exist_ok=True)
    name = _slug(slug or src.stem) + src.suffix.lower()
    dst = target_dir / name
    dst.write_bytes(src.read_bytes())
    return dst


def build_markup_rgba(size: tuple[int, int],
                      strokes: Iterable[dict[str, Any]]) -> Any:
    """Render markup strokes into a transparent RGBA PIL image of ``size``.

    Stroke dicts: ``{"tool": "brush"|"rect"|"eraser", ...}``.
    - brush/eraser: ``points`` (list of [x, y]), ``size`` stroke width.
    - rect: ``bbox`` [x0, y0, x1, y1], ``size`` outline width.
    """
    from PIL import Image, ImageDraw

    width, height = int(size[0]), int(size[1])
    image = Image.new("RGBA", (max(1, width), max(1, height)), (0, 0, 0, 0))
    draw = ImageDraw.Draw(image)
    for stroke in strokes or []:
        tool = str(stroke.get("tool", "brush"))
        colour = stroke.get("color") or (255, 64, 64, 160)
        line_w = max(1, int(stroke.get("size", 24)))
        if tool == "rect":
            bbox = stroke.get("bbox") or [0, 0, 0, 0]
            fill = None if stroke.get("outline", True) else colour
            draw.rectangle([int(v) for v in bbox], outline=colour, width=line_w, fill=fill)
            continue
        points = [(int(p[0]), int(p[1])) for p in (stroke.get("points") or [])]
        if not points:
            continue
        paint = (0, 0, 0, 0) if tool == "eraser" else colour
        if len(points) == 1:
            x, y = points[0]
            r = line_w // 2
            draw.ellipse([x - r, y - r, x + r, y + r], fill=paint)
            continue
        draw.line(points, fill=paint, width=line_w, joint="curve")
        r = line_w // 2
        for x, y in (points[0], points[-1]):
            draw.ellipse([x - r, y - r, x + r, y + r], fill=paint)
    return image


def save_markup_overlay(size: tuple[int, int], strokes: Iterable[dict[str, Any]],
                        out_path: str | Path) -> Path:
    """Write the RGBA markup overlay PNG (same dimensions as reference #1)."""
    dst = Path(out_path)
    dst.parent.mkdir(parents=True, exist_ok=True)
    build_markup_rgba(size, strokes).save(dst, "PNG")
    return dst
