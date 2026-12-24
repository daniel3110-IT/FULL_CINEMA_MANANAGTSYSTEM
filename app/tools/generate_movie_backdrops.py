#!/usr/bin/env python3
"""CINEHAUS - Rev. 64 deterministic movie backdrop generator (Tier-1, S15).

Produces widescreen 16:9 hero/carousel backdrops (1920x1080) for the
Rev. 63 catalog into dev_and_test/assets/dev_test_media/movies/backdrops/:

  <slug>_backdrop.svg   primary, gradient + vignette + typography
  <slug>_backdrop.png   stdlib raster motif (no text)

Deterministic per film, stdlib only, no external hotlinks.

Usage:
  python3 app/tools/generate_movie_backdrops.py [--id=N] [--no-png] [--out=DIR]
"""

from __future__ import annotations

import random
import struct
import sys
import zlib
from html import escape
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import asset_catalog as cat  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent.parent
DEFAULT_OUT = ROOT / "dev_and_test" / "assets" / "dev_test_media" / "movies" / "backdrops"

WIDTH, HEIGHT = 1920, 1080


def hex_rgb(rgb: tuple[int, int, int]) -> str:
    return "#%02x%02x%02x" % rgb


def _lerp(a: int, b: int, t: float) -> int:
    return int(a + (b - a) * t)


def _blend(px: bytearray, x: int, rgb: tuple[int, int, int], alpha: float) -> None:
    if alpha <= 0.0 or x < 0 or x >= WIDTH:
        return
    i = x * 3
    px[i] = _lerp(px[i], rgb[0], min(1.0, alpha))
    px[i + 1] = _lerp(px[i + 1], rgb[1], min(1.0, alpha))
    px[i + 2] = _lerp(px[i + 2], rgb[2], min(1.0, alpha))


def _write_png(path: Path, rows: list[bytes], width: int, height: int) -> None:
    def chunk(tag: bytes, data: bytes) -> bytes:
        body = tag + data
        return struct.pack(">I", len(data)) + body + struct.pack(">I", zlib.crc32(body) & 0xFFFFFFFF)

    raw = b"".join(b"\x00" + row for row in rows)
    png = b"\x89PNG\r\n\x1a\n"
    png += chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
    png += chunk(b"IDAT", zlib.compress(raw, 6))
    png += chunk(b"IEND", b"")
    path.write_bytes(png)


def render_png_rows(film: dict[str, object]) -> list[bytes]:
    """Deterministic raster backdrop: gradient + wide glow + vignette."""
    fid = int(film["id"])
    top, bottom, accent = cat.genre_palette(str(film["genre"]), fid)
    rng = random.Random(fid * 104729 + 7)
    cx = rng.randint(700, 1220)
    cy = rng.randint(360, 620)
    radius = rng.randint(260, 380)
    rows: list[bytes] = []
    for y in range(HEIGHT):
        t = y / (HEIGHT - 1)
        base = [_lerp(top[0], bottom[0], t), _lerp(top[1], bottom[1], t),
                _lerp(top[2], bottom[2], t)]
        if t > 0.70:
            v = (t - 0.70) / 0.30
            f = 1.0 - 0.60 * v
            base = [int(base[i] * f) for i in range(3)]
        px = bytearray(bytes(base) * WIDTH)
        dy = y - cy
        if abs(dy) <= radius + 160:
            span_sq = (radius + 160) ** 2 - dy * dy
            span = int(span_sq ** 0.5) if span_sq > 0 else 0
            for x in range(max(0, cx - span), min(WIDTH, cx + span + 1)):
                d = ((x - cx) ** 2 + dy * dy) ** 0.5
                if d <= radius:
                    _blend(px, x, accent, 0.34)
                else:
                    _blend(px, x, accent, max(0.0, 0.20 * (1 - (d - radius) / 160)))
        rows.append(bytes(px))
    return rows




