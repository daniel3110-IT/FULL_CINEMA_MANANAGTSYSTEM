#!/usr/bin/env python3
"""CINEHAUS - Rev. 104 deterministic extra movie posters (Tier-1 asset pipeline).

Generates 2:3 key-art posters (800x1200) for catalogue films that exist in the
database but are NOT part of the Rev. 64 asset catalog mirror
(app/tools/asset_catalog.py), e.g. legacy seed films and late-seeded imports:

  Life      (film_id 4)   -> app/media/movies/posters/Life_poster.svg|png
  Parasite  (film_id 16)  -> app/media/movies/posters/Parasite_poster.svg|png

Deterministic: the same metadata always yields byte-identical files.
Stdlib only, no external hotlinks. Reuses the Rev. 64 helpers
(generate_movie_posters.build_svg / render_png_rows) so the look matches the
existing generated posters in app/media/movies/posters/.

Usage:
  python3 app/tools/generate_extra_posters.py [--out=DIR] [--no-png]
"""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import asset_catalog as cat  # noqa: E402
import generate_movie_posters as gmp  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent
DEFAULT_OUT = ROOT / "media" / "movies" / "posters"

# Metadata mirrors the seeded films rows (app/sql/cinehausdb.sql film_id 4,
# dev_and_test/tes_seed/seed_films.php 'Parasite').
EXTRA_FILMS: list[dict[str, object]] = [
    {"id": 4, "titel": "Life", "genre": "Sci-Fi, Thriller", "fsk": 16,
     "jahr": 2017, "regisseur": "Daniel Espinosa", "format": "2D",
     "sprache": "OV", "premiere": "2017-04-13", "is_classic": 0, "aktiv": 1},
    {"id": 16, "titel": "Parasite", "genre": "Thriller", "fsk": 15,
     "jahr": 2019, "regisseur": "Bong Joon-ho", "format": "2D",
     "sprache": "OV", "premiere": "2019-05-30", "is_classic": 0, "aktiv": 1},
]


def main(argv: list[str]) -> int:
    out_dir = DEFAULT_OUT
    write_png = True
    for arg in argv[1:]:
        if arg.startswith("--out="):
            out_dir = Path(arg.split("=", 1)[1])
        elif arg == "--no-png":
            write_png = False
        else:
            print(f"Unknown argument: {arg}", file=sys.stderr)
            return 2
    out_dir.mkdir(parents=True, exist_ok=True)
    for film in EXTRA_FILMS:
        slug = cat.film_slug(str(film["titel"]))
        svg_path = out_dir / f"{slug}_poster.svg"
        svg_path.write_text(gmp.build_svg(film), encoding="utf-8")
        line = f"OK  {svg_path.name:44s} {svg_path.stat().st_size:6d} B (svg)"
        if write_png:
            png_path = out_dir / f"{slug}_poster.png"
            gmp._write_png(png_path, gmp.render_png_rows(film), gmp.WIDTH, gmp.HEIGHT)  # noqa: SLF001
            line += f" + {png_path.stat().st_size:7d} B (png)"
        print(line)
    print(f"-- {len(EXTRA_FILMS)} poster(s) -> {out_dir} (no manifest update)")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
