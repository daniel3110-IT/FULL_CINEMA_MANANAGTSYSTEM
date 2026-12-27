#!/usr/bin/env python3
"""gallery_gen_photocraft.py - Rev. 103: deterministic PhotoCraft showcase SVGs.

Generates 14 cinematic showcase cards under app/assets/img/photocraft/.
All cards are original Tier-1 vector artwork (gradient scenes + silhouettes),
representing photorealistic impressions of every multiplex area.

Tier 1 deterministic code-first (AGENTS.md §12.2) — stdlib only, idempotent.
Usage: python3 dev_and_test/tools_dev/gallery_gen_photocraft.py
"""
import pathlib

# id, caption, top gradient colour, bottom colour, accent, motif
ITEMS = [
    ("foyer_grand", "Grand Foyer & Architekturlicht", "#1b2740", "#0a0d16", "#e8a33d", "foyer"),
    ("kiosk_tickets", "Digitale Ticket-Kiosks", "#16324a", "#0a0d16", "#4fc3f7", "kiosk"),
    ("lounge_waiting", "Warte-Lounge & Sitzinseln", "#242040", "#0a0d16", "#b48cff", "lounge"),
    ("imax_atmos", "IMAX / Dolby Atmos Saal", "#1a1440", "#08060f", "#8f7bff", "screen"),
    ("vip_recliner", "VIP Recliner Lounge", "#3a1f2b", "#12080c", "#e8a33d", "recliner"),
    ("concessions_popcorn", "Concessions Popcorn-Bar", "#4a2c12", "#140a04", "#ffd166", "counter"),
    ("cocktail_bar", "Cocktail-Bar & Lounge", "#3c1436", "#10050f", "#ff6b9d", "bar"),
    ("merch_shop", "Merch- & Fan-Shop", "#143a3a", "#04100f", "#3ddc84", "shelf"),
    ("arcade_gaming", "Arcade & Gaming-Zone", "#22103e", "#08040f", "#00e5ff", "arcade"),
    ("kids_clown", "Clown- & Kinder-Lounge", "#3d2a4a", "#120a18", "#ffb703", "stage"),
    ("projection_booth", "Laser-Vorführraum", "#101c26", "#04080b", "#4fc3f7", "beam"),
    ("dcp_server_racks", "DCP-Server & Sound-Racks", "#141a24", "#05070a", "#3ddc84", "rack"),
    ("redcarpet_premiere", "Red-Carpet-Premiere", "#3a0d14", "#120306", "#ff3b4e", "carpet"),
    ("staff_operations", "Staff-Betrieb", "#122334", "#050d14", "#e8a33d", "team"),
]


