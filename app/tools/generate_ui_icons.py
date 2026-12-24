#!/usr/bin/env python3
"""CINEHAUS - Rev. 64 deterministic UI icon/badge generator (Tier-1, S15).

Writes crisp standalone SVG badges into dev_and_test/assets/dev_test_media/cinema_assets/badges/:
  tier_bronze|silver|gold|platinum.svg   loyalty tier badges (hexagon + stars)
  badge_imax|badge_3d|badge_ov|badge_omu|badge_de.svg   format pills
  fsk_0|fsk_6|fsk_12|fsk_16|fsk_18.svg   colour-coded age badges
  badge_classic|badge_collection.svg     catalog markers
  badge_watchlist|badge_journal|badge_group.svg   member-area icons

Stdlib only, deterministic, no external hotlinks.

Usage:
  python3 app/tools/generate_ui_icons.py [--out=DIR]
"""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import asset_catalog as cat  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent.parent
DEFAULT_OUT = ROOT / "dev_and_test" / "assets" / "dev_test_media" / "cinema_assets" / "badges"

FONT = 'font-family="system-ui, sans-serif"'

TIERS = [
    ("bronze", "#cd7f32", "#8a5420", 1),
    ("silver", "#c0c0c0", "#7d7d7d", 2),
    ("gold", "#ffd700", "#b8860b", 3),
    ("platinum", "#e5e4e2", "#8fa3b8", 4),
]

FORMATS = [
    ("badge_imax", "IMAX", "#0066cc"),
    ("badge_3d", "3D", "#cc0000"),
    ("badge_ov", "OV", "#008f4c"),
    ("badge_omu", "OmU", "#008f4c"),
    ("badge_de", "DE", "#4a4a4a"),
]


def pill_svg(label: str, bg: str, fg: str = "#ffffff") -> str:
    w = max(96, len(label) * 15 + 42)
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} 48" width="{w}" '
        f'height="48" role="img" aria-label="{label}">'
        f'<rect width="{w}" height="48" rx="24" fill="{bg}"/>'
        f'<text x="{w // 2}" y="32" text-anchor="middle" {FONT} font-size="22" '
        f'font-weight="700" fill="{fg}">{label}</text></svg>\n'
    )


def tier_svg(color: str, dark: str, stars: int) -> str:
    star_row = []
    total = stars * 22
    start = 48 - total // 2 + 11
    for i in range(stars):
        star_row.append(f'<circle cx="{start + i * 22}" cy="62" r="6" fill="#ffffff"/>')
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96" width="96" '
        'height="96" role="img" aria-label="Loyalty tier">'
        f'<path d="M48 4 L86 26 L86 70 L48 92 L10 70 L10 26 Z" fill="{color}" '
        f'stroke="{dark}" stroke-width="4"/>'
        f'<path d="M48 14 L77 31 L77 65 L48 82 L19 65 L19 31 Z" fill="none" '
        f'stroke="{dark}" stroke-opacity="0.55" stroke-width="2"/>'
        f'<text x="48" y="48" text-anchor="middle" {FONT} font-size="24" '
        f'font-weight="800" fill="{dark}">C</text>'
        + "".join(star_row)
        + "</svg>\n"
    )


def fsk_svg(value: int) -> str:
    color = cat.fsk_color(value)
    label = cat.fsk_label(value)
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 56" width="120" '
        f'height="56" role="img" aria-label="{label}">'
        f'<rect width="120" height="56" rx="8" fill="{color}"/>'
        f'<text x="60" y="38" text-anchor="middle" {FONT} font-size="26" '
        f'font-weight="700" fill="#ffffff">{label}</text></svg>\n'
    )


def square_icon(body: str, label: str) -> str:
    return (
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" width="64" '
        f'height="64" role="img" aria-label="{label}">{body}</svg>\n'
    )


def catalog_icons() -> dict[str, str]:
    """Catalog + member-area marker icons (64x64 line-art SVGs)."""
    icons: dict[str, str] = {}
    icons["badge_classic"] = square_icon(
        '<rect x="6" y="18" width="52" height="34" rx="6" fill="#d4a017"/>'
        f'<text x="32" y="41" text-anchor="middle" {FONT} font-size="13" '
        'font-weight="700" fill="#2a1c00">KLASSIKER</text>',
        "Klassiker badge",
    )
    icons["badge_collection"] = square_icon(
        '<rect x="8" y="12" width="12" height="42" rx="2" fill="#7c3aed"/>'
        '<rect x="24" y="12" width="12" height="42" rx="2" fill="#a855f7"/>'
        '<rect x="40" y="12" width="12" height="42" rx="2" fill="#c084fc"/>',
        "Kollektion badge",
    )
    icons["badge_watchlist"] = square_icon(
        '<path d="M32 10 C22 10 17 18 17 27 L15 40 L49 40 L47 27 '
        'C47 18 42 10 32 10 Z" fill="none" stroke="#f59e0b" stroke-width="4"/>'
        '<circle cx="32" cy="48" r="5" fill="#f59e0b"/>',
        "Merkliste badge",
    )
    icons["badge_journal"] = square_icon(
        '<rect x="12" y="8" width="40" height="48" rx="4" fill="none" '
        'stroke="#38bdf8" stroke-width="4"/>'
        '<line x1="20" y1="20" x2="44" y2="20" stroke="#38bdf8" stroke-width="3"/>'
        '<line x1="20" y1="30" x2="44" y2="30" stroke="#38bdf8" stroke-width="3"/>'
        '<line x1="20" y1="40" x2="36" y2="40" stroke="#38bdf8" stroke-width="3"/>',
        "Film-Journal badge",
    )
    icons["badge_group"] = square_icon(
        '<circle cx="20" cy="22" r="8" fill="#22c55e"/>'
        '<circle cx="44" cy="22" r="8" fill="#22c55e"/>'
        '<circle cx="32" cy="34" r="9" fill="#16a34a"/>'
        '<path d="M8 54 C8 44 14 40 20 40 L44 40 C50 40 56 44 56 54 Z" fill="#22c55e"/>',
        "Gruppenkino badge",
    )
    return icons


def main(argv: list[str]) -> int:
    out_dir = DEFAULT_OUT
    custom_out = False
    for arg in argv[1:]:
        if arg.startswith("--out="):
            out_dir = Path(arg.split("=", 1)[1])
            custom_out = True
        else:
            print(f"Unknown argument: {arg}", file=sys.stderr)
            return 2
    out_dir.mkdir(parents=True, exist_ok=True)
    files: dict[str, str] = {}
    for name, color, dark, stars in TIERS:
        files[f"tier_{name}.svg"] = tier_svg(color, dark, stars)
    for name, label, color in FORMATS:
        files[f"{name}.svg"] = pill_svg(label, color)
    for value in (0, 6, 12, 16, 18):
        files[f"fsk_{value}.svg"] = fsk_svg(value)
    for name, svg in catalog_icons().items():
        files[f"{name}.svg"] = svg
    entries: list[dict[str, object]] = []
    for fname in sorted(files):
        path = out_dir / fname
        path.write_text(files[fname], encoding="utf-8")
        entries.append({"file": fname, "bytes": path.stat().st_size,
                        "sha256": cat.sha256_file(path)})
        print(f"OK  {fname:28s} {path.stat().st_size:5d} B")
    cat.update_manifest("badges", entries,
                        out_dir.parent if custom_out else cat.DEV_TEST_MEDIA_ROOT)
    print(f"── {len(entries)} badge(s) -> {out_dir} (manifest updated) ──")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))

