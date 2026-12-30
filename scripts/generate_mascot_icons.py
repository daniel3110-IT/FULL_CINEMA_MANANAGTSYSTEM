#!/usr/bin/env python3
"""Generate runtime icon derivatives from the authoritative mascot reference.

Single source of truth: ``app/media/marketing/mascots/new_reference/``
(never modified by this script). Outputs:

* ``dev_and_test/cinema_containercontrol_py/assets/icons/`` — Container Control icons
* ``app/media/marketing/mascots/runtime/``         — general runtime mascot icons
* ``app/media/marketing/mascots/{comic,kids,reference-templates}/`` — replaces
  the retired CineOwl SVG assets with the new mascot graphics.

The AI Toolbox has its OWN independent logo (``scripts/generate_ai_toolbox_icons.py``)
— this mascot script does NOT touch ``docs/toolbox/ai_toolbox/assets/icons/``.

Icon set per app: PNG 16/32/48/64/128/256 px plus a multi-resolution .ico.

Run:  python3 scripts/generate_mascot_icons.py
"""
from __future__ import annotations

import base64
import io
from pathlib import Path

from PIL import Image, ImageChops, ImageDraw

ROOT = Path(__file__).resolve().parent.parent
REF = ROOT / "app" / "media" / "marketing" / "mascots" / "new_reference"
RUNTIME = ROOT / "app" / "media" / "marketing" / "mascots" / "runtime"
CC_DIR = ROOT / "dev_and_test" / "cinema_containercontrol_py" / "assets" / "icons"

SIZES = (16, 32, 48, 64, 128, 256)
BASE = 512  # master canvas size before downscaling
SLATE = (26, 34, 45)  # #1A222D — mascot background token


def _rounded_bg(size: int, radius: int) -> Image.Image:
    """Dark slate rounded-square canvas."""
    img = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    draw = ImageDraw.Draw(img)
    draw.rounded_rectangle((0, 0, size - 1, size - 1), radius=radius, fill=SLATE + (255,))
    return img


def _sprite_on_canvas(sprite_path: Path, fill_ratio: float = 0.86) -> Image.Image:
    """Composite an RGBA sprite (transparent bg) onto a rounded slate canvas."""
    canvas = _rounded_bg(BASE, radius=96)
    sprite = Image.open(sprite_path).convert("RGBA")
    limit = int(BASE * fill_ratio)
    scale = min(limit / sprite.width, limit / sprite.height)
    resized = sprite.resize(
        (max(1, round(sprite.width * scale)), max(1, round(sprite.height * scale))),
        Image.Resampling.LANCZOS,
    )
    x = (BASE - resized.width) // 2
    y = (BASE - resized.height) // 2
    canvas.alpha_composite(resized, (x, y))
    return canvas


