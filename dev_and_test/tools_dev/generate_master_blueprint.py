#!/usr/bin/env python3
"""generate_master_blueprint.py — Rev. 104: CINEHAUS interactive 2D floor plan.

Emits the spec-conformant reference SVG described in
docs/02_architecture_and_design/09_vector_floorplan_spec/:
  app/assets/img/vector/cinema_master_blueprint.svg

Artboard 2400x1600 px (1 px = 25 mm), 6 layers, 546 individually ID-tagged
seats (hall<n>-row<L>-seat<NN>), 12 wheelchair spaces, screens, sightlines,
acoustic locks, fire exits, zones, legend. Deterministic, stdlib only.
Usage: python3 dev_and_test/tools_dev/generate_master_blueprint.py
"""
import pathlib

FONT = "Inter, Arial, sans-serif"
STYLE = (
    "<style>"
    "text{fill:#e6e9f2;font-family:" + FONT + "}"
    ".zt{font-size:12px;font-weight:600}.zs{font-size:9px;font-weight:500;fill:#9aa3b8}"
    ".zone-rect{stroke:#4a5578;stroke-width:2;rx:6}"
    ".z-foh{fill:#22304a}.z-lounge{fill:#263555}.z-gastro{fill:#3a2b1f}"
    ".z-retail{fill:#2a3a2e}.z-vip{fill:#3a2140}.z-san{fill:#1f3340}"
    ".z-hall{fill:#2a2140}.z-tech{fill:#1f3a34}.z-boh{fill:#2a2f3a}"
    ".z-safety{fill:#3a2626}"
    ".seat{stroke:#3a4560;stroke-width:1.2}"
    ".seat[data-state='available']{fill:#2f9e6b}"
    ".seat[data-state='reserved']{fill:#b6b9c4}"
    ".seat[data-state='selected']{fill:#e8a33d}"
    ".seat[data-state='wheelchair']{fill:#4fc3f7}"
    ".seat[data-state='vip']{fill:#9b6bff}"
    ".sightline{fill:#e8a33d;fill-opacity:.08;stroke:#e8a33d;stroke-width:1.5;"
    "stroke-dasharray:4 4;pointer-events:none}"
    ".exit{fill:#3ddc84;stroke:#1a6b3f;stroke-width:1.5}"
    ".esc{fill:none;stroke:#3ddc84;stroke-width:4;stroke-dasharray:10 7;"
    "marker-end:url(#arrow-g)}"
    ".wall-cut{fill:none;stroke:#e6e9f2;stroke-width:6}"
    ".grid{stroke:#1b2233;stroke-width:.5;fill:none}"
    ".lock{fill:#2a2140;stroke:#8b93a8;stroke-width:2}"
    ".screen{fill:#22304a;stroke:#e6e9f2;stroke-width:1.5}"
    ".legend-t{font-size:11px;font-weight:500;fill:#9aa3b8}"
    "</style>"
)
DEFS = (
    "<defs>"
    '<marker id="arrow-g" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" '
    'markerHeight="7" orient="auto-start-reverse">'
    '<path d="M0,0 L10,5 L0,10 z" fill="#3ddc84"/></marker>'
    "</defs>"
)

