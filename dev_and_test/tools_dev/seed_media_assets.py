#!/usr/bin/env python3
"""CINEHAUS - Rev. 66 Dev/Test media seeding (link / copy / clean / status).

Dev/Test seed media (generated posters, backdrops, badges, seat plans, demo
gallery images) lives in `dev_and_test/assets/dev_test_media/` - never inside
`app/` (the production tree). This tool puts that media back into the runtime
directories under `app/` so a local Dev/Test checkout serves the full demo
catalog (fast provisioning, idempotent):

  dev_test_media/movies/posters       -> app/media/movies/posters
  dev_test_media/movies/backdrops     -> app/media/movies/backdrops
  dev_test_media/movies/poster        -> app/media/movies/poster
  dev_test_media/gallery              -> app/media/gallery
  dev_test_media/cinema_assets/badges -> app/assets/img/cinema_assets/badges
  dev_test_media/cinema_assets/halls  -> app/assets/img/cinema_assets/halls

Usage (from the repo root):
  python3 dev_and_test/tools_dev/seed_media_assets.py            # copy (default)
  python3 dev_and_test/tools_dev/seed_media_assets.py --link
  python3 dev_and_test/tools_dev/seed_media_assets.py --clean
  python3 dev_and_test/tools_dev/seed_media_assets.py --status

  --copy    copy the seed files into the runtime dirs (default - works in the
            Docker dev stacks, which mount only app/)
  --link    per-file relative symlinks (host-only: the target lives outside
            app/ and does NOT resolve inside a Docker container)
  --clean   remove the seeded files again -> production-clean baseline
            (.gitkeep + the two generic poster placeholders remain)
  --status  per-directory counters: store / linked / files / missing

Real operator uploads are never touched: only files that exist in the seed
store are seeded or cleaned.
"""

from __future__ import annotations

import argparse
import os
import shutil
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
STORE = ROOT / "dev_and_test" / "assets" / "dev_test_media"

# (seed-store relative dir, runtime dir relative to the repo root)
MAPPINGS: list[tuple[str, str]] = [
    ("movies/posters", "app/media/movies/posters"),
    ("movies/backdrops", "app/media/movies/backdrops"),
    ("movies/poster", "app/media/movies/poster"),
    ("gallery", "app/media/gallery"),
    ("cinema_assets/badges", "app/assets/img/cinema_assets/badges"),
    ("cinema_assets/halls", "app/assets/img/cinema_assets/halls"),
]


def store_files(store_dir: Path) -> list[Path]:
    """All seed files of one store directory (recursive, stable order)."""
    if not store_dir.is_dir():
        return []
    return sorted(p for p in store_dir.rglob("*") if p.is_file())


def do_link(apply: bool = True) -> tuple[int, int]:
    """Create per-file relative symlinks. Returns (created, existing)."""
    created = existing = 0
    for store_rel, runtime_rel in MAPPINGS:
        src_dir = STORE / store_rel
        dst_dir = ROOT / runtime_rel
        dst_dir.mkdir(parents=True, exist_ok=True)
        for src in store_files(src_dir):
            dst = dst_dir / src.relative_to(src_dir)
            if dst.is_symlink() or dst.exists():
                existing += 1
                continue
            if apply:
                dst.parent.mkdir(parents=True, exist_ok=True)
                os.symlink(os.path.relpath(src, dst.parent), dst)
            created += 1
    return created, existing


def do_copy(apply: bool = True) -> tuple[int, int]:
    """Copy seed files into the runtime dirs. Returns (copied, existing)."""
    copied = existing = 0
    for store_rel, runtime_rel in MAPPINGS:
        src_dir = STORE / store_rel
        dst_dir = ROOT / runtime_rel
        dst_dir.mkdir(parents=True, exist_ok=True)
        for src in store_files(src_dir):
            dst = dst_dir / src.relative_to(src_dir)
            if dst.is_symlink() or dst.exists():
                existing += 1
                continue
            if apply:
                dst.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(src, dst)
            copied += 1
    return copied, existing


def do_clean(apply: bool = True) -> int:
    """Remove seeded files (symlinks or copies) from the runtime dirs."""
    removed = 0
    for store_rel, runtime_rel in MAPPINGS:
        src_dir = STORE / store_rel
        dst_dir = ROOT / runtime_rel
        for src in store_files(src_dir):
            dst = dst_dir / src.relative_to(src_dir)
            if dst.is_symlink() or dst.is_file():
                if apply:
                    dst.unlink()
                removed += 1
    return removed


def do_status() -> int:
    print(f"seed store: {STORE.relative_to(ROOT)}")
    for store_rel, runtime_rel in MAPPINGS:
        files = store_files(STORE / store_rel)
        dst_dir = ROOT / runtime_rel
        linked = regular = missing = 0
        for src in files:
            dst = dst_dir / src.relative_to(STORE / store_rel)
            if dst.is_symlink():
                linked += 1
            elif dst.is_file():
                regular += 1
            else:
                missing += 1
        print(
            f"  {runtime_rel:42s} store={len(files):3d} linked={linked:3d} "
            f"files={regular:3d} missing={missing:3d}"
        )
    return 0


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(
        description="CINEHAUS Dev/Test media seeding (link/copy/clean/status)."
    )
    group = parser.add_mutually_exclusive_group()
    group.add_argument("--copy", action="store_true", help="copy seed files (default)")
    group.add_argument("--link", action="store_true", help="per-file symlinks (host-only)")
    group.add_argument("--clean", action="store_true", help="remove seeded files")
    group.add_argument("--status", action="store_true", help="show counters")
    parser.add_argument("--dry-run", action="store_true", help="count only, no change")
    args = parser.parse_args(argv)

    if not STORE.is_dir():
        print(f"seed store missing: {STORE}", file=sys.stderr)
        return 1

    if args.status:
        return do_status()
    if args.clean:
        removed = do_clean(apply=not args.dry_run)
        print(f"cleaned {removed} seeded file(s) from the runtime dirs")
        return 0
    if args.link:
        created, existing = do_link(apply=not args.dry_run)
        print(f"link: {created} new symlink(s), {existing} already present")
        print("hint: Docker dev stacks mount only app/ - use the default copy "
              "mode if the app runs in a container", file=sys.stderr)
        return 0
    copied, existing = do_copy(apply=not args.dry_run)
    print(f"copy: {copied} new file(s), {existing} already present")
    return 0


if __name__ == "__main__":
    sys.exit(main())
