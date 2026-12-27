#!/usr/bin/env python3
"""CINEHAUS - Rev. 104 deterministic gallery artwork (Tier-1 asset pipeline).

Generates cinema-themed SVG illustrations (1600x900, 16:9) for the public
photo gallery (app/media/gallery/, auto-discovered by includes/gallery.php):

  Grand_Foyer.svg          Projector_Beam.svg      VIP_Lounge.svg
  Popcorn_Concessions.svg  Film_Reel.svg           Retro_Ticket.svg
  Clapperboard.svg         Cinema_Marquee.svg

Deterministic, stdlib only, offline, no external hotlinks. Uses the dark
CineHouse brand palette (crimson -> amber -> champagne gold on obsidian).

Usage:
  python3 app/tools/generate_gallery_art.py [--out=DIR] [--list]
"""

from __future__ import annotations

import math
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DEFAULT_OUT = ROOT / "media" / "gallery"

W, H = 1600, 900
BG = "#090a0f"
GOLD = "#e5c158"
CRIMSON = "#ff2a5f"
AMBER = "#ff8c00"
TEXT = "#eef1f8"
MUTED = "#9aa3b5"


def _open(label: str) -> list[str]:
    safe = label.replace("&", "&amp;").replace('"', "&quot;")
    return [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W} {H}" '
        f'width="{W}" height="{H}" role="img" aria-label="{safe}">'
    ]


def _close(parts: list[str]) -> str:
    parts.append(
        f'<text x="{W - 48}" y="52" text-anchor="end" font-family="system-ui, sans-serif" '
        f'font-size="20" letter-spacing="7" fill="{GOLD}" opacity=".85">CINEHAUS</text>'
    )
    parts.append("</svg>")
    return "\n".join(parts) + "\n"


def _bulb_row(parts: list[str], x0: int, y: int, x1: int, step: int, r: int = 8) -> None:
    x = x0
    while x <= x1:
        parts.append(f'<circle cx="{x}" cy="{y}" r="{r}" fill="{GOLD}" opacity=".95"/>')
        x += step


def art_foyer() -> str:
    p = _open("Grand Foyer & Architekturlicht")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#16203a"/><stop offset="1" stop-color="#070a12"/>'
             '</linearGradient>'
             '<radialGradient id="lamp" cx="50%" cy="50%" r="50%">'
             f'<stop offset="0" stop-color="{GOLD}" stop-opacity=".85"/>'
             f'<stop offset="1" stop-color="{GOLD}" stop-opacity="0"/>'
             '</radialGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    for cx, r in ((300, 190), (650, 240), (1000, 240), (1320, 190)):
        p.append(f'<circle cx="{cx}" cy="150" r="{r}" fill="url(#lamp)" opacity=".5"/>')
        p.append(f'<circle cx="{cx}" cy="150" r="24" fill="{GOLD}" opacity=".9"/>')
    p.append('<rect x="90" y="150" width="46" height="560" fill="#0f1526"/>')
    p.append(f'<rect x="{W - 136}" y="150" width="46" height="560" fill="#0f1526"/>')
    p.append('<polygon points="0,900 470,430 1130,430 1600,900" fill="#0c1120"/>')
    for dx in range(-3, 4):
        xb = 800 + dx * 250
        p.append(f'<line x1="{800 + dx * 42}" y1="430" x2="{xb}" y2="900" '
                 f'stroke="#24304f" stroke-width="3" opacity=".7"/>')
    p.append('<rect x="470" y="430" width="660" height="10" fill="#24304f"/>')
    for x in (320, 720, 1120):
        p.append(f'<rect x="{x}" y="610" width="230" height="66" rx="20" fill="#232f46"/>')
        p.append(f'<rect x="{x + 20}" y="676" width="190" height="10" fill="#1a2338"/>')
    return _close(p)