# --- layer 03: public zones (id, label, x, y, w, h, fill class) ---------------
ZONES_FOH = [
    ("zone-entrance-airlock", "Haupteingang & Windfang", 60, 340, 240, 180, "z-foh"),
    ("zone-boxoffice", "Kasse & POS-Terminals", 60, 540, 240, 180, "z-foh"),
    ("zone-concessions", "Concessions · Popcorn & Snackbar", 320, 340, 300, 380, "z-gastro"),
    ("zone-merch-fanshop", "Merchandising & Fanshop", 630, 340, 150, 180, "z-retail"),
    ("zone-cloakroom", "Garderobe & Schließfächer", 630, 540, 150, 180, "z-foh"),
    ("zone-waste-return-1", "Abfall", 800, 608, 64, 30, "z-boh"),
    ("zone-waste-return-2", "Recycling", 880, 608, 64, 30, "z-boh"),
    ("zone-waste-return-3", "Pfand", 960, 608, 64, 30, "z-boh"),
    ("zone-waiting-lounge", "Wartelounge & Sitzinseln", 790, 340, 390, 240, "z-lounge"),
    ("zone-ticketcheck", "Einlasskontrolle & Scanner-Gates", 790, 600, 390, 120, "z-foh"),
    ("zone-restrooms-men", "Herren-WC", 1190, 340, 120, 200, "z-san"),
    ("zone-restrooms-women", "Damen-WC", 1310, 340, 130, 200, "z-san"),
    ("zone-restroom-accessible", "Barrierefr. WC", 1440, 340, 70, 200, "z-san"),
    ("zone-restroom-baby", "Wickelraum", 1510, 340, 70, 200, "z-san"),
    ("zone-janitor", "Reinigung", 1190, 540, 90, 180, "z-boh"),
    ("zone-bar-gastronomy", "Kino-Bar & Cocktail-Lounge", 1290, 540, 290, 180, "z-gastro"),
    ("zone-bar-kitchen", "Bar-Küche", 1320, 640, 240, 66, "z-gastro"),
    ("zone-vip-nightsuite", "VIP-Lounge & Night Suite (lockable)", 1600, 340, 740, 380, "z-vip"),
    ("zone-vip-bar", "VIP-Bar", 1720, 360, 220, 80, "z-vip"),
    ("zone-vip-cloak", "VIP-Garderobe", 1960, 360, 120, 80, "z-vip"),
    ("zone-vip-lounge", "VIP-Lounge", 1620, 460, 430, 240, "z-vip"),
    ("zone-vip-bridge", "VIP-Brücke → Saal 5", 2080, 460, 240, 240, "z-vip"),
]

# --- layer 05: tech + back-of-house ------------------------------------------
ZONES_TECH_BOH = [
    ("zone-loading-dock", "Anlieferung & Laderampe", 60, 80, 260, 220, "z-boh"),
    ("zone-storage-dry", "Trockenlager", 330, 80, 230, 220, "z-boh"),
    ("zone-cold-storage", "Kühlraum", 570, 80, 190, 220, "z-boh"),
    ("zone-freezer", "Tiefkühlraum", 770, 80, 150, 220, "z-boh"),
    ("zone-staff-break", "Pausenraum", 930, 80, 180, 220, "z-boh"),
    ("zone-staff-lockers", "Umkleiden", 1120, 80, 150, 220, "z-boh"),
    ("zone-staff-restrooms", "Personal-WC", 1280, 80, 130, 220, "z-san"),
    ("zone-admin-office", "Theaterleitung", 1420, 80, 170, 220, "z-boh"),
    ("zone-cash-safe", "Kassenbüro & Tresor", 1600, 80, 140, 220, "z-boh"),
    ("zone-firstaid-security", "Erste Hilfe & Security", 1750, 80, 150, 220, "z-safety"),
    ("zone-it-server", "Server- & IT-Raum", 1920, 80, 200, 220, "z-tech"),
    ("zone-hvac", "HLK & Notstrom", 2130, 80, 210, 220, "z-tech"),
    ("zone-projection-booth", "Vorführraum (Säle 1–4)", 60, 740, 1580, 60, "z-tech"),
    ("zone-projection-booth-5", "Vorführraum Saal 5", 1840, 740, 500, 60, "z-tech"),
    ("zone-service-corridor", "Service-Gang", 60, 300, 2280, 40, "z-boh"),
]

