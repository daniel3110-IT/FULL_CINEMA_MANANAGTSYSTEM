#!/usr/bin/env python3
"""CINEHAUS - Rev. 64 Open Backup Safety Gate helper (S14).

Stdlib-only helper used by backup_cinehaus.sh / restore_cinehaus.sh:

  backup_helper.py jsonify <in.tsv> <out.json> <table>
      Convert a MariaDB batch-mode TSV export into a JSON document
      {"table": ..., "row_count": n, "rows": [{...}, ...]}. Open format,
      human-inspectable ("NULL" cells become JSON null).

  backup_helper.py metadata <out_dir> <db_name>
      Scan <out_dir>/tables/*.json + the generated asset folders
      (posters, backdrops, badges) and write <out_dir>/backup_metadata.json
      and <out_dir>/asset_manifest.json (file list, sizes, SHA-256).

  backup_helper.py pairs <out_dir>
      Print "table<TAB>row_count" lines from backup_metadata.json
      (used by restore_cinehaus.sh to verify restored counters).
"""

from __future__ import annotations

import hashlib
import json
import sys
from datetime import datetime, timezone
from pathlib import Path

ASSET_DIRS = [
    ("posters", "dev_and_test/assets/dev_test_media/movies/posters"),
    ("backdrops", "dev_and_test/assets/dev_test_media/movies/backdrops"),
    ("badges", "dev_and_test/assets/dev_test_media/cinema_assets/badges"),
]


def cmd_jsonify(tsv_path: Path, json_path: Path, table: str) -> int:
    lines = tsv_path.read_text(encoding="utf-8", errors="replace").splitlines()
    rows: list[dict[str, str | None]] = []
    if lines:
        header = lines[0].split("\t")
        for raw in lines[1:]:
            if raw == "":
                continue
            cells = raw.split("\t")
            row: dict[str, str | None] = {}
            for i, col in enumerate(header):
                cell = cells[i] if i < len(cells) else ""
                row[col] = None if cell == "NULL" else cell
            rows.append(row)
    payload = {"table": table, "row_count": len(rows), "rows": rows}
    json_path.parent.mkdir(parents=True, exist_ok=True)
    json_path.write_text(
        json.dumps(payload, ensure_ascii=False, indent=1) + "\n", encoding="utf-8"
    )
    print(f"{table}: {len(rows)} rows -> {json_path.name}")
    return 0


def _sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as fh:
        for chunk in iter(lambda: fh.read(65536), b""):
            digest.update(chunk)
    return digest.hexdigest()


def cmd_metadata(out_dir: Path, db_name: str) -> int:
    out_dir.mkdir(parents=True, exist_ok=True)
    tables: dict[str, int] = {}
    tables_dir = out_dir / "tables"
    if tables_dir.is_dir():
        for jf in sorted(tables_dir.glob("*.json")):
            try:
                data = json.loads(jf.read_text(encoding="utf-8"))
            except (OSError, ValueError):
                continue
            tables[str(data.get("table", jf.stem))] = int(data.get("row_count", 0))

    repo = Path(__file__).resolve().parent.parent.parent
    assets: dict[str, list[dict[str, object]]] = {}
    counts: dict[str, int] = {}
    for section, rel in ASSET_DIRS:
        folder = repo / rel
        entries: list[dict[str, object]] = []
        if folder.is_dir():
            for f in sorted(folder.rglob("*")):
                if f.is_file():
                    entries.append({
                        "path": f.relative_to(repo).as_posix(),
                        "bytes": f.stat().st_size,
                        "sha256": _sha256(f),
                    })
        assets[section] = entries
        counts[section] = len(entries)

    manifest = {
        "generated_at_utc": datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ"),
        "db_name": db_name,
        "sections": assets,
    }
    (out_dir / "asset_manifest.json").write_text(
        json.dumps(manifest, ensure_ascii=False, indent=1) + "\n", encoding="utf-8"
    )

    metadata = {
        "generated_at_utc": manifest["generated_at_utc"],
        "db_name": db_name,
        "schema_revision": "Rev. 64",
        "backup_format": "open (SQL dump + JSON exports + SHA-256 checksums)",
        "table_row_counts": tables,
        "table_count": len(tables),
        "asset_counts": counts,
    }
    (out_dir / "backup_metadata.json").write_text(
        json.dumps(metadata, ensure_ascii=False, indent=1) + "\n", encoding="utf-8"
    )
    print(f"metadata: {len(tables)} tables, assets: {counts}")
    return 0


def cmd_pairs(out_dir: Path) -> int:
    meta_path = out_dir / "backup_metadata.json"
    if not meta_path.is_file():
        print("backup_metadata.json missing", file=sys.stderr)
        return 1
    data = json.loads(meta_path.read_text(encoding="utf-8"))
    for table, count in data.get("table_row_counts", {}).items():
        print(f"{table}\t{count}")
    return 0


def main(argv: list[str]) -> int:
    if len(argv) < 2:
        print(__doc__, file=sys.stderr)
        return 2
    cmd = argv[1]
    if cmd == "jsonify" and len(argv) == 5:
        return cmd_jsonify(Path(argv[2]), Path(argv[3]), argv[4])
    if cmd == "metadata" and len(argv) == 4:
        return cmd_metadata(Path(argv[2]), argv[3])
    if cmd == "pairs" and len(argv) == 3:
        return cmd_pairs(Path(argv[2]))
    print(__doc__, file=sys.stderr)
    return 2


if __name__ == "__main__":
    sys.exit(main(sys.argv))
