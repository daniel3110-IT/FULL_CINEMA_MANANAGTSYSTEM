#!/usr/bin/env python3
"""gallery_gen_vectorcraft.py - Rev. 103: deterministic VectorCraft SVGs.

Generates the 4 technical diagrams under app/assets/img/vector/:
  vectorcraft_section.svg     Saal-Querschnitt & Blicklinien
  vectorcraft_firesafety.svg  Brandschutz- & Evakuierungsplan (MVStättV)
  vectorcraft_signalflow.svg  Kinetechnik & Signalfluss (Dolby Atmos 64ch)
  vectorcraft_visitorflow.svg Besucher-, Gastro- & Warenfluss

Tier 1 deterministic code-first (AGENTS.md §12.2) — stdlib only, idempotent.
"""
import pathlib

STYLE = (
    "<style>"
    "text{fill:#e6e9f2;font-family:sans-serif}"
    ".t{font-size:15px;font-weight:700}"
    ".s{font-size:11px;fill:#9aa3b8}"
    ".box{fill:#1b2030;stroke:#4a5578;stroke-width:2;rx:8}"
    ".box2{fill:#22304a;stroke:#4a6a9a;stroke-width:2;rx:8}"
    ".flow{fill:none;stroke:#e8a33d;stroke-width:3;marker-end:url(#ar)}"
    ".esc{fill:none;stroke:#3ddc84;stroke-width:4;stroke-dasharray:10 7;marker-end:url(#ag)}"
    ".fire{fill:#e5484d;stroke:#7a1f22;stroke-width:2}"
    ".sec{fill:#2a2140;stroke:#5b5480;stroke-width:2}"
    ".seat{fill:#39415a}"
    "</style>"
)
DEFS = (
    "<defs>"
    '<marker id="ar" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" '
    'orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#e8a33d"/></marker>'
    '<marker id="ag" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="7" markerHeight="7" '
    'orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="#3ddc84"/></marker>'
    "</defs>"
)


def wrap(title, body, w=1200, h=760):
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} {h}" role="img" '
        f'aria-label="{title}">{STYLE}{DEFS}'
        f'<rect x="0" y="0" width="{w}" height="{h}" fill="#0c0e15"/>'
        f'<text class="t" x="{w // 2}" y="34" text-anchor="middle">{title}</text>'
        f'{body}</svg>'
    )


def section_svg():
    seats = []
    for row in range(8):
        x, y = 240 + row * 92, 300 + row * 44
        seats.append(
            f'<rect class="seat" x="{x}" y="{y}" width="70" height="26" rx="6"/>'
            f'<circle cx="{x + 20}" cy="{y - 10}" r="9" fill="#8fa0c9"/>'
        )
    steps = ' '.join(f'M{230 + i * 92},{286 + i * 44} h92 v44' for i in range(8))
    body = (
        '<rect class="sec" x="70" y="130" width="34" height="520"/>'
        '<text class="t" x="87" y="700" text-anchor="middle">Leinwand</text>'
        '<text class="s" x="87" y="718" text-anchor="middle">akustisch transparent</text>'
        '<path d="M104,150 L900,470 L900,610 Z" fill="#e8a33d" opacity="0.14"/>'
        '<line x1="104" y1="390" x2="900" y2="390" stroke="#e8a33d" stroke-width="2"/>'
        f'<path d="{steps}" fill="none" stroke="#5b5480" stroke-width="3"/>'
        + "".join(seats) +
        '<rect class="box2" x="960" y="120" width="200" height="90"/>'
        '<text class="t" x="1060" y="152" text-anchor="middle">Vorführraum</text>'
        '<text class="s" x="1060" y="174" text-anchor="middle">Laser-Projektor</text>'
        '<text class="s" x="1060" y="192" text-anchor="middle">Projektionsfenster</text>'
        '<rect class="box2" x="70" y="240" width="34" height="140" fill="#4a5578"/>'
        '<text class="s" x="120" y="320">L/C/R hinter Leinwand</text>'
        '<text class="t" x="640" y="620" text-anchor="middle">'
        'Stadionbestuhlung – Blicklinien steigen mit jeder Reihe</text>'
        '<text class="s" x="640" y="646" text-anchor="middle">'
        'Projektionsstrahlwinkel &amp; 1.90:1 · 64-Kanal Dolby Atmos</text>'
    )
    return wrap("Saal-Querschnitt &amp; Blicklinien (UNIC / Dolby Atmos)", body)


