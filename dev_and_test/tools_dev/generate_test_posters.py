#!/usr/bin/env python3
"""CINEHAUS – deterministic test poster generator (Rev. 46, M-6 / FR-3).

Tier-1 asset generation (stdlib only; cwebp CLI converts PNG -> WebP):

  python3 dev_and_test/tools_dev/generate_test_posters.py

Produces 9 procedural, typography-free 2:3 key-art posters (800x1200) for the
fictional test films 100-108 into app/media/movies/posters/ named
`poster_<id>_<slug>.webp` (WebP <= 300 KB each, PNG fallback if cwebp is
missing). Deterministic: the same film id always yields the same image.
No copyrighted IP is used — all titles and art are original.
"""

from __future__ import annotations

import math
import random
import shutil
import struct
import subprocess
import sys
import tempfile
import zlib
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
# Rev. 84 (fix): dev/test media lives under dev_and_test/assets/dev_test_media
# (Rev. 46 centralization) — the legacy app/media path was stale here.
OUT_DIR = ROOT / "dev_and_test" / "assets" / "dev_test_media" / "movies" / "posters"

WIDTH, HEIGHT = 800, 1200

# (id, slug, title, top_rgb, bottom_rgb, accent_rgb)
FILMS = [
    (100, "neon_horizon", "Neon Horizon", (8, 12, 48), (92, 12, 120), (0, 240, 255)),
    (101, "whispering_pines", "The Whispering Pines", (6, 26, 22), (12, 58, 42), (190, 235, 200)),
    (102, "clockwork_alchemist", "The Clockwork Alchemist", (34, 20, 6), (120, 78, 12), (255, 208, 84)),
    (103, "crimson_velocity", "Crimson Velocity", (24, 4, 8), (150, 14, 24), (255, 120, 60)),
    (104, "stardust_melody", "Stardust Melody", (36, 12, 46), (140, 60, 120), (255, 190, 230)),
    (105, "abyssal_echo", "Abyssal Echo", (2, 8, 18), (4, 34, 52), (90, 220, 255)),
    (106, "paws_of_valhalla", "Paws of Valhalla", (14, 34, 64), (190, 120, 30), (255, 224, 130)),
    (107, "the_last_architect", "The Last Architect", (24, 20, 16), (96, 72, 48), (240, 210, 150)),
    (108, "midnight_espresso", "Midnight Espresso", (10, 8, 16), (70, 30, 20), (255, 150, 90)),
]


def _lerp(a: int, b: int, t: float) -> int:
    return int(a + (b - a) * t)


def _write_png(path: Path, rows: list[bytes]) -> None:
    def chunk(tag: bytes, data: bytes) -> bytes:
        body = tag + data
        return struct.pack(">I", len(data)) + body + struct.pack(">I", zlib.crc32(body) & 0xFFFFFFFF)

    raw = b"".join(b"\x00" + row for row in rows)
    png = b"\x89PNG\r\n\x1a\n"
    png += chunk(b"IHDR", struct.pack(">IIBBBBB", WIDTH, HEIGHT, 8, 2, 0, 0, 0))
    png += chunk(b"IDAT", zlib.compress(raw, 9))
    png += chunk(b"IEND", b"")
    path.write_bytes(png)


def _blend(px: bytearray, x: int, rgb: tuple[int, int, int], alpha: float) -> None:
    if alpha <= 0.0:
        return
    i = x * 3
    px[i] = _lerp(px[i], rgb[0], alpha)
    px[i + 1] = _lerp(px[i + 1], rgb[1], alpha)
    px[i + 2] = _lerp(px[i + 2], rgb[2], alpha)


def _blend_all(px: bytearray, rgb: tuple[int, int, int], alpha: float) -> None:
    a = max(0.0, min(1.0, alpha))
    for x in range(WIDTH):
        _blend(px, x, rgb, a)


