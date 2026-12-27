#!/usr/bin/env python3
"""gallery_gen_floorplan.py - Rev. 103: deterministic Vector Map floor plans.

Generates the two static SVG floor plans for the Management Center Galerie →
Interaktiver Kino-Lageplan (Vector Map):
  app/assets/img/vector/cinema_floorplan_eg.svg  (ground floor)
  app/assets/img/vector/cinema_floorplan_og.svg  (upper floor)

Tier 1 deterministic code-first (AGENTS.md §12.2) — stdlib only, idempotent.
Usage: python3 dev_and_test/tools_dev/gallery_gen_floorplan.py
"""
import pathlib

STYLE = (
    "<style>"
    ".bg{fill:#0c0e15}"
    ".room rect{stroke:#39415a;stroke-width:2;rx:6}"
    ".layer-foh rect{fill:#22304a}.layer-gastro rect{fill:#3a2b1f}"
    ".layer-halls rect{fill:#2a2140}.layer-tech rect{fill:#1f3a34}"
    ".layer-boh rect{fill:#2a2f3a}.layer-safety rect{fill:#3a2626}"
    ".room text{fill:#e6e9f2;font:600 13px sans-serif;text-anchor:middle;pointer-events:none}"
    ".room .sub{font-size:10px;fill:#9aa3b8}"
    ".acoustic rect{fill:#3a3350;stroke:#5b5480;stroke-width:1}"
    ".acoustic text{fill:#b9b2e0;font:600 9px sans-serif;text-anchor:middle;pointer-events:none}"
    ".decor rect{fill:none;stroke:#39415a;stroke-dasharray:6 4}"
    ".decor text{fill:#8b93a8;font:500 12px sans-serif;text-anchor:middle}"
    ".esc-line{fill:none;stroke:#3ddc84;stroke-width:5;stroke-dasharray:12 8;marker-end:url(#arrow)}"
    ".esc-txt{fill:#3ddc84;font:700 12px sans-serif}"
    ".esc-box{fill:#17402a;stroke:#3ddc84;stroke-width:2;rx:6}"
    ".fire{fill:#e5484d;stroke:#7a1f22;stroke-width:2}"
    ".fire-txt{fill:#fff;font:700 12px sans-serif;text-anchor:middle}"
    ".rwa{fill:#e8a33d;stroke:#7a5310;stroke-width:2}"
    ".rwa-txt{fill:#1a1206;font:700 10px sans-serif;text-anchor:middle}"
    "</style>"
)
DEFS = (
    "<defs><marker id=\"arrow\" viewBox=\"0 0 10 10\" refX=\"8\" refY=\"5\" "
    "markerWidth=\"7\" markerHeight=\"7\" orient=\"auto-start-reverse\">"
    "<path d=\"M0,0 L10,5 L0,10 z\" fill=\"#3ddc84\"/></marker></defs>"
)

