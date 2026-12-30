#!/usr/bin/env python3
"""Generate the independent AI Toolbox logo icon set.

The AI Toolbox has its OWN logo — independent of the CINEHAUS lynx mascot
(``scripts/generate_mascot_icons.py`` no longer touches these files).

Design: simple "AI spark" — three 4-point astroid sparkles (teal → violet
gradient) on a deep-indigo rounded square. Outputs (cross-platform):
  Linux (GNOME/KDE/XFCE/…): PNG 16/32/48/64/128/256 + scalable SVG
  Windows:                  ai-toolbox.ico (16–256 multi-resolution)
  macOS:                    ai-toolbox.icns

* ``docs/toolbox/ai_toolbox/assets/icons/ai-toolbox-{16..256}.png``
* ``docs/toolbox/ai_toolbox/assets/icons/ai-toolbox.ico``
* ``docs/toolbox/ai_toolbox/assets/icons/ai-toolbox.icns``
* ``docs/toolbox/ai_toolbox/assets/icons/ai-toolbox.svg`` (vector reference)

Run:  python3 scripts/generate_ai_toolbox_icons.py
"""
from __future__ import annotations

import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageOps

ROOT = Path(__file__).resolve().parent.parent
ICONS_DIR = ROOT / "docs" / "toolbox" / "ai_toolbox" / "assets" / "icons"
STEM = "ai-toolbox"
SIZES = (16, 32, 48, 64, 128, 256)
BASE = 1024
BG = (18, 26, 46, 255)        # #121A2E deep indigo
BORDER = (38, 49, 77, 255)    # #26314D subtle ring
C1 = (62, 230, 200)           # #3EE6C8 teal
C2 = (122, 92, 255)           # #7A5CFF violet

# (center x, center y, radius) as fractions of BASE — big spark lower-left,
# small spark top-right, tiny spark top-left.
SPARKS = ((0.470, 0.545, 0.300), (0.735, 0.275, 0.115), (0.255, 0.235, 0.055))


def _astroid(cx: float, cy: float, radius: float,
             steps: int = 720) -> list[tuple[int, int]]:
    """4-point sparkle outline: x = cx + r·cos³t, y = cy + r·sin³t."""
    pts: list[tuple[int, int]] = []
    for i in range(steps):
        t = 2.0 * math.pi * i / steps
        pts.append((round(cx + radius * math.cos(t) ** 3),
                    round(cy + radius * math.sin(t) ** 3)))
    return pts


def _spark_points(scale: int, steps: int = 720) -> list[list[tuple[int, int]]]:
    """All sparkle outlines scaled to a canvas of ``scale`` px."""
    return [_astroid(scale * fx, scale * fy, scale * fr, steps)
            for fx, fy, fr in SPARKS]


def render_master() -> Image.Image:
    """Draw the 1024 px master logo (rounded background, transparent corners)."""
    spark = Image.new("L", (BASE, BASE), 0)
    draw = ImageDraw.Draw(spark)
    for pts in _spark_points(BASE):
        draw.polygon(pts, fill=255)
    gradient = ImageOps.colorize(
        Image.linear_gradient("L").resize((BASE, BASE), Image.Resampling.BILINEAR),
        C1, C2).convert("RGBA")
    master = Image.new("RGBA", (BASE, BASE), (0, 0, 0, 0))
    ImageDraw.Draw(master).rounded_rectangle(
        (0, 0, BASE - 1, BASE - 1), radius=230, fill=BG, outline=BORDER,
        width=14)
    master.paste(gradient, (0, 0), spark)
    return master


def write_svg(path: Path) -> None:
    """Vector reference of the same logo (rounded rect + sparkle paths)."""
    paths = []
    for pts in _spark_points(BASE, steps=96):
        d = "M " + " L ".join(f"{x} {y}" for x, y in pts) + " Z"
        paths.append(f'  <path d="{d}" fill="url(#grad)"/>')
    svg = (
        '<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" '
        'viewBox="0 0 1024 1024">\n'
        "  <title>AI Toolbox — independent logo (AI spark)</title>\n"
        "  <defs>\n"
        '    <linearGradient id="grad" x1="0" y1="0" x2="0" y2="1">\n'
        '      <stop offset="0" stop-color="#3EE6C8"/>\n'
        '      <stop offset="1" stop-color="#7A5CFF"/>\n'
        "    </linearGradient>\n"
        "  </defs>\n"
        '  <rect width="1024" height="1024" rx="230" fill="#121A2E" '
        'stroke="#26314D" stroke-width="14"/>\n'
        + "\n".join(paths) + "\n</svg>\n")
    path.write_text(svg, encoding="utf-8")


def main() -> int:
    master = render_master()
    ICONS_DIR.mkdir(parents=True, exist_ok=True)
    written: list[Path] = []
    for size in SIZES:
        dst = ICONS_DIR / f"{STEM}-{size}.png"
        master.resize((size, size), Image.Resampling.LANCZOS).save(
            dst, "PNG", optimize=True)
        written.append(dst)
    ico = ICONS_DIR / f"{STEM}.ico"
    master.save(ico, format="ICO", sizes=[(s, s) for s in SIZES])
    written.append(ico)
    icns = ICONS_DIR / f"{STEM}.icns"
    master.save(icns, format="ICNS")  # macOS app icon
    written.append(icns)
    svg = ICONS_DIR / f"{STEM}.svg"
    write_svg(svg)
    written.append(svg)
    print(f"Generated {len(written)} independent logo files:")
    for p in written:
        print(f"  {p.relative_to(ROOT)}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
