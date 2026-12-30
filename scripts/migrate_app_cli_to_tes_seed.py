#!/usr/bin/env python3
"""Migriert app/cli KOMPLETT nach dev_and_test/tes_seed und loescht app/cli.

- verschiebt alle Dateien aus app/cli (59 Top-Level-PHP inkl. 36 Seeds,
  data/, seed_massive/, seed_rev85/) nach dev_and_test/tes_seed/
  (die frueheren Seed-Kopien werden dabei ersetzt)
- schreibt in den verschobenen PHP-Dateien die App-Pfade auf die neue Lage um:
    __DIR__ . '/../X'   ->  __DIR__ . '/../../app/X'   (db, includes, tools, …)
    dirname(__DIR__)    ->  dirname(__DIR__, 2) . '/app'   (App-Root, z. B. media)
  Gleichordner-Referenzen (data/, display_campaign_*, _common.php) bleiben
  gueltig, weil der komplette Ordner umzieht.
- Sub-Ordner seed_massive/ + seed_rev85/: '/../../X' -> '/../../../app/X'
- aktualisiert Referenzen repo-weit: 'app/cli' -> 'dev_and_test/tes_seed'
  (Code/Doku/SQL; historische Reports unter docs/completed + deepdrift bleiben)
- patcht die Compose-Mounts, damit 'php cli/...' in den Containern weiterlaeuft:
    docker-compose.dev.yml:            ./dev_and_test/tes_seed:/var/www/html/app/cli
    docker_containers/docker-compose:  ../../dev_and_test/tes_seed:/var/www/html/cli
                                       ../../app:/var/www/app (App-Root fuer CLI-Pfade)
- idempotent: fehlt app/cli, werden nur Mounts/Referenzen aufgefrischt.
"""
from __future__ import annotations

import re
import shutil
import sys
from pathlib import Path

PROJECT_ROOT = Path(__file__).resolve().parent.parent
SOURCE = PROJECT_ROOT / "app" / "cli"
TARGET = PROJECT_ROOT / "dev_and_test" / "tes_seed"
SUBDIRS = ("seed_massive", "seed_rev85")
SKIP_DIRS = {".git", "__pycache__", "node_modules"}
SKIP_PREFIXES = ("docs/completed/", "docs/reference/deepdrift_reports/")
TEXT_EXT = {".py", ".md", ".json", ".sh", ".yml", ".yaml", ".txt", ".php",
            ".sql"}
SELF_REL = "scripts/migrate_app_cli_to_tes_seed.py"
REPLACEMENTS = [
    ("app/cli", "dev_and_test/tes_seed"),
    ("cli/webhook_cron.php", "dev_and_test/tes_seed/webhook_cron.php"),
]


def rewrite_php_top(text: str) -> str:
    text = re.sub(r"dirname\(__DIR__\)", "@@APPROOT@@", text)
    text = text.replace("__DIR__ . '/../", "__DIR__ . '/../../app/")
    return text.replace("@@APPROOT@@", "dirname(__DIR__, 2) . '/app'")


def rewrite_php_sub(text: str) -> str:
    return text.replace("__DIR__ . '/../../", "__DIR__ . '/../../../app/")


def _replace_dest(dest: Path) -> None:
    if dest.is_dir():
        shutil.rmtree(dest)
    elif dest.exists():
        dest.unlink()


def move_cli() -> tuple:
    """Move everything from app/cli into tes_seed (rewriting paths)."""
    if not SOURCE.is_dir():
        return 0, 0
    TARGET.mkdir(parents=True, exist_ok=True)
    top_files = sub_files = 0
    for item in sorted(SOURCE.iterdir()):
        if item.name == "__pycache__" or not item.is_file():
            continue
        dest = TARGET / item.name
        _replace_dest(dest)
        if item.suffix == ".php":
            text = rewrite_php_top(
                item.read_text(encoding="utf-8", errors="replace"))
            dest.write_text(text, encoding="utf-8")
        else:
            shutil.copy2(item, dest)
        top_files += 1
    for sub in (*SUBDIRS, "data"):
        src_dir = SOURCE / sub
        if not src_dir.is_dir():
            continue
        dest_dir = TARGET / sub
        _replace_dest(dest_dir)
        shutil.copytree(src_dir, dest_dir)
        if sub in SUBDIRS:
            for f in dest_dir.rglob("*.php"):
                f.write_text(rewrite_php_sub(
                    f.read_text(encoding="utf-8", errors="replace")),
                    encoding="utf-8")
        sub_files += sum(1 for f in dest_dir.rglob("*") if f.is_file())
    shutil.rmtree(SOURCE)
    return top_files, sub_files