# --- layer 04: hall seat plans ------------------------------------------------
HALLS = [
    {"n": 1, "x": 60, "y": 820, "w": 560, "h": 580, "rows": "ABCDEFGHIJK", "seats": 18,
     "pitch": 24, "sw": 18, "sh": 20, "rx": 5, "fx": 124, "screen": (140, 540),
     "wh": (124, 152, 440, 468), "tier": "premium"},
    {"n": 2, "x": 640, "y": 820, "w": 380, "h": 580, "rows": "ABCDEFGH", "seats": 14,
     "pitch": 24, "sw": 18, "sh": 20, "rx": 5, "fx": 662, "screen": (700, 960),
     "wh": (662, 690), "tier": "standard"},
    {"n": 3, "x": 1040, "y": 820, "w": 380, "h": 580, "rows": "ABCDEFGH", "seats": 14,
     "pitch": 24, "sw": 18, "sh": 20, "rx": 5, "fx": 1062, "screen": (1100, 1360),
     "wh": (1062, 1090), "tier": "standard"},
    {"n": 4, "x": 1440, "y": 820, "w": 380, "h": 580, "rows": "ABCDEFG", "seats": 12,
     "pitch": 24, "sw": 18, "sh": 20, "rx": 5, "fx": 1486, "screen": (1480, 1760),
     "wh": (1486, 1514), "tier": "standard"},
    {"n": 5, "x": 1840, "y": 820, "w": 500, "h": 580, "rows": "ABCDE", "seats": 8,
     "pitch": 32, "sw": 24, "sh": 26, "rx": 8, "fx": 1962, "screen": (1920, 2260),
     "wh": (1962, 1990), "tier": "vip"},
]
DEMO_RESERVED = {(1, "D", 5), (1, "D", 6), (2, "C", 3), (3, "F", 9), (4, "B", 2)}


def esc(s):
    """XML-escape text content (labels may contain & < >)."""
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def zone_svg(z, zone_state=""):
    zid, label, x, y, w, h, cls = z
    st = f' data-zone-state="{zone_state}"' if zone_state else ""
    dash = ' stroke-dasharray="6 4"' if zone_state == "lockable" else ""
    fs = 12 if w >= 120 else 9
    return (
        f'<g id="{zid}" data-zone="{zid}"{st}>'
        f'<rect class="zone-rect {cls}" x="{x}" y="{y}" width="{w}" height="{h}" rx="6"{dash}/>'
        f'<text x="{x + w // 2}" y="{y + h // 2 + 4}" text-anchor="middle" '
        f'font-size="{fs}" font-weight="600">{esc(label)}</text></g>'
    )


def seat_svg(sid, state, hall, row, num, tier, x, y, w, h, rx):
    return (
        f'<rect id="{sid}" class="seat" data-state="{state}" data-seat-id="{sid}" '
        f'data-hall="hall{hall}" data-row="{row}" data-seat="{num}" '
        f'data-price-tier="{tier}" x="{x}" y="{y}" width="{w}" height="{h}" rx="{rx}"/>'
    )


