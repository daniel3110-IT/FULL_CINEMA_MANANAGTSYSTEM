#!/usr/bin/env python3
"""CINEHAUS - Rev. 64 deterministic movie poster generator (Tier-1, S15).

Produces custom 2:3 key-art posters (800x1200) for the Rev. 63 catalog
(IDs 401-422 now showing/upcoming 2027, IDs 501-530 classics/archive):

  dev_and_test/assets/dev_test_media/movies/posters/<slug>_poster.svg   primary, full typography
  dev_and_test/assets/dev_test_media/movies/posters/<slug>_poster.png   stdlib raster motif (no text)

Deterministic: the same film metadata always yields byte-identical files.
No external hotlinks, no copyrighted artwork, stdlib only (no Pillow needed).

Usage:
  python3 app/tools/generate_movie_posters.py [--id=N] [--no-png] [--out=DIR]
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
DEFAULT_OUT = ROOT / "dev_and_test" / "assets" / "dev_test_media" / "movies" / "posters"

WIDTH, HEIGHT = 800, 1200


def hex_rgb(rgb: tuple[int, int, int]) -> str:
    return "#%02x%02x%02x" % rgb


def _lerp(a: int, b: int, t: float) -> int:
    return int(a + (b - a) * t)


def _write_png(path: Path, rows: list[bytes], width: int, height: int) -> None:
    def chunk(tag: bytes, data: bytes) -> bytes:
        body = tag + data
        return struct.pack(">I", len(data)) + body + struct.pack(">I", zlib.crc32(body) & 0xFFFFFFFF)

    raw = b"".join(b"\x00" + row for row in rows)
    png = b"\x89PNG\r\n\x1a\n"
    png += chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
    png += chunk(b"IDAT", zlib.compress(raw, 9))
    png += chunk(b"IEND", b"")
    path.write_bytes(png)


def _blend(px: bytearray, x: int, rgb: tuple[int, int, int], alpha: float) -> None:
    if alpha <= 0.0 or x < 0 or x >= WIDTH:
        return
    i = x * 3
    px[i] = _lerp(px[i], rgb[0], min(1.0, alpha))
    px[i + 1] = _lerp(px[i + 1], rgb[1], min(1.0, alpha))
    px[i + 2] = _lerp(px[i + 2], rgb[2], min(1.0, alpha))


def render_png_rows(film: dict[str, object]) -> list[bytes]:
    """Deterministic raster motif: gradient + accent disc + rings + vignette."""
    fid = int(film["id"])
    top, bottom, accent = cat.genre_palette(str(film["genre"]), fid)
    rng = random.Random(fid * 7919 + 13)
    cx = rng.randint(180, 620)
    cy = rng.randint(300, 520)
    radius = rng.randint(170, 250)
    band_y = rng.randint(700, 860)
    band_h = rng.randint(36, 72)
    rows: list[bytes] = []
    for y in range(HEIGHT):
        t = y / (HEIGHT - 1)
        base = [_lerp(top[0], bottom[0], t), _lerp(top[1], bottom[1], t),
                _lerp(top[2], bottom[2], t)]
        if band_y <= y < band_y + band_h:
            base = [_lerp(base[i], accent[i], 0.30) for i in range(3)]
        if t > 0.62:
            v = (t - 0.62) / 0.38
            f = 1.0 - 0.72 * v
            base = [int(base[i] * f) for i in range(3)]
        px = bytearray(bytes(base) * WIDTH)
        dy = y - cy
        if abs(dy) <= radius + 120:
            span_sq = (radius + 120) ** 2 - dy * dy
            span = int(span_sq ** 0.5) if span_sq > 0 else 0
            for x in range(max(0, cx - span), min(WIDTH, cx + span + 1)):
                d = ((x - cx) ** 2 + dy * dy) ** 0.5
                if d <= radius:
                    _blend(px, x, accent, 0.42)
                else:
                    _blend(px, x, accent, max(0.0, 0.24 * (1 - (d - radius) / 120)))
        rows.append(bytes(px))
    return rows




def build_svg(film: dict[str, object]) -> str:
    """Compose the deterministic 800x1200 SVG poster (typography included)."""
    fid = int(film["id"])
    titel = str(film["titel"])
    genre = str(film["genre"])
    fsk = int(film["fsk"])
    jahr = int(film["jahr"])
    regie = str(film["regisseur"])
    top, bottom, accent = cat.genre_palette(genre, fid)
    accent_hex = hex_rgb(accent)
    rng = random.Random(fid * 7919 + 13)
    cx = rng.randint(180, 620)
    cy = rng.randint(300, 520)
    radius = rng.randint(170, 250)
    stars = [(rng.randint(20, WIDTH - 20), rng.randint(24, int(HEIGHT * 0.5)),
              round(rng.uniform(0.3, 0.85), 2), rng.randint(1, 2)) for _ in range(56)]
    parts: list[str] = []
    parts.append(
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {WIDTH} {HEIGHT}" '
        f'width="{WIDTH}" height="{HEIGHT}" role="img" '
        f'aria-label="Poster: {escape(titel, quote=True)}">'
    )
    parts.append("<defs>")
    parts.append(
        '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
        f'<stop offset="0" stop-color="{hex_rgb(top)}"/>'
        f'<stop offset="1" stop-color="{hex_rgb(bottom)}"/></linearGradient>'
    )
    parts.append(
        '<radialGradient id="glow" cx="50%" cy="50%" r="50%">'
        f'<stop offset="0" stop-color="{accent_hex}" stop-opacity="0.55"/>'
        f'<stop offset="1" stop-color="{accent_hex}" stop-opacity="0"/></radialGradient>'
    )
    parts.append(
        '<linearGradient id="shade" x1="0" y1="0" x2="0" y2="1">'
        '<stop offset="0" stop-color="#000000" stop-opacity="0"/>'
        '<stop offset="1" stop-color="#000000" stop-opacity="0.84"/></linearGradient>'
    )
    parts.append("</defs>")
    parts.append(f'<rect width="{WIDTH}" height="{HEIGHT}" fill="url(#bg)"/>')
    parts.append(f'<circle cx="{cx}" cy="{cy}" r="{radius + 140}" fill="url(#glow)"/>')
    parts.append(
        f'<circle cx="{cx}" cy="{cy}" r="{radius}" fill="{accent_hex}" '
        f'fill-opacity="0.30" stroke="{accent_hex}" stroke-opacity="0.55" stroke-width="3"/>'
    )
    for ring in (34, 68):
        parts.append(
            f'<circle cx="{cx}" cy="{cy}" r="{radius + ring}" fill="none" '
            f'stroke="{accent_hex}" stroke-opacity="0.20" stroke-width="2"/>'
        )
    for k in range(3):
        x1 = 60 + k * 260 + (fid % 40)
        parts.append(
            f'<line x1="{x1}" y1="560" x2="{x1 - 180}" y2="{HEIGHT}" '
            f'stroke="{accent_hex}" stroke-opacity="0.16" stroke-width="2"/>'
        )
    for sx, sy, bright, size in stars:
        parts.append(
            f'<circle cx="{sx}" cy="{sy}" r="{size}" fill="#ffffff" opacity="{bright}"/>'
        )
    parts.append(f'<rect y="500" width="{WIDTH}" height="700" fill="url(#shade)"/>')
    fsk_hex = cat.fsk_color(fsk)
    parts.append(f'<rect x="654" y="34" width="110" height="48" rx="10" fill="{fsk_hex}"/>')
    parts.append(
        '<text x="709" y="67" text-anchor="middle" font-family="system-ui, sans-serif" '
        f'font-size="25" font-weight="700" fill="#ffffff">{escape(cat.fsk_label(fsk))}</text>'
    )
    if int(film.get("is_classic", 0)) == 1:
        parts.append(
            '<rect x="36" y="34" width="162" height="42" rx="8" fill="#d4a017"/>'
            '<text x="117" y="62" text-anchor="middle" font-family="system-ui, sans-serif" '
            'font-size="19" font-weight="700" letter-spacing="2" fill="#2a1c00">KLASSIKER</text>'
        )
    elif int(film.get("aktiv", 1)) == 0:
        parts.append(
            '<rect x="36" y="34" width="118" height="42" rx="8" fill="#4a4a4a"/>'
            '<text x="95" y="62" text-anchor="middle" font-family="system-ui, sans-serif" '
            'font-size="19" font-weight="700" letter-spacing="2" fill="#ffffff">ARCHIV</text>'
        )
    premiere = str(film.get("premiere", ""))
    if premiere.startswith("2027"):
        d, m, y = premiere.split("-")
        parts.append(
            '<text x="400" y="590" text-anchor="middle" font-family="system-ui, sans-serif" '
            f'font-size="20" letter-spacing="5" fill="{accent_hex}">'
            f'PREMIERE {d}.{m}.{y}</text>'
        )
    lines = cat.wrap_title(titel, 18)
    maxlen = max((len(x) for x in lines), default=6)
    font_size = max(30, min(62, int(720 / (maxlen * 0.58))))
    y0 = 800
    for i, line in enumerate(lines[:3]):
        ly = y0 + i * (font_size + 14)
        esc = escape(line)
        parts.append(
            f'<text x="403" y="{ly + 3}" text-anchor="middle" '
            'font-family="system-ui, sans-serif" font-weight="700" '
            f'font-size="{font_size}" fill="#000000" fill-opacity="0.55">{esc}</text>'
        )
        parts.append(
            f'<text x="400" y="{ly}" text-anchor="middle" '
            f'font-family="system-ui, sans-serif" font-weight="700" '
            f'font-size="{font_size}" fill="#ffffff">{esc}</text>'
        )
    meta_y = y0 + min(len(lines), 3) * (font_size + 14) + 26
    parts.append(
        '<text x="400" y="%d" text-anchor="middle" font-family="system-ui, sans-serif" '
        'font-size="24" fill="rgba(255,255,255,0.85)">%s · %s</text>'
        % (meta_y, escape(str(jahr)), escape(regie))
    )
    parts.append(
        '<text x="400" y="%d" text-anchor="middle" font-family="system-ui, sans-serif" '
        'font-size="17" letter-spacing="3" fill="rgba(255,255,255,0.65)">%s</text>'
        % (meta_y + 36, escape(genre.upper()))
    )
    cursor = 40
    for label in cat.format_badges(film):
        w = len(label) * 15 + 30
        parts.append(
            f'<rect x="{cursor}" y="1052" width="{w}" height="36" rx="18" fill="none" '
            'stroke="rgba(255,255,255,0.55)" stroke-width="1.5"/>'
        )
        parts.append(
            f'<text x="{cursor + w // 2}" y="1077" text-anchor="middle" '
            'font-family="system-ui, sans-serif" font-size="18" font-weight="600" '
            f'fill="rgba(255,255,255,0.92)">{escape(label)}</text>'
        )
        cursor += w + 12
    parts.append(
        '<text x="400" y="1156" text-anchor="middle" font-family="system-ui, sans-serif" '
        'font-size="19" letter-spacing="10" fill="rgba(255,255,255,0.55)">CINEHAUS</text>'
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
        elif arg == "--list":
            for f in cat.all_films():
                print(f"{int(f['id']):4d} {cat.film_slug(str(f['titel']))}")
            return 0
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
        svg_path = out_dir / f"{slug}_poster.svg"
        svg_path.write_text(build_svg(f), encoding="utf-8")
        entries.append({"file": svg_path.name, "bytes": svg_path.stat().st_size,
                        "sha256": cat.sha256_file(svg_path)})
        line = f"OK  {svg_path.name:52s} {svg_path.stat().st_size:6d} B (svg)"
        if write_png:
            png_path = out_dir / f"{slug}_poster.png"
            _write_png(png_path, render_png_rows(f), WIDTH, HEIGHT)
            entries.append({"file": png_path.name, "bytes": png_path.stat().st_size,
                            "sha256": cat.sha256_file(png_path)})
            line += f" + {png_path.stat().st_size:7d} B (png)"
        print(line)
    cat.update_manifest("posters", entries,
                        out_dir.parent if custom_out else cat.DEV_TEST_MEDIA_ROOT)
    print(f"── {len(films)} poster(s) -> {out_dir} (manifest updated) ──")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))