def render_film(film: tuple[int, str, str, tuple[int, int, int],
                        tuple[int, int, int], tuple[int, int, int]]) -> list[bytes]:
    """Render one poster as a list of RGB row bytes (deterministic per film id)."""
    fid, _slug, _title, top, bottom, accent = film
    rng = random.Random(fid * 7919 + 13)
    rows: list[bytes] = []

    # Motif parameters (deterministic per film).
    disc_cx = rng.randint(180, 620)
    disc_cy = rng.randint(300, 520)
    disc_r = rng.randint(170, 260)
    rings = rng.randint(2, 4)
    band_y = rng.randint(720, 900)
    band_h = rng.randint(40, 90)
    stripes = rng.randint(4, 7)
    stars = [(rng.randint(0, WIDTH - 1), rng.randint(0, int(HEIGHT * 0.55)),
              rng.uniform(0.35, 0.95), rng.randint(1, 2)) for _ in range(140)]

    for y in range(HEIGHT):
        t = y / (HEIGHT - 1)
        base = (_lerp(top[0], bottom[0], t), _lerp(top[1], bottom[1], t),
                _lerp(top[2], bottom[2], t))
        px = bytearray(bytes(base) * WIDTH)

        # Large glowing disc (sun/planet) with soft halo.
        dy = y - disc_cy
        if abs(dy) <= disc_r + 140:
            span = int(math.sqrt(max(0, (disc_r + 140) ** 2 - dy * dy)))
            for x in range(max(0, disc_cx - span), min(WIDTH, disc_cx + span + 1)):
                d = math.hypot(x - disc_cx, dy)
                if d <= disc_r:
                    _blend(px, x, accent, 0.55)
                else:
                    _blend(px, x, accent, max(0.0, 0.28 * (1 - (d - disc_r) / 140)))
            # Concentric rings for depth.
            for r in range(1, rings + 1):
                rr = disc_r + r * 34
                if abs(dy) <= rr:
                    span = int(math.sqrt(max(0, rr * rr - dy * dy)))
                    for x in range(max(0, disc_cx - span), min(WIDTH, disc_cx + span + 1)):
                        d = math.hypot(x - disc_cx, dy)
                        if abs(d - rr) < 1.6:
                            _blend(px, x, accent, 0.35)

        # Diagonal speed stripes in the lower third.
        zone_top = int(HEIGHT * 0.62)
        if zone_top <= y < HEIGHT:
            for k in range(stripes):
                offset = int((HEIGHT - y) * 0.55 + k * (WIDTH // stripes))
                x = (offset + int(fid * 37)) % WIDTH
                for w in range(3):
                    xx = (x + w) % WIDTH
                    _blend(px, xx, accent, 0.30)

        # Horizon band.
        if band_y <= y < band_y + band_h:
            _blend_all(px, accent, 0.38)

        # Star sparkles in the upper half.
        for sx, sy, bright, size in stars:
            if abs(y - sy) <= size:
                for dx in range(-size, size + 1):
                    xx = sx + dx
                    if 0 <= xx < WIDTH:
                        _blend(px, xx, (255, 255, 255), bright * 0.8)

        # Vignette towards the bottom edge.
        if t > 0.72:
            v = (t - 0.72) / 0.28
            _blend_all(px, (0, 0, 0), 0.55 * v)
        rows.append(bytes(px))
    return rows


def main() -> int:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    cwebp = shutil.which("cwebp")
    with tempfile.TemporaryDirectory(prefix="ch_posters_") as tmp:
        tmpdir = Path(tmp)
        for film in FILMS:
            fid, slug = film[0], film[1]
            target = OUT_DIR / f"poster_{fid}_{slug}.webp"
            rows = render_film(film)
            png_path = tmpdir / f"poster_{fid}_{slug}.png"
            _write_png(png_path, rows)
            if cwebp:
                subprocess.run(
                    [cwebp, "-quiet", "-q", "82", str(png_path), "-o", str(target)],
                    check=True,
                )
                size_kb = target.stat().st_size / 1024
                print(f"OK  {target.name:42s} {size_kb:6.1f} KB")
            else:
                fallback = OUT_DIR / f"poster_{fid}_{slug}.png"
                shutil.copyfile(png_path, fallback)
                print(f"OK  {fallback.name:42s} (PNG fallback, cwebp missing)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