def patch_compose() -> int:
    """Keep 'php cli/...' working inside containers via replacement mounts."""
    patched = 0
    dev = PROJECT_ROOT / "docker-compose.dev.yml"
    if dev.is_file():
        text = dev.read_text(encoding="utf-8")
        anchor = "      - ./app:/var/www/html/app\n"
        mount = ("      # app/cli -> dev_and_test/tes_seed (migriert; haelt "
                 "'php cli/...' im Container am Leben)\n"
                 "      - ./dev_and_test/tes_seed:/var/www/html/app/cli\n")
        if anchor in text and ":/var/www/html/app/cli" not in text:
            dev.write_text(text.replace(anchor, anchor + mount, 1),
                           encoding="utf-8")
            patched += 1
    full = PROJECT_ROOT / "dev_and_test" / "docker_containers" / "docker-compose.yml"
    if full.is_file():
        text = full.read_text(encoding="utf-8")
        if "tes_seed:/var/www/html/cli" not in text:
            out, count = [], 0
            for line in text.splitlines(keepends=True):
                out.append(line)
                if line.strip() == "- ../../app:/var/www/html":
                    indent = line[:len(line) - len(line.lstrip())]
                    out.append(f"{indent}- ../../dev_and_test/tes_seed:"
                               "/var/www/html/cli  # app/cli migriert\n")
                    out.append(f"{indent}- ../../app:/var/www/app  "
                               "# App-Root fuer umgeschriebene CLI-Pfade\n")
                    count += 1
            if count:
                full.write_text("".join(out), encoding="utf-8")
                patched += count
    return patched


def rewrite_references() -> tuple:
    """Update app/cli references in code and docs (skip historical reports)."""
    changed_files = total = skipped = 0
    for path in PROJECT_ROOT.rglob("*"):
        if not path.is_file():
            continue
        if path.suffix not in TEXT_EXT and not path.name.startswith(".env"):
            continue
        if any(part in SKIP_DIRS for part in path.parts):
            continue
        rel = path.relative_to(PROJECT_ROOT).as_posix()
        if rel == SELF_REL:
            continue
        if any(rel.startswith(prefix) for prefix in SKIP_PREFIXES):
            continue
        try:
            text = path.read_text(encoding="utf-8")
        except (OSError, UnicodeDecodeError):
            continue
        updated_lines, hits = [], 0
        for line in text.splitlines(keepends=True):
            if ":/var/www" in line:          # Compose-Mounts nie umschreiben
                updated_lines.append(line)
                continue
            new_line = line
            for old, new in REPLACEMENTS:
                hits += new_line.count(old)
                new_line = new_line.replace(old, new)
            updated_lines.append(new_line)
        if hits:
            try:
                path.write_text("".join(updated_lines), encoding="utf-8")
            except OSError:
                skipped += 1
                continue
            changed_files += 1
            total += hits
    return changed_files, total, skipped


def main() -> int:
    top_files, sub_files = move_cli()
    mounts = patch_compose()
    files, hits, skipped = rewrite_references()
    print(f"MIGRATE_APP_CLI_TO_TES_SEED top_files={top_files} "
          f"sub_files={sub_files} mounts_patched={mounts} "
          f"reference_files={files} reference_hits={hits} "
          f"skipped_unwritable={skipped} "
          f"app_cli_exists={SOURCE.exists()}")
    print("MIGRATE_APP_CLI_TO_TES_SEED_DONE")
    return 0 if not SOURCE.exists() else 2


if __name__ == "__main__":
    sys.exit(main())