# (room_id, x, y, w, h, layer, short label)
EG_ROOMS = [
    ("loading_bay", 20, 20, 220, 130, "boh", "Anlieferung"),
    ("warehouse", 250, 20, 250, 130, "boh", "Zentrallager"),
    ("staff_room", 510, 20, 170, 130, "boh", "Pausenraum"),
    ("staff_changing", 690, 20, 150, 130, "boh", "Umkleiden"),
    ("staff_wc", 850, 20, 100, 130, "boh", "Personal-WC"),
    ("theatre_office", 960, 20, 170, 130, "boh", "Theaterleitung"),
    ("dispatch", 1140, 20, 150, 130, "boh", "Disposition"),
    ("accounting_office", 1300, 20, 140, 130, "boh", "Buchhaltung"),
    ("cash_office", 1450, 20, 130, 130, "boh", "Kassenbüro"),
    ("concessions", 20, 160, 340, 230, "gastro", "Concessions · Popcorn"),
    ("prep_kitchen", 370, 160, 170, 230, "gastro", "Vorbereitungsküche"),
    ("bar", 550, 160, 260, 230, "gastro", "Kino-Bar & Lounge"),
    ("vip_lounge", 820, 160, 220, 230, "gastro", "VIP-Lounge"),
    ("merch_shop", 1050, 160, 180, 230, "gastro", "Kino-Shop"),
    ("arcade", 1240, 160, 160, 230, "gastro", "Arcade & Gaming"),
    ("kids_lounge", 1410, 160, 170, 230, "gastro", "Clown- & Kinder-Lounge"),
    ("entrance", 20, 400, 260, 110, "foh", "Haupteingang & Windfang"),
    ("box_office", 20, 520, 260, 120, "foh", "Kasse & Terminals"),
    ("foyer", 290, 400, 610, 240, "foh", "Hauptfoyer · Wartezone · Garderobe"),
    ("wc_men", 910, 400, 120, 240, "foh", "Herren-WC"),
    ("wc_women", 1040, 400, 120, 240, "foh", "Damen-WC"),
    ("wc_accessible", 1170, 400, 90, 240, "foh", "Barrierefr. WC"),
    ("wc_baby", 1270, 400, 80, 240, "foh", "Wickelraum"),
    ("first_aid", 1360, 400, 90, 240, "safety", "Erste Hilfe"),
    ("stairwell_south", 1460, 400, 120, 240, "safety", "Treppenhaus Süd"),
    ("hall1", 20, 650, 380, 330, "halls", "Kinosaal 1 · IMAX"),
    ("hall2", 410, 650, 270, 330, "halls", "Kinosaal 2"),
    ("hall3", 690, 650, 270, 330, "halls", "Kinosaal 3"),
    ("hall4", 970, 650, 270, 330, "halls", "Kinosaal 4"),
    ("hall5", 1250, 650, 220, 330, "halls", "Kinosaal 5 · VIP"),
    ("stairwell_north", 1480, 650, 100, 330, "safety", "Treppenhaus Nord"),
]

OG_ROOMS = [
    ("projection", 20, 160, 680, 340, "tech", "Vorführraum & Bildwerfergang"),
    ("server_room", 710, 160, 300, 340, "tech", "Server- & IT-Raum"),
    ("hvac", 1020, 160, 280, 340, "tech", "HLK & Notstrom (UPS)"),
    ("stairwell_north", 1310, 160, 270, 340, "safety", "Treppenhaus Nord"),
    ("stairwell_south", 20, 770, 200, 200, "safety", "Treppenhaus Süd"),
]


def room_svg(rid, x, y, w, h, layer, label):
    cx, cy = x + w // 2, y + h // 2
    sub = ""
    if layer == "halls":
        sub = (f'<text class="sub" x="{cx}" y="{cy + 18}">'
               f'Bestuhlung · Leinwand · Leinwandseite</text>')
    return (
        f'<g class="room layer-{layer}" data-room="{rid}">'
        f'<rect x="{x}" y="{y}" width="{w}" height="{h}"/>'
        f'<text x="{cx}" y="{cy + 4}">{label}</text>{sub}</g>'
    )


def acoustic_bars(rooms):
    """Thin acoustic-lock bars above the hall row; first bar is clickable."""
    out = []
    for room in rooms:
        rid, x, y, w = room[0], room[1], room[2], room[3]
        if not rid.startswith("hall"):
            continue
        if rid == "hall1":
            out.append(
                f'<g class="room layer-halls" data-room="acoustic_locks">'
                f'<rect x="{x}" y="{y - 18}" width="{w}" height="16" rx="3"/>'
                f'<text x="{x + w // 2}" y="{y - 6}" class="sub">'
                f'Akustik- &amp; Lichtschleuse (Dw ≥ 65 dB)</text></g>'
            )
        else:
            out.append(
                f'<g class="acoustic"><rect x="{x}" y="{y - 18}" width="{w}" height="16" rx="3"/>'
                f'<text x="{x + w // 2}" y="{y - 6}">Schleuse</text></g>'
            )
    return "".join(out)