def art_projector() -> str:
    p = _open("Projektionsstrahl im Kinosaal")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#06070c"/><stop offset="1" stop-color="#0b0e18"/>'
             '</linearGradient>'
             '<linearGradient id="beam" x1="1" y1="0" x2="0" y2="0">'
             '<stop offset="0" stop-color="#ffe3a8" stop-opacity=".42"/>'
             '<stop offset="1" stop-color="#ffe3a8" stop-opacity=".04"/>'
             '</linearGradient>'
             '<radialGradient id="screen" cx="50%" cy="45%" r="70%">'
             '<stop offset="0" stop-color="#f5f8ff" stop-opacity=".95"/>'
             '<stop offset="1" stop-color="#aebfff" stop-opacity=".12"/>'
             '</radialGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    p.append('<rect x="150" y="170" width="580" height="330" rx="10" fill="url(#screen)" '
             'stroke="#3a4560" stroke-width="4"/>')
    p.append('<polygon points="1296,182 760,175 760,495 1296,288" fill="url(#beam)"/>')
    p.append('<rect x="1230" y="110" width="170" height="82" rx="10" fill="#0e1220" '
             'stroke="#2a3556" stroke-width="3"/>')
    p.append(f'<circle cx="1216" cy="164" r="15" fill="{GOLD}"/>')
    for x, y, r in ((1160, 250, 3), (1050, 300, 2), (960, 330, 4), (900, 380, 2),
                    (1120, 360, 3), (830, 420, 2), (990, 250, 2)):
        p.append(f'<circle cx="{x}" cy="{y}" r="{r}" fill="#fff3d6" opacity=".55"/>')
    for row, (yy, col) in enumerate(((590, "#0c1019"), (680, "#101521"),
                                     (770, "#131a28"), (860, "#171f30"))):
        p.append(f'<rect x="0" y="{yy}" width="{W}" height="96" fill="{col}"/>')
        for sx in range(60 + row * 30, W - 60, 150):
            p.append(f'<rect x="{sx}" y="{yy - 44}" width="96" height="120" rx="28" '
                     f'fill="{col}"/>')
    return _close(p)


def art_vip() -> str:
    p = _open("VIP Lounge & Recliner")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#251536"/><stop offset="1" stop-color="#0b0714"/>'
             '</linearGradient>'
             '<radialGradient id="glow" cx="50%" cy="50%" r="50%">'
             f'<stop offset="0" stop-color="{GOLD}" stop-opacity=".55"/>'
             f'<stop offset="1" stop-color="{GOLD}" stop-opacity="0"/>'
             '</radialGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    p.append('<circle cx="1200" cy="280" r="240" fill="url(#glow)"/>')
    p.append('<rect x="1150" y="150" width="8" height="420" fill="#3a2f55"/>')
    p.append(f'<circle cx="1154" cy="140" r="34" fill="{GOLD}" opacity=".9"/>')
    for x in (240, 760):
        p.append(f'<path d="M{x},560 q0,-90 80,-90 l60,0 q80,0 80,90 l0,170 '
                 f'q0,30 -30,30 l-160,0 q-30,0 -30,-30 z" fill="#2a2140" '
                 f'stroke="#5b5480" stroke-width="4"/>')
        p.append(f'<rect x="{x + 60}" y="470" width="140" height="56" rx="22" '
                 f'fill="#3a2c5c"/>')
        p.append(f'<rect x="{x + 24}" y="690" width="172" height="26" rx="12" fill="#1c1530"/>')
    p.append('<rect x="580" y="600" width="110" height="14" rx="6" fill="#4a3f6d"/>')
    p.append('<rect x="626" y="614" width="18" height="120" fill="#4a3f6d"/>')
    p.append(f'<rect x="612" y="548" width="46" height="56" rx="6" fill="{AMBER}" opacity=".9"/>')
    p.append('<line x1="635" y1="548" x2="635" y2="500" stroke="#ffd9a0" stroke-width="5"/>')
    p.append(f'<rect x="0" y="760" width="{W}" height="140" fill="#080611" opacity=".8"/>')
    return _close(p)


