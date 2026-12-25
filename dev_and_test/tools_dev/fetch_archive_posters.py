#!/usr/bin/env python3
"""CINEHAUS – Archive poster fetcher (Rev. 51.4).

Fetches original movie posters for the film archive (Film.Aktiv = 0) and stores
them locally as app/media/movies/poster/<slug>_original.<ext>, then writes the
relative path into Film.PosterUrl. Keyless source: Wikipedia (og:image, DE+EN
with opensearch fallback) - same approach as app/tools/fetch_posters.php.
Idempotent: existing local originals / PosterUrl are skipped.

Usage:
  python3 dev_and_test/tools_dev/fetch_archive_posters.py
  python3 dev_and_test/tools_dev/fetch_archive_posters.py --film=57
  python3 dev_and_test/tools_dev/fetch_archive_posters.py --all
"""
from __future__ import annotations

import argparse
import html
import json
import pathlib
import re
import subprocess
import sys
import time
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[2]  # FULL_CINEMA_MANANAGTSYSTEM
POSTER_DIR = ROOT / 'app' / 'media' / 'movies' / 'poster'
UNMATCHED_LOG = pathlib.Path(__file__).resolve().parent / 'fetch_archive_posters_unmatched.log'
UA = 'CINEHAUS-Kino/1.0 (lokales Kino-Schulprojekt; Poster-Fetcher)'


def _http_get(url: str, tries: int = 3, timeout: int = 30) -> bytes | None:
    for i in range(tries):
        try:
            req = urllib.request.Request(url, headers={
                'User-Agent': UA,
                'Accept-Language': 'de-DE,de;q=0.9,en;q=0.8',
            })
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.read()
        except Exception as exc:  # noqa: BLE001
            code = getattr(exc, 'code', None)
            if code is not None and code != 429 and code < 500:
                return None
            time.sleep(2 * (i + 1))
    return None


def db(sql: str) -> list[list[str]]:
    cmd = ['flatpak-spawn', '--host', 'docker', 'exec', '-i', 'cinemagsys-db', 'sh', '-c',
           'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" cinemagsys -N -B']
    p = subprocess.run(cmd, input=sql, capture_output=True, text=True, timeout=180)
    if p.returncode != 0:
        raise RuntimeError('DB error: ' + p.stderr.strip()[:400])
    return [line.split('\t') for line in p.stdout.splitlines() if line.strip()]


def film_slug(title: str) -> str:
    ers = {'Ä': 'Ae', 'Ö': 'Oe', 'Ü': 'Ue', 'ä': 'ae', 'ö': 'oe', 'ü': 'ue', 'ß': 'ss',
           'À': 'A', 'Á': 'A', 'È': 'E', 'É': 'E', 'Ì': 'I', 'Í': 'I',
           'Ò': 'O', 'Ó': 'O', 'Ù': 'U', 'Ú': 'U'}
    s = title.translate(str.maketrans(ers))
    s = re.sub(r'[^A-Za-z0-9]+', '_', s)
    s = s.strip('_')
    if not s:
        s = 'films'
    return s[:60]


def _og_image(lang: str, article: str) -> str | None:
    url = f'https://{lang}.wikipedia.org/wiki/' + urllib.parse.quote(article.replace(' ', '_'))
    raw = _http_get(url, tries=1)
    time.sleep(0.5)
    if not raw:
        return None
    text = raw.decode('utf-8', 'replace')
    m = re.search(r'<meta property="og:image" content="([^"]+)"', text)
    if not m:
        return None
    bild = html.unescape(m.group(1))
    bild = re.sub(r'\?.*$', '', bild)
    return bild if 'upload.wikimedia.org' in bild else None