def escape_layer_eg():
    return (
        '<g class="layer-escape">'
        '<path class="esc-line" d="M210,998 L210,1020 L70,1020"/>'
        '<path class="esc-line" d="M545,998 L545,1020 L380,1020"/>'
        '<path class="esc-line" d="M825,998 L880,1020 L1540,1020"/>'
        '<rect class="esc-box" x="20" y="1008" width="190" height="30"/>'
        '<rect class="esc-box" x="1290" y="1008" width="190" height="30"/>'
        '<text class="esc-txt" x="115" y="1028">Sammelplatz A</text>'
        '<text class="esc-txt" x="1385" y="1028">Sammelplatz B</text>'
        '<circle class="fire" cx="48" cy="620" r="12"/><text class="fire-txt" x="48" y="624">F</text>'
        '<circle class="fire" cx="880" cy="384" r="12"/><text class="fire-txt" x="880" y="388">F</text>'
        '<circle class="fire" cx="395" cy="990" r="12"/><text class="fire-txt" x="395" y="994">F</text>'
        '<rect class="rwa" x="175" y="600" width="48" height="18"/><text class="rwa-txt" x="199" y="613">RWA</text>'
        '<rect class="rwa" x="750" y="600" width="48" height="18"/><text class="rwa-txt" x="774" y="613">RWA</text>'
        '<text class="esc-txt" x="960" y="1000">Fluchtwege ≥ 1,20 m · 2 unabhängige Ausgänge je Saal</text>'
        '</g>'
    )


def escape_layer_og():
    return (
        '<g class="layer-escape">'
        '<path class="esc-line" d="M1450,505 L1450,530 L1540,560"/>'
        '<path class="esc-line" d="M120,775 L120,750"/>'
        '<text class="esc-txt" x="800" y="1020">Fluchtweg über Sicherheitstreppenhäuser</text>'
        '<circle class="fire" cx="720" cy="510" r="12"/><text class="fire-txt" x="720" y="514">F</text>'
        '<rect class="rwa" x="100" y="120" width="48" height="18"/><text class="rwa-txt" x="124" y="133">RWA</text>'
        '</g>'
    )


def build_floor(rooms, title, esc_layer, extras=""):
    parts = [
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 1060" '
        'role="img" aria-label="' + title + '">',
        STYLE, DEFS,
        '<rect class="bg" x="0" y="0" width="1600" height="1060"/>',
        f'<text x="800" y="14" style="fill:#e8eaf2;font:700 14px sans-serif;'
        f'text-anchor:middle">{title}</text>',
        '<g class="plan">',
    ]
    for r in rooms:
        parts.append(room_svg(*r))
    parts.append(acoustic_bars(rooms))
    parts.append(extras)
    parts.append(esc_layer)
    parts.append('</g></svg>')
    return "".join(parts)


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    out = root / "app" / "assets" / "img" / "vector"
    out.mkdir(parents=True, exist_ok=True)

    og_corridor = (
        '<g class="decor"><rect x="20" y="520" width="1560" height="230"/>'
        '<text x="800" y="640">Technik-Gang &amp; Projektionsfenster P1–P5 (Bildwerfergang)</text></g>'
        '<g class="acoustic">'
        '<rect x="90" y="512" width="90" height="14"/><text x="135" y="524">P1</text>'
        '<rect x="260" y="512" width="90" height="14"/><text x="305" y="524">P2</text>'
        '<rect x="430" y="512" width="90" height="14"/><text x="475" y="524">P3</text>'
        '<rect x="600" y="512" width="90" height="14"/><text x="645" y="524">P4</text>'
        '<rect x="1050" y="512" width="90" height="14"/><text x="1095" y="524">P5</text>'
        '</g>'
    )
    (out / "cinema_floorplan_eg.svg").write_text(
        build_floor(EG_ROOMS, "Erdgeschoss – Foyer, Erlebniszonen & Säle 1–5",
                    escape_layer_eg()), encoding="utf-8")
    (out / "cinema_floorplan_og.svg").write_text(
        build_floor(OG_ROOMS, "Obergeschoss – Vorführraum, Technik & Verwaltung",
                    escape_layer_og(), og_corridor), encoding="utf-8")
    print("[gallery_gen_floorplan] ok: 2 floor plans written to", out)


if __name__ == "__main__":
    main()