def art_popcorn() -> str:
    p = _open("Popcorn & Concessions")
    p.append('<defs>'
             '<radialGradient id="bg" cx="45%" cy="30%" r="90%">'
             '<stop offset="0" stop-color="#3a1d08"/><stop offset="1" stop-color="#0a0609"/>'
             '</radialGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    p.append(f'<polygon points="620,470 904,470 962,850 562,850" fill="{CRIMSON}"/>')
    for i in range(4):
        x1 = 660 + i * 72
        p.append(f'<polygon points="{x1},470 {x1 + 30},470 {x1 + 12 + i * 6},850 '
                 f'{x1 - 20 + i * 6},850" fill="#ffffff" opacity=".82"/>')
    p.append('<ellipse cx="762" cy="470" rx="142" ry="26" fill="#8f1730"/>')
    for cx, cy, r in ((650, 420, 34), (720, 392, 40), (800, 400, 36), (870, 428, 32),
                      (690, 350, 30), (770, 336, 34), (840, 356, 28), (600, 452, 24),
                      (920, 452, 26), (735, 300, 22), (810, 296, 22)):
        p.append(f'<circle cx="{cx}" cy="{cy}" r="{r}" fill="#f7d070"/>')
        p.append(f'<circle cx="{cx - r // 3}" cy="{cy - r // 3}" r="{r // 3}" '
                 f'fill="#ffe9a8" opacity=".8"/>')
    p.append('<rect x="1090" y="540" width="140" height="240" rx="14" fill="#1f3b8a"/>')
    p.append('<rect x="1078" y="512" width="164" height="34" rx="16" fill="#e9edf7"/>')
    p.append('<line x1="1180" y1="512" x2="1226" y2="420" stroke="#e9edf7" stroke-width="12"/>')
    p.append(f'<rect x="1090" y="628" width="140" height="44" fill="{AMBER}" opacity=".9"/>')
    for cx, cy in ((330, 250), (1280, 320), (420, 640), (1420, 640)):
        p.append(f'<path d="M{cx},{cy - 26} l8,18 l18,8 l-18,8 l-8,18 l-8,-18 '
                 f'l-18,-8 l18,-8 z" fill="{GOLD}" opacity=".8"/>')
    return _close(p)


def art_reel() -> str:
    p = _open("Filmreel & Filmstreifen")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#101a2e"/><stop offset="1" stop-color="#080a12"/>'
             '</linearGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    cx, cy = 620, 430
    p.append(f'<circle cx="{cx}" cy="{cy}" r="292" fill="none" stroke="{GOLD}" '
             f'stroke-width="14" opacity=".9"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="210" fill="none" stroke="#5b5480" stroke-width="6"/>')
    p.append(f'<circle cx="{cx}" cy="{cy}" r="42" fill="{GOLD}"/>')
    for k in range(5):
        ang = math.radians(k * 72 - 90)
        hx = int(cx + 132 * math.cos(ang))
        hy = int(cy + 132 * math.sin(ang))
        p.append(f'<circle cx="{hx}" cy="{hy}" r="54" fill="#0a0c14" '
                 f'stroke="{GOLD}" stroke-width="5"/>')
    p.append('<path d="M900,640 C1040,720 1160,780 1320,800 L1600,800 L1600,884 '
             'L1300,884 C1100,860 990,780 858,690 Z" fill="#171a24"/>')
    for i in range(11):
        sx = 950 + i * 60
        p.append(f'<rect x="{sx}" y="{int(712 + i * 12)}" width="20" height="20" rx="4" '
                 f'fill="#0a0c14"/>')
    p.append(f'<rect x="1594" y="800" width="6" height="84" fill="{CRIMSON}"/>')
    return _close(p)


def art_ticket() -> str:
    p = _open("Retro Kinoticket")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
             '<stop offset="0" stop-color="#1a1206"/><stop offset="1" stop-color="#080a0f"/>'
             '</linearGradient>'
             '<linearGradient id="tick" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#1b2544"/><stop offset="1" stop-color="#111730"/>'
             '</linearGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    p.append('<g transform="rotate(-5 800 450)">')
    p.append(f'<rect x="360" y="300" width="880" height="330" rx="26" fill="url(#tick)" '
             f'stroke="{GOLD}" stroke-width="5"/>')
    p.append(f'<line x1="1090" y1="316" x2="1090" y2="614" stroke="{GOLD}" '
             f'stroke-width="4" stroke-dasharray="14 12" opacity=".8"/>')
    p.append(f'<circle cx="1090" cy="300" r="28" fill="{BG}"/>')
    p.append(f'<circle cx="1090" cy="630" r="28" fill="{BG}"/>')
    p.append(f'<text x="420" y="380" font-family="system-ui, sans-serif" font-size="26" '
             f'letter-spacing="10" fill="{GOLD}">CINEHAUS</text>')
    p.append(f'<text x="420" y="470" font-family="Georgia, serif" font-weight="700" '
             f'font-size="76" fill="{TEXT}">KINOTICKET</text>')
    p.append(f'<text x="420" y="530" font-family="system-ui, sans-serif" font-size="26" '
             f'letter-spacing="4" fill="{MUTED}">SAAL 1 · REIHE 7 · PLATZ 12</text>')
    p.append(f'<text x="420" y="590" font-family="system-ui, sans-serif" font-size="24" '
             f'letter-spacing="8" fill="{CRIMSON}">ADMIT ONE</text>')
    for i, w in enumerate((6, 3, 8, 4, 3, 9, 5, 3, 7, 4, 8, 3, 6, 9, 4, 3, 8, 5, 3, 7)):
        p.append(f'<rect x="{1140 + i * 14}" y="360" width="{w}" height="210" fill="{TEXT}" '
                 f'opacity=".9"/>')
    p.append("</g>")
    return _close(p)


def art_clapper() -> str:
    p = _open("Filmklappe")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#141a2b"/><stop offset="1" stop-color="#07080d"/>'
             '</linearGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    p.append('<rect x="470" y="380" width="660" height="330" rx="18" fill="#12141d" '
             'stroke="#3a4560" stroke-width="5"/>')
    for i in range(3):
        p.append(f'<rect x="520" y="{448 + i * 70}" width="{560 - i * 90}" height="16" '
                 f'rx="8" fill="#2a3247"/>')
    p.append(f'<text x="520" y="670" font-family="ui-monospace, monospace" font-size="30" '
             f'fill="{GOLD}">SZENE 12 · TAKE 3</text>')
    p.append('<g transform="rotate(-12 470 360)">')
    p.append('<rect x="458" y="286" width="684" height="86" rx="14" fill="#171d31" '
             'stroke="#3a4560" stroke-width="5"/>')
    for i in range(8):
        x = 478 + i * 82
        color = GOLD if i % 2 == 0 else "#1d2438"
        p.append(f'<polygon points="{x},286 {x + 42},286 {x + 22},372 {x - 20},372" '
                 f'fill="{color}"/>')
    p.append("</g>")
    p.append(f'<circle cx="497" cy="380" r="16" fill="{GOLD}"/>')
    return _close(p)


