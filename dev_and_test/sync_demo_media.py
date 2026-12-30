#!/usr/bin/env python3
"""CINEHAUS — Dev media auto-sync: app/media/ -> dev_and_test/demo_data/media/.

Wave refactor_media_data_separation (Slice S5). Stdlib only.

One-way mirror: the production tree (app/media/) is READ-ONLY to this tool;
only the mirror under dev_and_test/demo_data/media/ is written.

Usage (from the repo root):
  python3 dev_and_test/sync_demo_media.py --once      # single sync pass (default)
  python3 dev_and_test/sync_demo_media.py --watch     # daemon: poll every 2 s
  python3 dev_and_test/sync_demo_media.py --status    # per-folder counters
  python3 dev_and_test/sync_demo_media.py --dry-run   # report only, never write
  python3 dev_and_test/sync_demo_media.py --clean     # drop stale mirror files

Rules:
  * hidden files (.gitkeep, dotfiles) and __pycache__ are skipped
  * operator originals (*_original.*) are mirrored but NEVER deleted by --clean
  * every writing run appends one summary line to demo_data/sync_log.txt
"""
from __future__ import annotations

import argparse
import hashlib
import shutil
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SRC = ROOT / "app" / "media"
DST = ROOT / "dev_and_test" / "demo_data" / "media"
LOG = ROOT / "dev_and_test" / "demo_data" / "sync_log.txt"
SKIP_DIRS = {"__pycache__"}


def _iter_files(base: Path):
    """Yield files under base, skipping hidden entries and __pycache__."""
    if not base.is_dir():
        return
    for p in sorted(base.rglob("*")):
        if not p.is_file():
            continue
        rel = p.relative_to(base)
        if any(part in SKIP_DIRS for part in rel.parts):
            continue
        if any(part.startswith(".") for part in rel.parts):
            continue
        yield p, rel


def _same_file(a: Path, b: Path) -> bool:
    """Cheap equality: size + mtime; sha256 fallback when both match."""
    try:
        sa, sb = a.stat(), b.stat()
    except OSError:
        return False
    if sa.st_size != sb.st_size:
        return False
    if int(sa.st_mtime_ns) == int(sb.st_mtime_ns):
        return True
    ha = hashlib.sha256(a.read_bytes()).hexdigest()
    hb = hashlib.sha256(b.read_bytes()).hexdigest()
    return ha == hb


def sync_once(dry_run: bool = False) -> dict[str, int]:
    """Mirror SRC -> DST. Returns counters."""
    stats = {"copied": 0, "updated": 0, "unchanged": 0, "missing_src": 0}
    if not SRC.is_dir():
        stats["missing_src"] = 1
        return stats
    for src, rel in _iter_files(SRC):
        dst = DST / rel
        if dst.exists() and _same_file(src, dst):
            stats["unchanged"] += 1
            continue
        if dst.exists():
            stats["updated"] += 1
        else:
            stats["copied"] += 1
        if not dry_run:
            dst.parent.mkdir(parents=True, exist_ok=True)
            shutil.copy2(src, dst)
    return stats


def clean_mirror(dry_run: bool = False) -> int:
    """Remove mirror files that no longer exist in SRC (keeps *_original.*)."""
    removed = 0
    for dst, rel in _iter_files(DST):
        if dst.name.endswith("_original" + dst.suffix) or "_original." in dst.name:
            continue
        if not (SRC / rel).exists():
            if not dry_run:
                dst.unlink()
            removed += 1
    return removed


def status() -> int:
    """Print per-folder counters (src files / mirror files / missing / changed)."""
    print(f"source: {SRC.relative_to(ROOT)}")
    print(f"mirror: {DST.relative_to(ROOT)}")
    per_dir: dict[str, dict[str, int]] = {}
    for src, rel in _iter_files(SRC):
        top = rel.parts[0] if len(rel.parts) > 1 else "."
        row = per_dir.setdefault(top, {"src": 0, "missing": 0, "changed": 0})
        row["src"] += 1
        dst = DST / rel
        if not dst.exists():
            row["missing"] += 1
        elif not _same_file(src, dst):
            row["changed"] += 1
    for top in sorted(per_dir):
        r = per_dir[top]
        print(f"  {top:24s} src={r['src']:4d} missing={r['missing']:4d} changed={r['changed']:4d}")
    print(f"mirror files total: {len(list(_iter_files(DST)))}")
    return 0


def _log(line: str) -> None:
    LOG.parent.mkdir(parents=True, exist_ok=True)
    stamp = datetime.now(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
    with LOG.open("a", encoding="utf-8") as fh:
        fh.write(f"{stamp} {line}\n")


def _snapshot() -> dict[str, tuple[int, int]]:
    return {str(rel): (p.stat().st_size, p.stat().st_mtime_ns) for p, rel in _iter_files(SRC)}


def watch(interval: float = 2.0) -> int:
    """Poll SRC; run a sync pass whenever the file snapshot changes."""
    last = _snapshot()
    print(f"watching {SRC.relative_to(ROOT)} (poll {interval:.0f}s) — Ctrl+C to stop")
    try:
        while True:
            time.sleep(interval)
            cur = _snapshot()
            if cur != last:
                stats = sync_once()
                changed = stats["copied"] + stats["updated"]
                if changed:
                    line = (f"watch copied={stats['copied']} updated={stats['updated']} "
                            f"unchanged={stats['unchanged']}")
                    _log(line)
                    print(line)
                last = cur
    except KeyboardInterrupt:
        print("stopped")
    return 0


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="Mirror app/media/ into dev_and_test/demo_data/media/.")
    g = ap.add_mutually_exclusive_group()
    g.add_argument("--once", action="store_true", help="single sync pass (default)")
    g.add_argument("--watch", action="store_true", help="daemon loop (2 s poll)")
    g.add_argument("--status", action="store_true", help="per-folder counters")
    g.add_argument("--clean", action="store_true", help="drop stale mirror files")
    ap.add_argument("--dry-run", action="store_true", help="report only, never write")
    args = ap.parse_args(argv)

    if args.status:
        return status()
    if args.watch:
        return watch()
    if args.clean:
        removed = clean_mirror(dry_run=args.dry_run)
        print(f"clean: removed={removed} (dry_run={args.dry_run})")
        if not args.dry_run:
            _log(f"clean removed={removed}")
        return 0
    stats = sync_once(dry_run=args.dry_run)
    print(f"sync: copied={stats['copied']} updated={stats['updated']} "
          f"unchanged={stats['unchanged']} (dry_run={args.dry_run})")
    if not args.dry_run and (stats["copied"] or stats["updated"]):
        _log(f"sync copied={stats['copied']} updated={stats['updated']}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