def motif(kind, accent):
    if kind == "screen":
        return (
            '<rect x="230" y="120" width="740" height="330" rx="10" fill="#cfd6ff" opacity=".92"/>'
            '<rect x="230" y="120" width="740" height="330" rx="10" fill="url(#sh)"/>'
            '<circle cx="380" cy="130" r="20" fill="#8f7bff" opacity=".45"/>'
            '<circle cx="600" cy="130" r="26" fill="#8f7bff" opacity=".6"/>'
            '<circle cx="820" cy="130" r="20" fill="#8f7bff" opacity=".45"/>'
            '<path d="M140,690 L240,560 L960,560 L1060,690 Z" fill="#1e1838"/>'
        )
    if kind == "beam":
        return (
            '<rect x="80" y="140" width="420" height="260" rx="12" fill="#16202c" stroke="#4a5578" stroke-width="2"/>'
            '<circle cx="290" cy="250" r="52" fill="#4fc3f7" opacity=".85"/>'
            '<path d="M80,300 L1160,240 L1160,520 L80,360 Z" fill="' + accent + '" opacity=".22"/>'
            '<rect x="640" y="180" width="180" height="300" rx="10" fill="#182432" stroke="#4a5578" stroke-width="2"/>'
            '<circle cx="730" cy="260" r="16" fill="#3ddc84"/><circle cx="730" cy="330" r="16" fill="#e8a33d"/>'
        )
    if kind == "rack":
        return "".join(
            f'<rect x="{150 + i * 190}" y="160" width="150" height="360" rx="10" '
            f'fill="#111a22" stroke="#3a4a58" stroke-width="2"/>'
            f'<circle cx="{225 + i * 190}" cy="210" r="9" fill="#3ddc84"/>'
            f'<rect x="{170 + i * 190}" y="{250 + j * 60}" width="110" height="26" rx="4" '
            f'fill="#1d2b36"/>' for i in range(5) for j in range(4)
        )
    if kind == "carpet":
        return (
            '<rect x="410" y="430" width="380" height="260" fill="#8f1726"/>'
            '<rect x="360" y="330" width="480" height="110" rx="12" fill="#2a0a12"/>'
            '<circle cx="420" cy="250" r="46" fill="#ff3b4e" opacity=".85"/>'
            '<circle cx="780" cy="250" r="46" fill="#ff3b4e" opacity=".85"/>'
            '<circle cx="600" cy="190" r="34" fill="#ffb703" opacity=".9"/>'
            '<path d="M120,120 L260,420 L180,420 Z" fill="#ff3b4e" opacity=".18"/>'
            '<path d="M1080,120 L940,420 L1020,420 Z" fill="#ff3b4e" opacity=".18"/>'
        )
    if kind == "counter":
        return (
            '<rect x="120" y="420" width="960" height="150" rx="12" fill="#3a2412"/>'
            '<rect x="120" y="400" width="960" height="34" rx="8" fill="#5a3a1c"/>'
            '<circle cx="300" cy="330" r="52" fill="#ffd166"/><circle cx="480" cy="330" r="52" fill="#ffd166"/>'
            '<circle cx="660" cy="330" r="52" fill="#ffd166"/><circle cx="840" cy="330" r="52" fill="#ffd166"/>'
            '<rect x="180" y="160" width="840" height="110" rx="10" fill="#2a1a0c"/>'
        )
    if kind == "bar":
        return (
            '<rect x="100" y="430" width="1000" height="130" rx="12" fill="#2a1024"/>'
            '<rect x="200" y="210" width="800" height="140" rx="10" fill="#1e0a1a"/>'
            + "".join(
                f'<rect x="{240 + i * 130}" y="{270 + (i % 2) * 20}" width="34" height="70" rx="6" '
                f'fill="{accent}" opacity=".8"/>' for i in range(6)
            )
        )
    if kind == "arcade":
        return "".join(
            f'<rect x="{150 + i * 230}" y="240" width="150" height="330" rx="12" '
            f'fill="#180b2c" stroke="#4a2a78" stroke-width="2"/>'
            f'<rect x="{170 + i * 230}" y="270" width="110" height="90" rx="6" fill="{accent}" opacity=".75"/>'
            for i in range(4)
        )
    if kind == "stage":
        return (
            '<rect x="180" y="440" width="840" height="150" rx="10" fill="#3d2a4a"/>'
            '<circle cx="600" cy="300" r="80" fill="' + accent + '" opacity=".9"/>'
            '<circle cx="600" cy="290" r="22" fill="#2a1a30"/><circle cx="600" cy="330" r="14" fill="#2a1a30"/>'
            '<rect x="420" y="180" width="360" height="40" rx="8" fill="#2a1a30"/>'
        )
    if kind == "team":
        return "".join(
            f'<circle cx="{220 + i * 150}" cy="380" r="44" fill="#e8a33d" opacity=".85"/>'
            f'<rect x="{176 + i * 150}" y="430" width="88" height="150" rx="30" fill="#16283a"/>'
            for i in range(7)
        )
    if kind == "shelf":
        return (
            '<rect x="120" y="180" width="960" height="380" rx="10" fill="#0e2a2a"/>'
            + "".join(
                f'<rect x="{160 + i * 160}" y="{220 + (i % 2) * 170}" width="120" height="120" rx="8" '
                f'fill="{accent}" opacity=".45"/>' for i in range(6)
            )
        )
    if kind == "recliner":
        return "".join(
            f'<rect x="{140 + i * 320}" y="360" width="240" height="130" rx="26" fill="#5a2c3a"/>'
            f'<rect x="{140 + i * 320}" y="300" width="240" height="70" rx="26" fill="#7a3c4e"/>'
            for i in range(3)
        )
    if kind == "kiosk":
        return (
            '<rect x="160" y="200" width="200" height="400" rx="14" fill="#10334e" stroke="#4fc3f7" stroke-width="2"/>'
            '<rect x="500" y="200" width="200" height="400" rx="14" fill="#10334e" stroke="#4fc3f7" stroke-width="2"/>'
            '<rect x="840" y="200" width="200" height="400" rx="14" fill="#10334e" stroke="#4fc3f7" stroke-width="2"/>'
            '<rect x="185" y="240" width="150" height="110" rx="6" fill="#4fc3f7" opacity=".8"/>'
            '<rect x="525" y="240" width="150" height="110" rx="6" fill="#4fc3f7" opacity=".8"/>'
            '<rect x="865" y="240" width="150" height="110" rx="6" fill="#e8a33d" opacity=".8"/>'
        )
    return (
        '<rect x="100" y="420" width="1000" height="160" rx="16" fill="#232f46"/>'
        '<circle cx="260" cy="200" r="26" fill="' + accent + '" opacity=".8"/>'
        '<circle cx="600" cy="170" r="34" fill="' + accent + '" opacity=".85"/>'
        '<circle cx="940" cy="200" r="26" fill="' + accent + '" opacity=".8"/>'
        '<rect x="160" y="470" width="200" height="70" rx="20" fill="#33415f"/>'
        '<rect x="500" y="470" width="200" height="70" rx="20" fill="#33415f"/>'
        '<rect x="840" y="470" width="200" height="70" rx="20" fill="#33415f"/>'
    )


def card(item):
    iid, cap, c1, c2, accent, kind = item
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 760" role="img" aria-label="{cap}">'
        f'<defs><linearGradient id="bg" x1="0" y1="0" x2="0" y2="1">'
        f'<stop offset="0" stop-color="{c1}"/><stop offset="1" stop-color="{c2}"/>'
        f'</linearGradient><linearGradient id="sh" x1="0" y1="0" x2="1" y2="1">'
        f'<stop offset="0" stop-color="{accent}" stop-opacity=".25"/>'
        f'<stop offset="1" stop-color="{accent}" stop-opacity="0"/></linearGradient></defs>'
        f'<rect x="0" y="0" width="1200" height="760" fill="url(#bg)"/>'
        f'{motif(kind, accent)}'
        f'<rect x="0" y="640" width="1200" height="120" fill="#05070c" opacity=".72"/>'
        f'<text x="60" y="712" font-family="sans-serif" font-size="34" font-weight="700" '
        f'fill="#f2f4fa">{cap}</text>'
        f'<text x="1140" y="48" text-anchor="end" font-family="sans-serif" font-size="18" '
        f'fill="{accent}" opacity=".85">PhotoCraft · CINEHAUS</text>'
        f'</svg>'
    )


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    out = root / "app" / "assets" / "img" / "photocraft"
    out.mkdir(parents=True, exist_ok=True)
    for item in ITEMS:
        (out / f"{item[0]}.svg").write_text(card(item), encoding="utf-8")
    print("[gallery_gen_photocraft] ok:", len(ITEMS), "showcase cards written to", out)


if __name__ == "__main__":
    main()