def art_marquee() -> str:
    p = _open("Lichtspielhaus bei Nacht")
    p.append('<defs>'
             '<linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
             '<stop offset="0" stop-color="#0a1226"/><stop offset="1" stop-color="#04060b"/>'
             '</linearGradient></defs>')
    p.append(f'<rect width="{W}" height="{H}" fill="url(#bg)"/>')
    for x, y in ((180, 90), (420, 60), (1120, 80), (1420, 130), (760, 40), (980, 130)):
        p.append(f'<circle cx="{x}" cy="{y}" r="3" fill="{TEXT}" opacity=".7"/>')
    p.append('<rect x="420" y="250" width="760" height="560" fill="#0d1220" '
             'stroke="#24304f" stroke-width="4"/>')
    p.append('<polygon points="620,810 520,340 560,340 660,810" fill="#ffe3a8" opacity=".10"/>')
    p.append('<polygon points="980,810 1080,340 1040,340 940,810" fill="#ffe3a8" opacity=".10"/>')
    p.append(f'<rect x="440" y="320" width="720" height="150" rx="12" fill="#151d34" '
             f'stroke="{GOLD}" stroke-width="5"/>')
    _bulb_row(p, 462, 320, 1138, 44, 7)
    _bulb_row(p, 462, 470, 1138, 44, 7)
    p.append(f'<text x="800" y="420" text-anchor="middle" font-family="Georgia, serif" '
             f'font-weight="700" font-size="74" letter-spacing="16" fill="{TEXT}">CINEHAUS</text>')
    p.append('<rect x="680" y="570" width="240" height="240" fill="#1a2338"/>')
    p.append('<line x1="800" y1="570" x2="800" y2="810" stroke="#0d1220" stroke-width="6"/>')
    p.append('<polygon points="640,810 960,810 1040,900 560,900" fill="#7a1024"/>')
    p.append(f'<rect x="660" y="806" width="280" height="12" fill="{CRIMSON}"/>')
    return _close(p)


ARTWORKS = {
    "Grand_Foyer.svg": art_foyer,
    "Projector_Beam.svg": art_projector,
    "VIP_Lounge.svg": art_vip,
    "Popcorn_Concessions.svg": art_popcorn,
    "Film_Reel.svg": art_reel,
    "Retro_Ticket.svg": art_ticket,
    "Clapperboard.svg": art_clapper,
    "Cinema_Marquee.svg": art_marquee,
}


def main(argv: list[str]) -> int:
    if "--list" in argv[1:]:
        for name in ARTWORKS:
            print(name)
        return 0
    out_dir = DEFAULT_OUT
    for arg in argv[1:]:
        if arg.startswith("--out="):
            out_dir = Path(arg.split("=", 1)[1])
        else:
            print(f"Unknown argument: {arg}", file=sys.stderr)
            return 2
    out_dir.mkdir(parents=True, exist_ok=True)
    for name, builder in ARTWORKS.items():
        path = out_dir / name
        path.write_text(builder(), encoding="utf-8")
        print(f"OK  {name:26s} {path.stat().st_size:6d} B (svg)")
    print(f"-- {len(ARTWORKS)} artwork(s) -> {out_dir}")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