def _quadrant_crop(sheet_path: Path, col: int, row: int,
                   cols: int = 2, rows: int = 2) -> Image.Image:
    """Crop one quadrant of the reference sheet and trim to the artwork bbox."""
    sheet = Image.open(sheet_path).convert("RGB")
    qw, qh = sheet.width // cols, sheet.height // rows
    quad = sheet.crop((col * qw, row * qh, (col + 1) * qw, (row + 1) * qh))
    bg = Image.new("RGB", quad.size, SLATE)
    diff = ImageChops.difference(quad, bg).convert("L")
    bbox = diff.point(lambda v: 255 if v > 24 else 0).getbbox()
    if not bbox:
        return quad.resize((BASE, BASE), Image.Resampling.LANCZOS).convert("RGBA")
    x0, y0, x1, y1 = bbox
    side = int(max(x1 - x0, y1 - y0) * 1.10)  # 10% breathing room
    cx, cy = (x0 + x1) // 2, (y0 + y1) // 2
    left = max(0, min(quad.width - side, cx - side // 2))
    top = max(0, min(quad.height - side, cy - side // 2))
    crop = quad.crop((left, top, left + side, top + side))
    return crop.resize((BASE, BASE), Image.Resampling.LANCZOS).convert("RGBA")


def _export_set(master: Image.Image, out_dir: Path, stem: str) -> list[Path]:
    """Write PNG derivatives (all SIZES) + multi-resolution .ico for one icon."""
    out_dir.mkdir(parents=True, exist_ok=True)
    written: list[Path] = []
    for size in SIZES:
        dst = out_dir / f"{stem}-{size}.png"
        master.resize((size, size), Image.Resampling.LANCZOS).save(dst, "PNG", optimize=True)
        written.append(dst)
    ico = out_dir / f"{stem}.ico"
    master.save(ico, format="ICO", sizes=[(s, s) for s in SIZES])
    written.append(ico)
    return written


def _svg_wrapper(png_bytes: bytes, title: str) -> str:
    """Wrap a PNG as an SVG <image> so legacy .svg references render the new mascot."""
    b64 = base64.b64encode(png_bytes).decode("ascii")
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512" '
        'viewBox="0 0 512 512">\n'
        f"  <title>{title}</title>\n"
        f'  <image width="512" height="512" href="data:image/png;base64,{b64}"/>\n'
        "</svg>\n"
    )


def _png_bytes(img: Image.Image) -> bytes:
    buf = io.BytesIO()
    img.save(buf, "PNG", optimize=True)
    return buf.getvalue()


def _palette_swatch_svg() -> str:
    """Color swatch sheet for the CINEHAUS lynx mascot palette."""
    tokens = [
        ("#1A222D", "background"), ("#0F172A", "suit dark"),
        ("#1E293B", "suit light"), ("#D4AF37", "gold"),
        ("#F3D06B", "gold light"), ("#F8FAFC", "shirt"),
        ("#D99B66", "fur"), ("#F3E5D8", "chest"), ("#111827", "outline"),
    ]
    rects = []
    for i, (hexv, label) in enumerate(tokens):
        x, y = 12 + (i % 5) * 72, 14 + (i // 5) * 76
        rects.append(
            f'  <rect x="{x}" y="{y}" width="60" height="46" rx="6" fill="{hexv}" '
            'stroke="#2A2E3F"/>\n'
            f'  <text x="{x}" y="{y + 60}" fill="#E8E6F0" font-family="sans-serif" '
            f'font-size="8">{label}</text>'
        )
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" width="380" height="176" '
        'viewBox="0 0 380 176">\n'
        "  <title>CINEHAUS mascot palette</title>\n"
        '  <rect width="380" height="176" fill="#1A222D"/>\n'
        + "\n".join(rects) + "\n</svg>\n"
    )


def main() -> int:
    sheet = REF / "cinehaus_mascot_reference_sheet.png"
    usher = REF / "lynx_01_usher.png"
    gastro = REF / "lynx_02_gastronomy.png"
    vip = REF / "lynx_03_vip_gala.png"
    horror = REF / "lynx_04_horror.png"
    for req in (sheet, usher, gastro, vip, horror):
        if not req.is_file():
            print(f"MISSING reference asset: {req}")
            return 1

    written: list[Path] = []

    # --- App icon: Cinema Container Control (usher sprite on slate tile) ---
    cc_master = _sprite_on_canvas(usher)
    written += _export_set(cc_master, CC_DIR, "cinema-container-control")

    # --- AI Toolbox uses its OWN independent logo (generate_ai_toolbox_icons.py)
    # --- General runtime derivatives (all mascot variants) -----------------
    bust = _quadrant_crop(sheet, col=1, row=1)
    runtime_masters = {
        "mascot-cinehaus-usher": _sprite_on_canvas(usher),
        "mascot-cinehaus-gastronomy": _sprite_on_canvas(gastro),
        "mascot-cinehaus-vip-gala": _sprite_on_canvas(vip),
        "mascot-cinehaus-horror": _sprite_on_canvas(horror),
        "mascot-cinehaus-bust-ring": bust,
    }
    for stem, master in runtime_masters.items():
        for size in (64, 128, 256, 512):
            dst = RUNTIME / f"{stem}-{size}.png"
            dst.parent.mkdir(parents=True, exist_ok=True)
            master.resize((size, size), Image.Resampling.LANCZOS).save(
                dst, "PNG", optimize=True)
            written.append(dst)

    # --- Replace retired CineOwl SVG assets with new mascot graphics -------
    ref_tpl = ROOT / "app" / "media" / "marketing" / "mascots" / "reference-templates"
    comic = ROOT / "app" / "media" / "marketing" / "mascots" / "comic"
    kids = ROOT / "app" / "media" / "marketing" / "mascots" / "kids"
    replacements = {
        ref_tpl / "mascot-owl-reference-front.svg": (
            "CINEHAUS mascot — usher reference", _png_bytes(cc_master)
        ),
        ref_tpl / "mascot-owl-expressions.svg": (
            "CINEHAUS mascot — pose sheet",
            _png_bytes(_quadrant_crop(sheet, col=0, row=0)),
        ),
        comic / "mascot-owl-comic-action-pose1.svg": (
            "CINEHAUS mascot — usher comic pose", _png_bytes(cc_master)
        ),
        kids / "mascot-owl-kids-friendly.svg": (
            "CINEHAUS mascot — friendly popcorn pose",
            _png_bytes(_sprite_on_canvas(gastro)),
        ),
    }
    for dst, (title, png) in replacements.items():
        dst.parent.mkdir(parents=True, exist_ok=True)
        dst.write_text(_svg_wrapper(png, title), encoding="utf-8")
        written.append(dst)
    sw = ref_tpl / "mascot-owl-color-swatches.svg"
    sw.write_text(_palette_swatch_svg(), encoding="utf-8")
    written.append(sw)

    print(f"Generated {len(written)} files:")
    for p in written:
        print(f"  {p.relative_to(ROOT)}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
