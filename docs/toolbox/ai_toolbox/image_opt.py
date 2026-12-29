"""Fast image optimization pipeline (WebP, downscale-only, metadata stripped)."""

from __future__ import annotations

from concurrent.futures import ThreadPoolExecutor
from pathlib import Path

try:
    from PIL import Image  # type: ignore
except Exception:  # pragma: no cover - Pillow optional at import time
    Image = None  # type: ignore


def optimize_image(input_path: str | Path, output_path: str | Path, *,
                   max_dim: int = 1920, quality: int = 85,
                   target_format: str = "WEBP") -> int:
    """Downscale (never upscale), strip metadata, save as WebP.

    Returns the optimized file size in bytes. Raises ``RuntimeError`` when
    Pillow is unavailable.
    """
    if Image is None:
        raise RuntimeError("Pillow is required for image optimization")
    src = Path(input_path)
    dst = Path(output_path)
    dst.parent.mkdir(parents=True, exist_ok=True)
    with Image.open(src) as img:
        img = img.convert("RGB")
        if max(img.size) > max_dim:
            img.thumbnail((max_dim, max_dim), Image.Resampling.LANCZOS)
        img.save(dst, target_format, quality=quality, optimize=True, method=6)
    return dst.stat().st_size


def optimize_many(paths: list[str | Path], out_dir: str | Path, *,
                  max_dim: int = 1920, workers: int = 4) -> list[Path]:
    """Optimize several images concurrently (bounded thread pool)."""
    out_dir = Path(out_dir)
    out_dir.mkdir(parents=True, exist_ok=True)
    results: list[Path] = []

    def _one(p: str | Path) -> Path | None:
        src = Path(p)
        dst = out_dir / (src.stem + ".webp")
        try:
            optimize_image(src, dst, max_dim=max_dim)
            return dst
        except Exception:
            return None

    with ThreadPoolExecutor(max_workers=max(1, workers)) as pool:
        results = [r for r in pool.map(_one, paths) if r is not None]
    return results


def available() -> bool:
    """True when Pillow is importable in the current environment."""
    return Image is not None
