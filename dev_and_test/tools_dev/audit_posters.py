#!/usr/bin/env python3
"""CINEHAUS – original movie poster audit (Rev. 106).

Scans 100 % of Film records and validates the poster assets:
  - poster_url non-empty, not a generic placeholder (svg/_placeholder)
  - local file exists (app/media/movies/poster[s]/...) or HTTP URL 200 + image MIME
  - image header parses, non-zero size, portrait theatrical aspect ratio (~2:3)

CLI:
    python3 dev_and_test/tools_dev/audit_posters.py [--json]

DB access uses the running MariaDB container (docker compose exec db mariadb)
— pure stdlib, no MySQL driver needed.
"""
from __future__ import annotations

import argparse
import json
import re
import struct
import subprocess
import sys
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"
POSTER_DIRS = (APP / "media/movies/poster", APP / "media/movies/posters")
ENV_FILE = ROOT / "dev_and_test/docker_containers/.env"

MIME_OK = {"image/jpeg", "image/png", "image/webp", "image/avif"}


def env_get(key: str, default: str = "") -> str:
    if not ENV_FILE.is_file():
        return default
    for line in ENV_FILE.read_text(encoding="utf-8").splitlines():
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip().strip('"').strip("'")
    return default


def query_films() -> list[dict]:
    """Query the Film table via the dockerized MariaDB (stdlib only)."""
    user = env_get("KINO_DB_USER", "cinehaus_app")
    pw = env_get("KINO_DB_PASS", "")
    db = env_get("KINO_DB_NAME", "cinemagsys")
    sql = (
        "SELECT film_id, title, COALESCE(poster_url,''), "
        "COALESCE(YEAR(premiere_date),0) FROM Film ORDER BY film_id;"
    )
    cmd = [
        "docker", "compose", "exec", "-T", "db",
        "mariadb", "-N", "-B", f"-u{user}", f"-p{pw}", db, "-e", sql,
    ]
    try:
        out = subprocess.run(cmd, cwd=ROOT / "dev_and_test/docker_containers",
                             capture_output=True, text=True, timeout=60)
    except (OSError, subprocess.TimeoutExpired):
        return []
    if out.returncode != 0:
        return []
    films = []
    for row in out.stdout.splitlines():
        parts = row.split("\t")
        if len(parts) >= 3:
            films.append({
                "film_id": int(parts[0]),
                "title": parts[1],
                "poster_url": parts[2],
                "year": int(parts[3]) if len(parts) > 3 and parts[3].isdigit() else 0,
            })
    return films


def slugify(title: str) -> str:
    table = str.maketrans({"Ä": "Ae", "Ö": "Oe", "Ü": "Ue", "ä": "ae", "ö": "oe",
                           "ü": "ue", "ß": "ss", "À": "A", "Á": "A", "È": "E",
                           "É": "E", "Ì": "I", "Í": "I", "Ò": "O", "Ó": "O",
                           "Ù": "U", "Ú": "U"})
    s = title.translate(table)
    s = re.sub(r"[^A-Za-z0-9]+", "_", s).strip("_")
    return s[:60] or "film"


def image_info(raw: bytes) -> dict:
    """Parse PNG/JPEG/WebP dimensions from raw bytes (stdlib only)."""
    info = {"ok": False, "w": 0, "h": 0, "fmt": ""}
    if len(raw) < 24:
        return info
    if raw[:8] == b"\x89PNG\r\n\x1a\n":
        w, h = struct.unpack(">II", raw[16:24])
        return {"ok": True, "w": w, "h": h, "fmt": "png"}
    if raw[:2] == b"\xff\xd8":           # JPEG – scan for SOF marker
        i = 2
        while i + 9 < len(raw):
            if raw[i] != 0xFF:
                i += 1
                continue
            marker = raw[i + 1]
            if marker in (0xC0, 0xC1, 0xC2, 0xC3):
                h, w = struct.unpack(">HH", raw[i + 5:i + 9])
                return {"ok": True, "w": w, "h": h, "fmt": "jpg"}
            i += 2 + (struct.unpack(">H", raw[i + 2:i + 4])[0] if i + 4 <= len(raw) else 0)
        return info
    if raw[:4] == b"RIFF" and raw[8:12] == b"WEBP":
        return {"ok": True, "w": 0, "h": 0, "fmt": "webp"}
    if raw[4:8] == b"ftyp" and raw[8:12] in (b"avif", b"avis"):
        return {"ok": True, "w": 0, "h": 0, "fmt": "avif"}
    return info


def check_local(path: Path) -> dict:
    if not path.is_file():
        return {"state": "missing_file"}
    if path.suffix.lower() == ".svg":
        return {"state": "placeholder", "detail": "svg placeholder"}
    raw = path.read_bytes()
    if not raw:
        return {"state": "empty_file"}
    info = image_info(raw)
    if not info["ok"]:
        return {"state": "invalid_image"}
    w, h = info["w"], info["h"]
    if w and h and not (0.55 <= (w / h) <= 0.78):
        return {"state": "bad_aspect", "detail": f"{w}x{h}"}
    return {"state": "valid", "detail": f"{info['fmt']} {w}x{h}"}


def check_http(url: str) -> dict:
    try:
        req = urllib.request.Request(url, method="HEAD")
        with urllib.request.urlopen(req, timeout=5) as res:  # noqa: S310
            mime = res.headers.get("Content-Type", "").split(";")[0].strip()
            if res.status == 200 and mime in MIME_OK:
                return {"state": "valid", "detail": mime}
    except Exception:  # noqa: BLE001 - audit must never crash
        pass
    return {"state": "unreachable_url"}


def audit_film(film: dict) -> dict:
    url = (film.get("poster_url") or "").strip()
    slug = slugify(film["title"])
    rec = {"film_id": film["film_id"], "title": film["title"], "poster_url": url,
           "state": "no_poster"}

    if url and "placeholder" in url.lower():
        rec["state"] = "placeholder"
    elif url and url.startswith("http"):
        rec.update(check_http(url))
    elif url:
        _rel = url.lstrip("/")
        if "poster" in _rel:
            rec.update(check_local(APP / _rel))
        else:
            rec["state"] = "non_poster_path"
    else:
        # No poster_url — look for on-disk candidates (<slug>_original.*)
        for base in POSTER_DIRS:
            for ext in ("jpg", "jpeg", "png", "webp", "avif"):
                cand = base / f"{slug}_original.{ext}"
                if cand.is_file():
                    rec.update(check_local(cand))
                    rec["detail"] = "on-disk original"
                    break
            if rec["state"] != "no_poster":
                break
    return rec


def main() -> int:
    ap = argparse.ArgumentParser(description="CINEHAUS poster audit (Rev. 106)")
    ap.add_argument("--json", action="store_true", help="machine-readable output")
    args = ap.parse_args()

    films = query_films()
    if not films:
        print("ERROR: no films returned (is the db container running?)", file=sys.stderr)
        return 1

    records = [audit_film(f) for f in films]
    valid = [r for r in records if r["state"] == "valid"]
    broken = [r for r in records if r["state"] != "valid"]

    if args.json:
        print(json.dumps({"audited": len(records), "valid": len(valid),
                          "broken": len(broken), "records": records}, indent=2))
    else:
        print(f"audited={len(records)} valid={len(valid)} broken={len(broken)}")
        for r in broken[:50]:
            print(f"  BROKEN film={r['film_id']} {r['title']!r} state={r['state']} "
                  f"url={r['poster_url']!r} detail={r.get('detail', '')}")
    return 0 if not broken else 1


if __name__ == "__main__":
    sys.exit(main())