def build_svg(film: dict[str, object]) -> str:
    """Compose the deterministic 1920x1080 widescreen SVG backdrop."""
    fid = int(film["id"])
    titel = str(film["titel"])
    genre = str(film["genre"])
    fsk = int(film["fsk"])
    jahr = int(film["jahr"])
    regie = str(film["regisseur"])
    top, bottom, accent = cat.genre_palette(genre, fid)
    accent_hex = hex_rgb(accent)
    rng = random.Random(fid * 104729 + 7)
    cx = rng.randint(700, 1220)
    cy = rng.randint(360, 620)
    radius = rng.randint(260, 380)
    parts: list[str] = []
    parts.append(
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {WIDTH} {HEIGHT}" '
        f'width="{WIDTH}" height="{HEIGHT}" role="img" '
        f'aria-label="Backdrop: {escape(titel, quote=True)}">'
    )
    parts.append("<defs>")
    parts.append(
        '<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
        f'<stop offset="0" stop-color="{hex_rgb(top)}"/>'
        f'<stop offset="1" stop-color="{hex_rgb(bottom)}"/></linearGradient>'
    )
    parts.append(
        '<radialGradient id="glow" cx="50%" cy="50%" r="50%">'
        f'<stop offset="0" stop-color="{accent_hex}" stop-opacity="0.50"/>'
        f'<stop offset="1" stop-color="{accent_hex}" stop-opacity="0"/></radialGradient>'
    )
    parts.append(
        '<radialGradient id="vig" cx="50%" cy="46%" r="75%">'
        '<stop offset="0.55" stop-color="#000000" stop-opacity="0"/>'
        '<stop offset="1" stop-color="#000000" stop-opacity="0.72"/></radialGradient>'
    )
    parts.append(
        '<linearGradient id="floor" x1="0" y1="0" x2="0" y2="1">'
        '<stop offset="0" stop-color="#000000" stop-opacity="0"/>'
        '<stop offset="1" stop-color="#000000" stop-opacity="0.78"/></linearGradient>'
    )
    parts.append("</defs>")
    parts.append(f'<rect width="{WIDTH}" height="{HEIGHT}" fill="url(#bg)"/>')
    parts.append(f'<circle cx="{cx}" cy="{cy}" r="{radius + 240}" fill="url(#glow)"/>')
    parts.append(
        f'<circle cx="{cx}" cy="{cy}" r="{radius}" fill="{accent_hex}" fill-opacity="0.22" '
        f'stroke="{accent_hex}" stroke-opacity="0.45" stroke-width="4"/>'
    )
    for ring in (60, 120):
        parts.append(
            f'<circle cx="{cx}" cy="{cy}" r="{radius + ring}" fill="none" '
            f'stroke="{accent_hex}" stroke-opacity="0.14" stroke-width="3"/>'
        )
    for k in range(4):
        x1 = 120 + k * 520 + (fid % 80)
        parts.append(
            f'<line x1="{x1}" y1="520" x2="{x1 - 320}" y2="{HEIGHT}" '
            f'stroke="{accent_hex}" stroke-opacity="0.12" stroke-width="3"/>'
        )
    parts.append(f'<rect width="{WIDTH}" height="{HEIGHT}" fill="url(#vig)"/>')
    parts.append(f'<rect y="640" width="{WIDTH}" height="440" fill="url(#floor)"/>')
    parts.append(
        f'<rect x="{WIDTH - 170}" y="36" width="122" height="52" rx="10" '
        f'fill="{cat.fsk_color(fsk)}"/>'
        f'<text x="{WIDTH - 109}" y="71" text-anchor="middle" '
        'font-family="system-ui, sans-serif" font-size="26" font-weight="700" '
        f'fill="#ffffff">{escape(cat.fsk_label(fsk))}</text>'
    )
    if int(film.get("is_classic", 0)) == 1:
        parts.append(
            '<rect x="36" y="36" width="176" height="46" rx="8" fill="#d4a017"/>'
            '<text x="124" y="66" text-anchor="middle" font-family="system-ui, sans-serif" '
            'font-size="20" font-weight="700" letter-spacing="2" fill="#2a1c00">KLASSIKER</text>'
        )
    lines = cat.wrap_title(titel, 26)
    font_size = 92 if len(lines) <= 1 else 70
    y0 = 760 if len(lines) <= 1 else 720
    for i, line in enumerate(lines[:2]):
        ly = y0 + i * (font_size + 16)
        esc = escape(line)
        parts.append(
            f'<text x="83" y="{ly + 4}" font-family="system-ui, sans-serif" '
            f'font-weight="700" font-size="{font_size}" fill="#000000" '
            f'fill-opacity="0.55">{esc}</text>'
        )
        parts.append(
            f'<text x="80" y="{ly}" font-family="system-ui, sans-serif" '
            f'font-weight="700" font-size="{font_size}" fill="#ffffff">{esc}</text>'
        )
    sub_y = y0 + min(len(lines), 2) * (font_size + 16) + 18
    parts.append(
        '<text x="80" y="%d" font-family="system-ui, sans-serif" font-size="32" '
        'fill="rgba(255,255,255,0.78)">%s · %s · %s</text>'
        % (sub_y, escape(genre), escape(str(jahr)), escape(regie))
    )
    parts.append(
        f'<text x="{WIDTH - 60}" y="{HEIGHT - 44}" text-anchor="end" '
        'font-family="system-ui, sans-serif" font-size="24" letter-spacing="10" '
        'fill="rgba(255,255,255,0.50)">CINEHAUS</text>'
    )
    parts.append("</svg>")
    return "\n".join(parts) + "\n"


def main(argv: list[str]) -> int:
    out_dir = DEFAULT_OUT
    only_id = 0
    write_png = True
    custom_out = False
    for arg in argv[1:]:
        if arg.startswith("--out="):
            out_dir = Path(arg.split("=", 1)[1])
            custom_out = True
        elif arg.startswith("--id="):
            only_id = int(arg.split("=", 1)[1])
        elif arg == "--no-png":
            write_png = False
        else:
            print(f"Unknown argument: {arg}", file=sys.stderr)
            return 2
    out_dir.mkdir(parents=True, exist_ok=True)
    films = cat.all_films()
    if only_id:
        films = [f for f in films if int(f["id"]) == only_id]
        if not films:
            print(f"Film id {only_id} not in catalog.", file=sys.stderr)
            return 1
    entries: list[dict[str, object]] = []
    for f in films:
        slug = cat.film_slug(str(f["titel"]))
        svg_path = out_dir / f"{slug}_backdrop.svg"
        svg_path.write_text(build_svg(f), encoding="utf-8")
        entries.append({"file": svg_path.name, "bytes": svg_path.stat().st_size,
                        "sha256": cat.sha256_file(svg_path)})
        line = f"OK  {svg_path.name:54s} {svg_path.stat().st_size:6d} B (svg)"
        if write_png:
            png_path = out_dir / f"{slug}_backdrop.png"
            _write_png(png_path, render_png_rows(f), WIDTH, HEIGHT)
            entries.append({"file": png_path.name, "bytes": png_path.stat().st_size,
                            "sha256": cat.sha256_file(png_path)})
            line += f" + {png_path.stat().st_size:7d} B (png)"
        print(line)
    cat.update_manifest("backdrops", entries,
                        out_dir.parent if custom_out else cat.DEV_TEST_MEDIA_ROOT)
    print(f"── {len(films)} backdrop(s) -> {out_dir} (manifest updated) ──")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))

