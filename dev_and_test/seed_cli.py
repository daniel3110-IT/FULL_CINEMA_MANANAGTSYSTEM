#!/usr/bin/env python3
"""CINEHAUS — CLI seed loader (wave refactor_media_data_separation, Slice S4).

Loads the clean master schema or selected demo SQL seeds into a Dev/Test DB.
Stdlib only. Never touches production unless --force is passed explicitly.

Usage (from the repo root):
  python3 dev_and_test/seed_cli.py schema                 # apply database/master_db.sql
  python3 dev_and_test/seed_cli.py seed --module=static   # demo_data/sql/90_* parts
  python3 dev_and_test/seed_cli.py seed --module=modules  # demo_data/sql/91_modules_seed.sql
  python3 dev_and_test/seed_cli.py seed --profile=standard_cinema
  python3 dev_and_test/seed_cli.py status

Flags:
  --dry-run            list files/statements, execute nothing
  --container=NAME     DB container (default: auto-detect cinemagsys-db / cinemagsys-quick-db)
  --no-docker          use a local mariadb client instead of docker exec
  --db-name=NAME       database name (default: cinemagsys, or KINO_DB_NAME)
  --force              allow seeding even when KINO_ENV/APP_ENV=prod
"""
from __future__ import annotations

import argparse
import os
import re
import shutil
import subprocess
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SCHEMA_DIR = ROOT / "database" / "schema"
MASTER_SQL = ROOT / "database" / "master_db.sql"
DEMO_SQL = ROOT / "dev_and_test" / "demo_data" / "sql"
PROFILES = ROOT / "dev_and_test" / "demo_data" / "profiles"
DEFAULT_CONTAINERS = ["cinemagsys-db", "cinemagsys-quick-db"]


def _db_name(arg: str) -> str:
    return arg or os.environ.get("KINO_DB_NAME", "").strip() or "cinemagsys"


def _detect_container(explicit: str) -> str:
    if explicit:
        return explicit
    if shutil.which("docker"):
        for name in DEFAULT_CONTAINERS:
            r = subprocess.run(
                ["docker", "inspect", "-f", "{{.State.Running}}", name],
                capture_output=True, text=True)
            if r.returncode == 0 and r.stdout.strip() == "true":
                return name
    return DEFAULT_CONTAINERS[0]


def _run_sql(sql_text: str, args) -> tuple[int, str]:
    """Execute SQL: docker exec into the DB container, or local mariadb."""
    db = _db_name(args.db_name)
    if args.no_docker:
        client = shutil.which("mariadb") or shutil.which("mysql")
        if not client:
            return 2, "no local mariadb/mysql client found"
        env = dict(os.environ)
        db_pass = os.environ.get("KINO_DB_ROOT_PASS", "")
        if db_pass:
            env["MYSQL_PWD"] = db_pass
        r = subprocess.run([client, "-uroot", db], input=sql_text,
                           capture_output=True, text=True, env=env)
        return r.returncode, (r.stderr or r.stdout).strip()
    container = _detect_container(args.container)
    # Password comes from the container's own env (MARIADB_ROOT_PASSWORD).
    cmd = ["docker", "exec", "-i", container, "sh", "-c",
           'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$1"', "sh", db]
    r = subprocess.run(cmd, input=sql_text, capture_output=True, text=True)
    return r.returncode, (r.stderr or r.stdout).strip()


def _count_statements(sql_text: str) -> int:
    return len(re.findall(r";\s*$", sql_text, flags=re.M))


def _guard_prod(args) -> bool:
    env = (os.environ.get("KINO_ENV") or os.environ.get("APP_ENV") or "").strip().lower()
    if env == "prod" and not args.force:
        print("REFUSED: KINO_ENV/APP_ENV=prod detected — seeding is Dev/Test only "
              "(pass --force to override).", file=sys.stderr)
        return False
    return True


def cmd_schema(args) -> int:
    if not _guard_prod(args):
        return 1
    parts = sorted(SCHEMA_DIR.glob("01_master_schema_part*.sql")) + \
        sorted(SCHEMA_DIR.glob("99_*.sql"))
    if not parts:
        print("no schema parts found under database/schema/", file=sys.stderr)
        return 1
    total = 0
    for p in parts:
        sql = p.read_text(encoding="utf-8")
        n = _count_statements(sql)
        total += n
        if args.dry_run:
            print(f"DRY  {p.relative_to(ROOT)} ({n} statements)")
            continue
        rc, out = _run_sql(sql, args)
        print(f"{'OK  ' if rc == 0 else 'FAIL'} {p.relative_to(ROOT)} ({n} statements)")
        if rc != 0:
            print(out, file=sys.stderr)
            return rc
    print(f"schema applied: {len(parts)} part(s), {total} statements "
          f"(orchestrator: {MASTER_SQL.relative_to(ROOT)})")
    return 0