def wikipedia_poster_url(title: str) -> str | None:
    for lang in ('de', 'en'):
        b = _og_image(lang, title)
        if b:
            return b
    cand: list[tuple[str, str]] = []
    for lang in ('de', 'en'):
        api = (f'https://{lang}.wikipedia.org/w/api.php?action=opensearch&limit=3&format=json&search='
               + urllib.parse.quote(title))
        raw = _http_get(api, tries=1)
        time.sleep(0.7)
        if raw:
            try:
                j = json.loads(raw)
                titles = j[1][:2] if len(j) > 1 and isinstance(j[1], list) else []
                for t in titles:
                    cand.append((lang, t))
            except Exception:  # noqa: BLE001
                pass
    for lang, t in cand:
        b = _og_image(lang, t)
        if b:
            return b
    return None


def image_info(data: bytes):
    """Return (ext, width, height) or None."""
    if len(data) < 8:
        return None
    if data[:2] == b'\xff\xd8':
        i = 2
        while i < len(data) - 9:
            if data[i] != 0xFF:
                i += 1
                continue
            marker = data[i + 1]
            if marker in (0xC0, 0xC1, 0xC2, 0xC3, 0xC5, 0xC6, 0xC7, 0xC9, 0xCA, 0xCB, 0xCD, 0xCE, 0xCF):
                h = int.from_bytes(data[i + 5:i + 7], 'big')
                w = int.from_bytes(data[i + 7:i + 9], 'big')
                return ('jpg', w, h)
            if marker in (0xD8, 0xD9) or 0xD0 <= marker <= 0xD7:
                i += 2
                continue
            seg = int.from_bytes(data[i + 2:i + 4], 'big')
            i += 2 + seg
        return ('jpg', None, None)
    if data[:8] == b'\x89PNG\r\n\x1a\n':
        w = int.from_bytes(data[16:20], 'big')
        h = int.from_bytes(data[20:24], 'big')
        return ('png', w, h)
    if data[:4] == b'RIFF' and data[8:12] == b'WEBP':
        return ('webp', None, None)
    return None


def save_poster(title: str, url: str) -> str | None:
    data = _http_get(url)
    if not data or len(data) < 8192:
        return None
    info = image_info(data)
    if not info:
        return None
    ext, w, h = info
    if w and h and (w < 150 or h < 200):
        return None
    name = film_slug(title) + '_original.' + ext
    POSTER_DIR.mkdir(parents=True, exist_ok=True)
    (POSTER_DIR / name).write_bytes(data)
    return 'media/movies/poster/' + name


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument('--film', type=int)
    ap.add_argument('--all', action='store_true')
    args = ap.parse_args()

    sql = "SELECT ID_Film, Titel, IFNULL(Erscheinungsjahr,''), IFNULL(PosterUrl,'') FROM Film WHERE Aktiv=0"
    if args.film:
        sql += f' AND ID_Film={args.film}'
    sql += ' ORDER BY ID_Film;'
    rows = db(sql)
    print(f'archive films: {len(rows)}')
    unmatched: list[str] = []
    ok = 0
    for row in rows:
        id_, titel = row[0], row[1]
        purl = row[3] if len(row) > 3 else ''
        slug = film_slug(titel)
        exists = list(POSTER_DIR.glob(slug + '_original.*'))
        if exists and not args.all:
            print(f'skip (local exists): {id_} {titel}')
            continue
        url = wikipedia_poster_url(titel)
        if not url:
            print(f'UNMATCHED: {id_} {titel}')
            unmatched.append(f'{id_}\t{titel}')
            continue
        rel = save_poster(titel, url)
        if not rel:
            print(f'FAIL download/quality: {id_} {titel} {url}')
            unmatched.append(f'{id_}\t{titel}\tdownload-fail')
            continue
        db(f"UPDATE Film SET PosterUrl='{rel}' WHERE ID_Film={int(id_)};")
        ok += 1
        print(f'OK: {id_} {titel} -> {rel}')
        time.sleep(0.8)
    if unmatched:
        UNMATCHED_LOG.write_text('\n'.join(unmatched) + '\n', encoding='utf-8')
        print('unmatched logged to', UNMATCHED_LOG)
    print(f'done: {ok} updated, {len(unmatched)} unmatched')
    return 0


if __name__ == '__main__':
    sys.exit(main())
