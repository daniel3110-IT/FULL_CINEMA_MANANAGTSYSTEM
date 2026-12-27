#!/usr/bin/env python3
"""CINEHAUS – original movie poster backfill (Rev. 106).

For every Film whose poster is missing / placeholder / broken:
  1. query TMDB (by title + release year, fallback plain title search)
  2. download the official original theatrical poster (w780 artwork)
  3. store it as app/media/movies/poster/<slug>_original.jpg
  4. atomically update Film.poster_url
  5. emit a structured report (audited / already_valid / backfilled / unresolved)

CLI:
    python3 dev_and_test/tools_dev/backfill_posters.py [--dry-run] [--json]

Requires TMDB_API_KEY (or KINO_TMDB_API_KEY) in the environment or in
dev_and_test/docker_containers/.env / repo .env. Pure stdlib.
"""
from __future__ import annotations

import argparse
import json
import os
import shutil
import subprocess
import sys
import urllib.parse
import urllib.request
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import audit_posters as audit  # noqa: E402

ROOT = audit.ROOT
ENV_FILE = audit.ENV_FILE
POSTER_DIR = audit.APP / "media/movies/poster"
TMDB_IMAGE_BASE = "https://image.tmdb.org/t/p/w780"
TMDB_API = "https://api.themoviedb.org/3"


def api_key() -> str:
    for key in ("TMDB_API_KEY", "KINO_TMDB_API_KEY", "TMDB_KEY"):
        val = os.environ.get(key, "").strip() or audit.env_get(key)
        if val:
            return val
    root_env = ROOT / ".env"
    if root_env.is_file():
        for line in root_env.read_text(encoding="utf-8").splitlines():
            if line.split("=", 1)[0] in ("TMDB_API_KEY", "KINO_TMDB_API_KEY"):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    return ""


def tmdb_search(title: str, year: int, key: str) -> str:
    """Return the TMDB poster_path for a film or '' (no match)."""
    for params in (
        {"query": title, "year": str(year)} if year else {"query": title},
        {"query": title},
    ):
        url = (TMDB_API + "/search/movie?" + urllib.parse.urlencode(params)
               + "&include_adult=false&language=de-DE&api_key=" + key)
        try:
            with urllib.request.urlopen(url, timeout=8) as res:  # noqa: S310
                data = json.loads(res.read().decode("utf-8"))
        except Exception:  # noqa: BLE001
            continue
        for hit in data.get("results", []):
            if hit.get("poster_path"):
                return str(hit["poster_path"])
    return ""


def download(url: str, dest: Path) -> bool:
    try:
        req = urllib.request.Request(url, headers={"User-Agent": "CinehausPosterBackfill/106"})
        with urllib.request.urlopen(req, timeout=20) as res:  # noqa: S310
            raw = res.read()
        if len(raw) < 1024:
            return False
        tmp = dest.with_suffix(dest.suffix + ".part")
        tmp.write_bytes(raw)
        shutil.move(str(tmp), str(dest))
        return True
    except Exception:  # noqa: BLE001
        return False


def db_update(film_id: int, rel_path: str) -> bool:
    user = audit.env_get("KINO_DB_USER", "cinehaus_app")
    pw = audit.env_get("KINO_DB_PASS", "")
    db = audit.env_get("KINO_DB_NAME", "cinemagsys")
    sql = f"UPDATE Film SET poster_url = '{rel_path}' WHERE film_id = {int(film_id)};"
    cmd = ["docker", "compose", "exec", "-T", "db",
           "mariadb", "-u" + user, "-p" + pw, db, "-e", sql]
    try:
        out = subprocess.run(cmd, cwd=ROOT / "dev_and_test/docker_containers",
                             capture_output=True, text=True, timeout=30)
        return out.returncode == 0
    except (OSError, subprocess.TimeoutExpired):
        return False


def main() -> int:
    ap = argparse.ArgumentParser(description="CINEHAUS poster backfill (Rev. 106)")
    ap.add_argument("--dry-run", action="store_true")
    ap.add_argument("--json", action="store_true")
    args = ap.parse_args()

    films = audit.query_films()
    if not films:
        print("ERROR: no films returned (is the db container running?)", file=sys.stderr)
        return 1

    key = api_key()
    if not key and not args.dry_run:
        print("ERROR: TMDB_API_KEY missing (env or .env).", file=sys.stderr)
        return 2

    report = {"audited": len(films), "already_valid": 0, "backfilled": 0, "unresolved": []}
    for film in films:
        rec = audit.audit_film(film)
        if rec["state"] == "valid":
            report["already_valid"] += 1
            continue
        if args.dry_run:
            report["unresolved"].append({"film_id": film["film_id"],
                                         "title": film["title"], "reason": "dry-run"})
            continue
        poster_path = tmdb_search(film["title"], film.get("year", 0), key)
        if not poster_path:
            report["unresolved"].append({"film_id": film["film_id"],
                                         "title": film["title"], "reason": "no tmdb match"})
            continue
        dest = POSTER_DIR / (audit.slugify(film["title"]) + "_original.jpg")
        dest.parent.mkdir(parents=True, exist_ok=True)
        if not download(TMDB_IMAGE_BASE + poster_path, dest):
            report["unresolved"].append({"film_id": film["film_id"],
                                         "title": film["title"], "reason": "download failed"})
            continue
        rel = f"media/movies/poster/{dest.name}"
        if db_update(film["film_id"], rel):
            report["backfilled"] += 1
        else:
            report["unresolved"].append({"film_id": film["film_id"],
                                         "title": film["title"], "reason": "db update failed"})

    if args.json:
        print(json.dumps(report, indent=2))
    else:
        print(f"audited={report['audited']} already_valid={report['already_valid']} "
              f"backfilled={report['backfilled']} unresolved={len(report['unresolved'])}")
        for item in report["unresolved"][:25]:
            print(f"  UNRESOLVED {item}")
    return 0


if __name__ == "__main__":
    sys.exit(main())