def _demo_files(module: str) -> list[Path]:
    if module == "static":
        return sorted(DEMO_SQL.glob("90_schema_demo_seeds_part*.sql"))
    if module == "modules":
        f91 = DEMO_SQL / "91_modules_seed.sql"
        return [f91] if f91.is_file() else []
    f = DEMO_SQL / f"{module}.sql"
    return [f] if f.is_file() else []


def _load_profile(name: str) -> dict[str, str]:
    path = PROFILES / f"{name}.env"
    if not path.is_file():
        return {}
    data: dict[str, str] = {}
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        k, v = line.split("=", 1)
        data[k.strip()] = v.strip()
    return data


def _apply_extension_modules(spec: str, args) -> int:
    """Set modules.is_active from the profile (off | all | comma list)."""
    spec = spec.strip().lower()
    if not spec:
        return 0
    if spec == "off":
        sql = "UPDATE `modules` SET `is_active` = 0;"
    elif spec == "all":
        sql = "UPDATE `modules` SET `is_active` = 1;"
    else:
        keys = ",".join("'" + k.strip().replace("'", "") + "'"
                        for k in spec.split(",") if k.strip())
        sql = f"UPDATE `modules` SET `is_active` = 0; "
        sql += f"UPDATE `modules` SET `is_active` = 1 WHERE `module_key` IN ({keys});"
    if args.dry_run:
        print(f"DRY  modules toggle: {spec}")
        return 0
    rc, out = _run_sql(sql, args)
    print(f"{'OK  ' if rc == 0 else 'FAIL'} modules toggle: {spec}")
    if rc != 0:
        print(out, file=sys.stderr)
    return rc


def cmd_seed(args) -> int:
    if not _guard_prod(args):
        return 1
    modules: list[str] = []
    profile: dict[str, str] = {}
    if args.profile:
        profile = _load_profile(args.profile)
        if not profile:
            print(f"profile not found: dev_and_test/demo_data/profiles/{args.profile}.env",
                  file=sys.stderr)
            return 2
        modules = [m.strip() for m in profile.get("DEMO_SQL_MODULES", "").split(",") if m.strip()]
    if args.module:
        modules.append(args.module)
    if not modules:
        print("nothing selected — use --module=static|modules or --profile=<name>",
              file=sys.stderr)
        return 2
    for module in modules:
        files = _demo_files(module)
        if not files:
            print(f"WARN: no demo SQL files for module '{module}' (under "
                  f"{DEMO_SQL.relative_to(ROOT)}/), skipped", file=sys.stderr)
            continue
        for f in files:
            sql = f.read_text(encoding="utf-8")
            n = _count_statements(sql)
            if args.dry_run:
                print(f"DRY  {f.relative_to(ROOT)} ({n} statements)")
                continue
            rc, out = _run_sql(sql, args)
            print(f"{'OK  ' if rc == 0 else 'FAIL'} {f.relative_to(ROOT)} ({n} statements)")
            if rc != 0:
                print(out, file=sys.stderr)
                return rc
    if profile:
        rc = _apply_extension_modules(profile.get("EXTENSION_MODULES", ""), args)
        if rc != 0:
            return rc
    print("seed done")
    return 0


def cmd_status(args) -> int:
    queries = {
        "tables": "SELECT COUNT(*) AS n FROM information_schema.tables "
                  "WHERE table_schema = DATABASE();",
        "films": "SELECT COUNT(*) AS n FROM `films`;",
        "modules": "SELECT COUNT(*) AS n FROM `modules`;",
    }
    for key, q in queries.items():
        if args.dry_run:
            print(f"DRY  {key}: {q}")
            continue
        rc, out = _run_sql(q, args)
        last = out.splitlines()[-1] if out else ""
        print(f"{key:8s} rc={rc} {last}")
    return 0


def main(argv: list[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description="CINEHAUS Dev/Test seed loader (schema + demo SQL).")
    sub = ap.add_subparsers(dest="cmd", required=True)

    for name in ("schema", "seed", "status"):
        sp = sub.add_parser(name)
        sp.add_argument("--dry-run", action="store_true")
        sp.add_argument("--container", default="")
        sp.add_argument("--no-docker", action="store_true")
        sp.add_argument("--db-name", default="")
        sp.add_argument("--force", action="store_true")
        if name == "seed":
            sp.add_argument("--module", default="", help="static | modules | <file-basename>")
            sp.add_argument("--profile", default="", help="profiles/<name>.env preset")

    args = ap.parse_args(argv)
    if args.cmd == "schema":
        return cmd_schema(args)
    if args.cmd == "seed":
        return cmd_seed(args)
    return cmd_status(args)


if __name__ == "__main__":
    sys.exit(main())
