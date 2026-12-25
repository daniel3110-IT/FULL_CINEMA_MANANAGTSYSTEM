#!/usr/bin/env python3
"""CINEHAUS - Rev. 64 deterministic asset catalog (Tier-1 asset pipeline).

Shared data + helpers for the Tier-1 generators:
  generate_movie_posters.py   -> dev_and_test/assets/dev_test_media/movies/posters/<slug>_poster.svg|png
  generate_movie_backdrops.py -> dev_and_test/assets/dev_test_media/movies/backdrops/<slug>_backdrop.svg|png
  generate_ui_icons.py        -> dev_and_test/assets/dev_test_media/cinema_assets/badges/<name>.svg

The film metadata mirrors the Rev. 63 seeders (seed_movies_2026.php IDs
401-422 and seed_archive_collections.php IDs 501-530) so the generated key
art is fully deterministic and works offline (no DB, no network, stdlib only).
"""

from __future__ import annotations

import hashlib
import json
import re
from pathlib import Path

# Rev. 66: Dev/Test seed media store (never shipped to production).
DEV_TEST_MEDIA_ROOT = (
    Path(__file__).resolve().parent.parent.parent
    / "dev_and_test" / "assets" / "dev_test_media"
)

# Rows from seed_movies_2026.php (401-422): 12 now showing + 10 upcoming 2027.
NOW_SHOWING_FILMS: list[dict[str, object]] = [
    {"id": 401, "titel": "Nordlicht", "genre": "Drama, Thriller", "fsk": 12,
     "jahr": 2026, "regisseur": "Marlene Voss", "format": "2D", "sprache": "DE",
     "premiere": "2026-11-12"},
    {"id": 402, "titel": "Quantum Horizon", "genre": "Sci-Fi, Abenteuer", "fsk": 12,
     "jahr": 2026, "regisseur": "Jonas Feld", "format": "3D", "sprache": "OV",
     "premiere": "2026-11-20"},
    {"id": 403, "titel": "Die letzte Fähre", "genre": "Thriller, Drama", "fsk": 16,
     "jahr": 2026, "regisseur": "Katrin Albers", "format": "2D", "sprache": "DE",
     "premiere": "2026-11-27"},
    {"id": 404, "titel": "Schattenjäger", "genre": "Action, Fantasy", "fsk": 16,
     "jahr": 2026, "regisseur": "Deniz Yilmaz", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-03"},
    {"id": 405, "titel": "Planet der Stille", "genre": "Sci-Fi, Mystery", "fsk": 12,
     "jahr": 2026, "regisseur": "Clara Svensson", "format": "2D", "sprache": "OV",
     "premiere": "2026-12-04"},
    {"id": 406, "titel": "Der Uhrmacher von Prag", "genre": "Drama, Historie", "fsk": 6,
     "jahr": 2026, "regisseur": "Petra Novak", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-05"},
    {"id": 407, "titel": "Neon City Blues", "genre": "Krimi, Thriller", "fsk": 16,
     "jahr": 2026, "regisseur": "Marcus Chen", "format": "2D", "sprache": "OV",
     "premiere": "2026-12-10"},
    {"id": 408, "titel": "Komet im Winter", "genre": "Familie, Abenteuer", "fsk": 6,
     "jahr": 2026, "regisseur": "Anja Berg", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-11"},
    {"id": 409, "titel": "Flüsternde Wälder", "genre": "Animation, Familie", "fsk": 0,
     "jahr": 2026, "regisseur": "Lukas Brandt", "format": "3D", "sprache": "DE",
     "premiere": "2026-12-12"},
    {"id": 410, "titel": "Der letzte Kurier", "genre": "Action, Thriller", "fsk": 16,
     "jahr": 2026, "regisseur": "Sofia Marchetti", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-15"},
    {"id": 411, "titel": "Sternenstaub", "genre": "Drama, Romance", "fsk": 6,
     "jahr": 2026, "regisseur": "Elena Roth", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-16"},
    {"id": 412, "titel": "Küstenwache: Sturmflut", "genre": "Action, Drama", "fsk": 12,
     "jahr": 2026, "regisseur": "Hendrik Ohlsen", "format": "2D", "sprache": "DE",
     "premiere": "2026-12-18"},
    {"id": 413, "titel": "Drachenchronik", "genre": "Fantasy, Abenteuer", "fsk": 12,
     "jahr": 2027, "regisseur": "Rebecca Shaw", "format": "3D", "sprache": "OV",
     "premiere": "2027-01-14"},
    {"id": 414, "titel": "Die zweite Erde", "genre": "Sci-Fi", "fsk": 12,
     "jahr": 2027, "regisseur": "Tom Akerlund", "format": "2D", "sprache": "OV",
     "premiere": "2027-02-04"},
    {"id": 415, "titel": "Mitternachtszug nach Marseille", "genre": "Thriller, Drama",
     "fsk": 16, "jahr": 2027, "regisseur": "Claire Dubois", "format": "2D",
     "sprache": "DE", "premiere": "2027-02-18"},
    {"id": 416, "titel": "Professor Pinguin 2", "genre": "Animation, Familie", "fsk": 0,
     "jahr": 2027, "regisseur": "Mia Hartwig", "format": "3D", "sprache": "DE",
     "premiere": "2027-03-04"},
    {"id": 417, "titel": "Stahl und Asche", "genre": "Kriegsdrama", "fsk": 16,
     "jahr": 2027, "regisseur": "Anton Kessler", "format": "2D", "sprache": "DE",
     "premiere": "2027-03-25"},
    {"id": 418, "titel": "Das Haus am Moor", "genre": "Horror, Mystery", "fsk": 16,
     "jahr": 2027, "regisseur": "Ines Falk", "format": "2D", "sprache": "DE",
     "premiere": "2027-04-08"},
    {"id": 419, "titel": "Rhythmus der Straße", "genre": "Musik, Drama", "fsk": 6,
     "jahr": 2027, "regisseur": "Jamal Okafor", "format": "2D", "sprache": "DE",
     "premiere": "2027-04-22"},
    {"id": 420, "titel": "Zeitdiebe", "genre": "Komödie, Sci-Fi", "fsk": 6,
     "jahr": 2027, "regisseur": "Felix Kramer", "format": "2D", "sprache": "DE",
     "premiere": "2027-05-06"},
    {"id": 421, "titel": "Im Auge des Orkans", "genre": "Abenteuer, Thriller", "fsk": 12,
     "jahr": 2027, "regisseur": "Nora Lindqvist", "format": "2D", "sprache": "OV",
     "premiere": "2027-05-20"},
    {"id": 422, "titel": "Der Garten der Erinnerung", "genre": "Drama", "fsk": 0,
     "jahr": 2027, "regisseur": "Yuki Tanaka", "format": "2D", "sprache": "DE",
     "premiere": "2027-06-10"},
]

# Rows from seed_archive_collections.php (501-530): 20 classics + 10 archive.
ARCHIVE_CLASSIC_FILMS: list[dict[str, object]] = [
    {"id": 501, "titel": "Psycho", "genre": "Horror, Thriller", "fsk": 16, "jahr": 1960,
     "regisseur": "Alfred Hitchcock", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 502, "titel": "2001: A Space Odyssey", "genre": "Sci-Fi", "fsk": 12,
     "jahr": 1968, "regisseur": "Stanley Kubrick", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 503, "titel": "The Godfather Part II", "genre": "Drama, Krimi", "fsk": 16,
     "jahr": 1974, "regisseur": "Francis Ford Coppola", "format": "2D",
     "sprache": "OV", "is_classic": 1, "aktiv": 1},
    {"id": 504, "titel": "Jaws", "genre": "Thriller", "fsk": 16, "jahr": 1975,
     "regisseur": "Steven Spielberg", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 505, "titel": "Taxi Driver", "genre": "Drama", "fsk": 16, "jahr": 1976,
     "regisseur": "Martin Scorsese", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 506, "titel": "Star Wars: Episode IV – A New Hope", "genre": "Sci-Fi, Abenteuer",
     "fsk": 6, "jahr": 1977, "regisseur": "George Lucas", "format": "2D",
     "sprache": "OV", "is_classic": 1, "aktiv": 1},
    {"id": 507, "titel": "Alien", "genre": "Horror, Sci-Fi", "fsk": 16, "jahr": 1979,
     "regisseur": "Ridley Scott", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 508, "titel": "Blade Runner", "genre": "Sci-Fi", "fsk": 16, "jahr": 1982,
     "regisseur": "Ridley Scott", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 509, "titel": "E.T.", "genre": "Familie, Sci-Fi", "fsk": 6, "jahr": 1982,
     "regisseur": "Steven Spielberg", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 510, "titel": "Scarface", "genre": "Krimi, Drama", "fsk": 18, "jahr": 1983,
     "regisseur": "Brian De Palma", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 511, "titel": "Back to the Future", "genre": "Sci-Fi, Komödie", "fsk": 6,
     "jahr": 1985, "regisseur": "Robert Zemeckis", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 512, "titel": "Die Hard", "genre": "Action", "fsk": 16, "jahr": 1988,
     "regisseur": "John McTiernan", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 513, "titel": "Goodfellas", "genre": "Krimi, Drama", "fsk": 16, "jahr": 1990,
     "regisseur": "Martin Scorsese", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 514, "titel": "Jurassic Park", "genre": "Abenteuer, Sci-Fi", "fsk": 12,
     "jahr": 1993, "regisseur": "Steven Spielberg", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 515, "titel": "Pulp Fiction", "genre": "Krimi, Drama", "fsk": 16, "jahr": 1994,
     "regisseur": "Quentin Tarantino", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 516, "titel": "The Shawshank Redemption", "genre": "Drama", "fsk": 12,
     "jahr": 1994, "regisseur": "Frank Darabont", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 517, "titel": "Braveheart", "genre": "Historie, Drama", "fsk": 16,
     "jahr": 1995, "regisseur": "Mel Gibson", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 518, "titel": "Titanic", "genre": "Drama, Romance", "fsk": 12, "jahr": 1997,
     "regisseur": "James Cameron", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 519, "titel": "Fight Club", "genre": "Drama, Thriller", "fsk": 16, "jahr": 1999,
     "regisseur": "David Fincher", "format": "2D", "sprache": "OV", "is_classic": 1,
     "aktiv": 1},
    {"id": 520, "titel": "Gladiator", "genre": "Historie, Action", "fsk": 16,
     "jahr": 2000, "regisseur": "Ridley Scott", "format": "2D", "sprache": "OV",
     "is_classic": 1, "aktiv": 1},
    {"id": 521, "titel": "The Italian Job", "genre": "Krimi, Komödie", "fsk": 12,
     "jahr": 1969, "regisseur": "Peter Collinson", "format": "2D", "sprache": "OV",
     "is_classic": 0, "aktiv": 0},
    {"id": 522, "titel": "Close Encounters of the Third Kind", "genre": "Sci-Fi", "fsk": 12,
     "jahr": 1977, "regisseur": "Steven Spielberg", "format": "2D", "sprache": "OV",
     "is_classic": 0, "aktiv": 0},
    {"id": 523, "titel": "The Blues Brothers", "genre": "Komödie, Musik", "fsk": 12,
     "jahr": 1980, "regisseur": "John Landis", "format": "2D", "sprache": "OV",
     "is_classic": 0, "aktiv": 0},
    {"id": 524, "titel": "Das Boot", "genre": "Kriegsdrama", "fsk": 16, "jahr": 1981,
     "regisseur": "Wolfgang Petersen", "format": "2D", "sprache": "DE", "is_classic": 0,
     "aktiv": 0},
    {"id": 525, "titel": "The Karate Kid", "genre": "Drama, Sport", "fsk": 6, "jahr": 1984,
     "regisseur": "John G. Avildsen", "format": "2D", "sprache": "OV", "is_classic": 0,
     "aktiv": 0},
    {"id": 526, "titel": "Stand by Me", "genre": "Abenteuer, Drama", "fsk": 12,
     "jahr": 1986, "regisseur": "Rob Reiner", "format": "2D", "sprache": "OV",
     "is_classic": 0, "aktiv": 0},
    {"id": 527, "titel": "Home Alone", "genre": "Komödie, Familie", "fsk": 6, "jahr": 1990,
     "regisseur": "Chris Columbus", "format": "2D", "sprache": "OV", "is_classic": 0,
     "aktiv": 0},
    {"id": 528, "titel": "Schindler's List", "genre": "Drama, Historie", "fsk": 12,
     "jahr": 1993, "regisseur": "Steven Spielberg", "format": "2D", "sprache": "OV",
     "is_classic": 0, "aktiv": 0},
    {"id": 529, "titel": "Forrest Gump", "genre": "Drama", "fsk": 12, "jahr": 1994,
     "regisseur": "Robert Zemeckis", "format": "2D", "sprache": "OV", "is_classic": 0,
     "aktiv": 0},
    {"id": 530, "titel": "Der bewegte Mann", "genre": "Komödie", "fsk": 12, "jahr": 1994,
     "regisseur": "Sönke Wortmann", "format": "2D", "sprache": "DE", "is_classic": 0,
     "aktiv": 0},
]
# Genre-keyword -> (top RGB, bottom RGB, accent RGB); deterministic per genre.
GENRE_PALETTES: dict[str, tuple[tuple[int, int, int], tuple[int, int, int],
                                tuple[int, int, int]]] = {
    "sci-fi":        ((6, 10, 46), (72, 16, 116), (0, 220, 255)),
    "horror":        ((14, 2, 4), (58, 4, 10), (224, 36, 52)),
    "thriller":      ((12, 18, 26), (10, 52, 68), (255, 176, 64)),
    "action":        ((16, 14, 20), (120, 16, 28), (255, 122, 48)),
    "fantasy":       ((22, 10, 52), (18, 92, 70), (255, 206, 84)),
    "abenteuer":     ((10, 36, 30), (108, 76, 20), (255, 198, 88)),
    "familie":       ((38, 44, 92), (200, 110, 48), (255, 232, 168)),
    "animation":     ((34, 16, 74), (16, 110, 132), (255, 214, 90)),
    "komödie":       ((10, 62, 72), (196, 84, 64), (255, 240, 200)),
    "komoedie":      ((10, 62, 72), (196, 84, 64), (255, 240, 200)),
    "krimi":         ((14, 15, 20), (32, 44, 72), (140, 178, 226)),
    "drama":         ((16, 22, 48), (84, 46, 28), (240, 208, 148)),
    "historie":      ((34, 24, 12), (128, 90, 32), (246, 224, 172)),
    "romance":       ((58, 18, 44), (110, 30, 82), (255, 182, 206)),
    "mystery":       ((14, 10, 34), (44, 28, 88), (164, 196, 255)),
    "musik":         ((46, 8, 60), (168, 56, 24), (255, 214, 236)),
    "kriegsdrama":   ((30, 32, 20), (92, 26, 20), (214, 194, 154)),
    "sport":         ((10, 44, 28), (12, 64, 92), (176, 232, 120)),
}

FALLBACK_PALETTES = [
    ((18, 20, 44), (96, 22, 40), (255, 196, 96)),
    ((8, 34, 40), (10, 78, 96), (128, 224, 236)),
    ((30, 18, 54), (72, 36, 96), (226, 150, 255)),
]

FSK_COLORS = {0: "#2e8b57", 6: "#c9a227", 12: "#d97706", 16: "#c0392b", 18: "#7b1113"}

CINEHAUS_BRAND = "CINEHAUS"

_SLUG_ERSETZE = {
    "Ä": "Ae", "Ö": "Oe", "Ü": "Ue", "ä": "ae", "ö": "oe", "ü": "ue", "ß": "ss",
    "À": "A", "Á": "A", "È": "E", "É": "E", "Ì": "I", "Í": "I", "Ò": "O", "Ó": "O",
    "Ù": "U", "Ú": "U",
}


def film_slug(titel: str) -> str:
    """Mirror of PHP film_slug() (app/includes/poster.php): transliterate,
    replace non-alphanumerics with '_', trim, cap at 60 chars ('films' fallback)."""
    s = titel
    for src, dst in _SLUG_ERSETZE.items():
        s = s.replace(src, dst)
    s = re.sub(r"[^A-Za-z0-9]+", "_", s)
    s = s.strip("_")
    if s == "":
        s = "films"
    return s[:60]


def all_films() -> list[dict[str, object]]:
    """Complete seeded catalog (52 films) with normalized defaults."""
    out: list[dict[str, object]] = []
    for f in NOW_SHOWING_FILMS:
        g = dict(f)
        g.setdefault("is_classic", 0)
        g.setdefault("aktiv", 1)
        out.append(g)
    for f in ARCHIVE_CLASSIC_FILMS:
        out.append(dict(f))
    return out


def genre_palette(genre: str, fid: int) -> tuple[tuple[int, int, int], tuple[int, int, int],
                                                 tuple[int, int, int]]:
    """Pick the deterministic palette for a film genre string."""
    for part in str(genre).split(","):
        key = part.strip().lower()
        if key in GENRE_PALETTES:
            return GENRE_PALETTES[key]
    return FALLBACK_PALETTES[fid % len(FALLBACK_PALETTES)]


def fsk_color(fsk: int) -> str:
    return FSK_COLORS.get(int(fsk), "#555555")


def fsk_label(fsk: int) -> str:
    return f"FSK {int(fsk)}"


def format_badges(film: dict[str, object]) -> list[str]:
    """Colloquial format/language badge labels (IMAX/3D/OV/OmU/DE)."""
    badges: list[str] = []
    if str(film.get("format", "2D")).upper() == "3D":
        badges.append("3D")
    sprache = str(film.get("sprache", "DE")).upper()
    if sprache == "OV":
        badges.append("OV")
    elif sprache == "OMU":
        badges.append("OmU")
    else:
        badges.append("DE")
    return badges


def wrap_title(titel: str, width: int) -> list[str]:
    """Greedy word-wrap for poster title typography."""
    words = titel.split()
    lines: list[str] = []
    cur = ""
    for w in words:
        cand = f"{cur} {w}".strip()
        if len(cand) <= width or cur == "":
            cur = cand
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    return lines


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as fh:
        for chunk in iter(lambda: fh.read(65536), b""):
            digest.update(chunk)
    return digest.hexdigest()


def update_manifest(section: str, entries: list[dict[str, object]],
                    assets_root: Path) -> Path:
    """Merge a generator section into <assets_root>/asset_manifest.json (default: DEV_TEST_MEDIA_ROOT)."""
    manifest_path = assets_root / "asset_manifest.json"
    data: dict[str, object] = {
        "schema": 1,
        "generator": "app/tools (Rev. 64 Tier-1, stdlib only)",
        "sections": {},
    }
    if manifest_path.is_file():
        try:
            loaded = json.loads(manifest_path.read_text(encoding="utf-8"))
            if isinstance(loaded, dict) and isinstance(loaded.get("sections"), dict):
                data = loaded
        except (OSError, ValueError):
            pass
    sections = data.get("sections")
    if not isinstance(sections, dict):
        sections = {}
    sections[section] = entries
    ordered = {
        "schema": data.get("schema", 1),
        "generator": data.get("generator", ""),
        "sections": {k: sections[k] for k in sorted(sections)},
    }
    manifest_path.write_text(
        json.dumps(ordered, ensure_ascii=False, indent=1) + "\n", encoding="utf-8"
    )
    return manifest_path