def firesafety_svg():
    halls = []
    for i in range(5):
        x = 120 + i * 200
        halls.append(
            f'<rect class="box2" x="{x}" y="330" width="170" height="170" rx="8"/>'
            f'<text class="t" x="{x + 85}" y="415" text-anchor="middle">Saal {i + 1}</text>'
            f'<path class="esc" d="M{x + 85},500 L{x + 85},640"/>'
        )
    body = (
        '<rect class="box" x="120" y="120" width="170" height="120"/>'
        '<text class="t" x="205" y="175" text-anchor="middle">Foyer</text>'
        '<rect class="box" x="700" y="120" width="230" height="120" fill="#3a2626"/>'
        '<text class="t" x="815" y="175" text-anchor="middle">Sicherheitstreppenhaus</text>'
        + "".join(halls) +
        '<path class="esc" d="M120,640 L120,700 L60,700"/>'
        '<path class="esc" d="M920,640 L920,700 L1140,700"/>'
        '<rect x="40" y="690" width="180" height="44" rx="8" fill="#17402a" '
        'stroke="#3ddc84" stroke-width="2"/>'
        '<text x="130" y="717" text-anchor="middle" fill="#3ddc84" font-size="13" '
        'font-weight="700">Sammelplatz A</text>'
        '<rect x="1040" y="690" width="160" height="44" rx="8" fill="#17402a" '
        'stroke="#3ddc84" stroke-width="2"/>'
        '<text x="1120" y="717" text-anchor="middle" fill="#3ddc84" font-size="13" '
        'font-weight="700">Sammelplatz B</text>'
        '<circle class="fire" cx="330" cy="300" r="14"/>'
        '<text x="330" y="305" text-anchor="middle" font-size="13" font-weight="700">F</text>'
        '<circle class="fire" cx="930" cy="300" r="14"/>'
        '<text x="930" y="305" text-anchor="middle" font-size="13" font-weight="700">F</text>'
        '<rect x="540" y="285" width="70" height="26" rx="5" fill="#e8a33d"/>'
        '<text x="575" y="303" text-anchor="middle" fill="#1a1206" font-size="12" font-weight="700">RWA</text>'
        '<text class="s" x="600" y="84" text-anchor="middle">'
        'MVStättV: min. 2 unabhängige Ausgänge je Saal · Fluchtwegbreite ≥ 1,20 m je 200 Besucher</text>'
        '<text class="s" x="600" y="574" text-anchor="middle">'
        'Grün = Rettungswege · F = Löschmittel · RWA = Rauch- und Wärmeabzug</text>'
    )
    return wrap("Brandschutz- &amp; Evakuierungsplan (MVStättV)", body)