def hall_svg(hl):
    n = hl["n"]
    x, y, w, h = hl["x"], hl["y"], hl["w"], hl["h"]
    out = [f'<g id="hall{n}" data-zone="hall{n}">']
    out.append(
        f'<rect class="zone-rect z-hall" x="{x}" y="{y}" width="{w}" height="{h}" rx="8"/>'
    )
    ttl = f"Saal {n}" + (" · IMAX" if n == 1 else " · VIP" if n == 5 else "")
    out.append(
        f'<text x="{x + w // 2}" y="{y + 22}" text-anchor="middle" '
        f'font-size="13" font-weight="700">{ttl}</text>'
    )
    # acoustic lock (double-door vestibule)
    lw = 120 if n == 1 else 100
    lx = x + (w - lw) // 2
    out.append(
        f'<g id="zone-lock-hall{n}">'
        f'<rect class="lock" x="{lx}" y="824" width="{lw}" height="40" rx="5"/>'
        f'<text x="{lx + lw // 2}" y="848" text-anchor="middle" font-size="8">'
        f'Schleuse Dw ≥ 65 dB</text></g>'
    )
    # screen + stage + curtains
    sx0, sx1 = hl["screen"]
    sw = sx1 - sx0
    out.append(
        f'<rect id="hall{n}-screen" class="screen" x="{sx0}" y="1372" width="{sw}" height="14"/>'
    )
    out.append(
        f'<rect id="hall{n}-stage" x="{sx0}" y="1386" width="{sw}" height="12" '
        f'fill="#2a2140"/><text x="{sx0 + sw // 2}" y="1396" text-anchor="middle" '
        f'font-size="8">Bühne · 21:9</text>'
    )
    out.append(
        f'<rect id="hall{n}-curtain-left" x="{sx0 - 8}" y="1354" width="8" height="30" '
        f'fill="#4a5578"/><rect id="hall{n}-curtain-right" x="{sx1}" y="1354" '
        f'width="8" height="30" fill="#4a5578"/>'
    )
    # seats: every seat = one element with permanent ID
    for ri, row in enumerate(hl["rows"]):
        ry = 1268 - ri * 34
        for si in range(hl["seats"]):
            sx = hl["fx"] + si * hl["pitch"]
            num = f"{si + 1:02d}"
            sid = f"hall{n}-row{row}-seat{num}"
            state = "vip" if n == 5 else "available"
            if (n, row, si + 1) in DEMO_RESERVED:
                state = "reserved"
            if sid == "hall1-rowC-seat07":
                state = "selected"
            out.append(seat_svg(sid, state, n, row, num, hl["tier"], sx, ry,
                                hl["sw"], hl["sh"], hl["rx"]))
    # wheelchair spaces with glyph
    for i, wx in enumerate(hl["wh"], 1):
        wid = f"hall{n}-wheelchair-{i:02d}"
        out.append(
            f'<rect id="{wid}" class="seat" data-state="wheelchair" data-seat-id="{wid}" '
            f'data-hall="hall{n}" data-row="WC" data-seat="{i:02d}" '
            f'data-price-tier="{hl["tier"]}" x="{wx}" y="1318" width="20" height="20" rx="4"/>'
            f'<text x="{wx + 10}" y="1333" text-anchor="middle" font-size="12">♿</text>'
        )
    # 2D sightline cone from row E centre to the screen ends
    cx = hl["fx"] + ((hl["seats"] - 1) * hl["pitch"] + hl["sw"]) // 2
    out.append(
        f'<path id="hall{n}-sightline" class="sightline" '
        f'd="M{cx},1132 L{sx0},1372 L{sx1},1372 Z"/>'
    )
    # fire exits (2 per hall) + escape paths to the exterior corridor
    ex_l, ex_r = x, x + w - 14
    out.append(
        f'<rect id="exit-hall{n}-left" class="exit" x="{ex_l}" y="1330" width="14" height="50"/>'
        f'<rect id="exit-hall{n}-right" class="exit" x="{ex_r}" y="1330" width="14" height="50"/>'
        f'<path id="path-escape-hall{n}-left" class="esc" d="M{ex_l + 7},1382 V1428"/>'
        f'<path id="path-escape-hall{n}-right" class="esc" d="M{ex_r + 7},1382 V1428"/>'
    )
    out.append("</g>")
    return "".join(out)


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    out_dir = root / "app" / "assets" / "img" / "vector"
    out_dir.mkdir(parents=True, exist_ok=True)

    svg = [
        '<svg xmlns="http://www.w3.org/2000/svg" id="cinema-master-blueprint" '
        'viewBox="0 0 2400 1600" role="img" aria-label="CINEHAUS master floor plan">',
        STYLE, DEFS,
        '<rect id="bg-canvas" x="0" y="0" width="2400" height="1600" fill="#0c0e15"/>',
    ]

    # --- layer 01: background grid (major 40 px = 1 m lines) -------------------
    g = []
    for gx in range(60, 2341, 40):
        g.append(f"M{gx},80 V1400")
    for gy in range(80, 1401, 40):
        g.append(f"M60,{gy} H2340")
    svg.append(
        '<g id="layer-01-background-grid">'
        f'<path class="grid" d="{" ".join(g)}"/>'
        '<text class="zs" x="62" y="72">CINEHAUS Multiplex — Master Blueprint · '
        '1 px = 25 mm · 2400×1600 px = 60 m × 40 m</text></g>'
    )

    # --- layer 02: walls, doors, fire exits ------------------------------------
    w2 = [
        '<rect class="wall-cut" x="60" y="80" width="2280" height="1320"/>',
        '<rect id="exit-main" class="exit" x="60" y="400" width="14" height="60"/>',
        '<g id="zone-fire-corridor" data-zone="zone-fire-corridor">'
        '<rect class="zone-rect z-safety" x="60" y="1410" width="2280" height="90" rx="4"/>'
        '<text x="1200" y="1460" text-anchor="middle" font-size="11" fill="#3ddc84">'
        'Fluchtkorridor (MVStättV) → Sammelplätze</text></g>',
        '<g id="zone-assembly-point-a" data-zone="zone-assembly-point-a">'
        '<rect x="120" y="1516" width="260" height="50" rx="6" fill="#17402a" '
        'stroke="#3ddc84" stroke-width="2"/>'
        '<text x="250" y="1546" text-anchor="middle" font-size="11" fill="#3ddc84">'
        'Sammelplatz A</text></g>',
        '<g id="zone-assembly-point-b" data-zone="zone-assembly-point-b">'
        '<rect x="2020" y="1516" width="260" height="50" rx="6" fill="#17402a" '
        'stroke="#3ddc84" stroke-width="2"/>'
        '<text x="2150" y="1546" text-anchor="middle" font-size="11" fill="#3ddc84">'
        'Sammelplatz B</text></g>',
        '<path class="esc" d="M420,1455 H900"/>',
        '<path class="esc" d="M1500,1455 H1980"/>',
    ]
    svg.append('<g id="layer-02-walls-doors-fireexits">' + "".join(w2) + "</g>")

    # --- layer 03: public zones -------------------------------------------------
    z3 = []
    for z in ZONES_FOH:
        state = "lockable" if z[0] == "zone-vip-nightsuite" else ""
        z3.append(zone_svg(z, state))
    svg.append(
        '<g id="layer-03-zones-foyer-lounge-vip-restrooms">' + "".join(z3) + "</g>"
    )

    # --- layer 04: interactive seats -------------------------------------------
    seat_total = 0
    wh_total = 0
    halls_svg = []
    for hl in HALLS:
        halls_svg.append(hall_svg(hl))
        seat_total += len(hl["rows"]) * hl["seats"]
        wh_total += len(hl["wh"])
    svg.append('<g id="layer-04-interactive-seats">' + "".join(halls_svg) + "</g>")

    # --- layer 05: tech + back-of-house ------------------------------------------
    z5 = [zone_svg(z) for z in ZONES_TECH_BOH]
    svg.append(
        '<g id="layer-05-tech-projection-backofhouse">' + "".join(z5) + "</g>"
    )

    # --- layer 06: legend + dimensions -------------------------------------------
    legend = [
        '<g id="layer-06-icons-dimensions-legend">',
        '<text class="legend-t" x="480" y="1512">Sitzplatz-Status (interaktiv, data-state):</text>',
    ]
    for i, (state, label) in enumerate([
        ("available", "verfügbar"), ("reserved", "reserviert"),
        ("selected", "ausgewählt"), ("wheelchair", "Rollstuhl"), ("vip", "VIP"),
    ]):
        lx = 480 + i * 170
        legend.append(
            f'<g id="legend-seat-{state}">'
            f'<rect class="seat" data-state="{state}" x="{lx}" y="1522" width="16" '
            f'height="16" rx="4"/>'
            f'<text class="legend-t" x="{lx + 24}" y="1535">{label}</text></g>'
        )
    legend.append(
        '<text class="legend-t" x="1440" y="1535">1 px = 25 mm · 40 px = 1 m · '
        'Raster 8 px (0,20 m)</text></g>'
    )
    svg.append("".join(legend))
    svg.append("</svg>")

    target = out_dir / "cinema_master_blueprint.svg"
    target.write_text("\n".join(svg) + "\n", encoding="utf-8")
    print(f"[generate_master_blueprint] ok: seats={seat_total} wheelchairs={wh_total} "
          f"zones={len(ZONES_FOH) + len(ZONES_TECH_BOH)} -> {target}")


if __name__ == "__main__":
    main()