def signalflow_svg():
    boxes = [
        ("DCP / TMS", "Kino-Server · Content", 60, 120),
        ("Laser-Projektor", "Bild · 4K HFR", 60, 300),
        ("Dolby CP950", "64-Kanal Atmos", 60, 480),
        ("Endverstärker", "Racks A/B", 430, 480),
    ]
    parts = []
    for title, sub, x, y in boxes:
        parts.append(
            f'<rect class="box" x="{x}" y="{y}" width="230" height="90"/>'
            f'<text class="t" x="{x + 115}" y="{y + 38}" text-anchor="middle">{title}</text>'
            f'<text class="s" x="{x + 115}" y="{y + 62}" text-anchor="middle">{sub}</text>'
        )
    speakers = [
        ("Leinwand L/C/R", 760, 120), ("Surround 7.1", 760, 280),
        ("Decken-Atmos × 40", 760, 440), ("Subwoofer × 4", 760, 600),
    ]
    for title, x, y in speakers:
        parts.append(
            f'<rect class="box2" x="{x}" y="{y}" width="250" height="70"/>'
            f'<text class="t" x="{x + 125}" y="{y + 32}" text-anchor="middle">{title}</text>'
            f'<text class="s" x="{x + 125}" y="{y + 52}" text-anchor="middle">Amp-Kanalgruppe</text>'
        )
    flows = (
        '<path class="flow" d="M290,165 L420,165 L420,520 L430,520"/>'
        '<path class="flow" d="M290,345 L430,345 L430,500"/>'
        '<path class="flow" d="M660,525 L760,525"/>'
        '<path class="flow" d="M660,510 L700,510 L700,165 L760,165"/>'
        '<path class="flow" d="M660,510 L700,510 L700,315 L760,315"/>'
        '<path class="flow" d="M660,510 L700,510 L700,475 L760,475"/>'
    )
    body = (
        "".join(parts) + flows +
        '<text class="s" x="600" y="720" text-anchor="middle">'
        'DCP → Cinema-Server → Laser-Projektor · Audio: DCP → CP950 Atmos → Verstärker → 64 Kanäle</text>'
    )
    return wrap("Kinotechnik &amp; Signalfluss (Dolby Atmos 64-Kanal)", body)


def visitorflow_svg():
    def row(y, items, color):
        out = []
        for i, (label, sub) in enumerate(items):
            x = 60 + i * 290
            out.append(
                f'<rect class="box" x="{x}" y="{y}" width="220" height="86" '
                f'style="fill:{color}"/>'
                f'<text class="t" x="{x + 110}" y="{y + 36}" text-anchor="middle">{label}</text>'
                f'<text class="s" x="{x + 110}" y="{y + 58}" text-anchor="middle">{sub}</text>'
            )
            if i < len(items) - 1:
                out.append(f'<path class="flow" d="M{x + 220},{y + 43} L{x + 290},{y + 43}"/>')
        return "".join(out)

    body = (
        '<text class="t" x="60" y="100">Besucherweg (öffentlich)</text>'
        + row(120, [("Eingang", "Windfang · Stehlen"), ("Kasse", "Terminals · Scanner"),
                    ("Foyer", "Garderobe · Warten"), ("Saal 1–5", "Schleuse · Bestuhlung")], "#22304a")
        + '<text class="t" x="60" y="300">Gastro- &amp; Warenfluss</text>'
        + row(320, [("Anlieferung", "Laderampe"), ("Zentrallager", "Kühl · Trocken"),
                    ("Vorbereitung", "Küche · Durchreiche"), ("Concessions / Bar", "Theke · Lounge")], "#3a2b1f")
        + '<text class="t" x="60" y="500">Retail- &amp; Erlebniszonen</text>'
        + row(520, [("Foyer", "Publikumsstrom"), ("Merch-Shop", "Poster · Fan-Artikel"),
                    ("Arcade / Gaming", "Cabinets · Simulatoren"), ("Kids-Lounge", "Bühne · Geburtstag")], "#2a2140")
    )
    return wrap("Besucher-, Gastro- &amp; Warenfluss", body)


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    out = root / "app" / "assets" / "img" / "vector"
    out.mkdir(parents=True, exist_ok=True)
    files = {
        "vectorcraft_section.svg": section_svg(),
        "vectorcraft_firesafety.svg": firesafety_svg(),
        "vectorcraft_signalflow.svg": signalflow_svg(),
        "vectorcraft_visitorflow.svg": visitorflow_svg(),
    }
    for name, content in files.items():
        (out / name).write_text(content, encoding="utf-8")
    print("[gallery_gen_vectorcraft] ok:", len(files), "diagrams written to", out)


if __name__ == "__main__":
    main()
