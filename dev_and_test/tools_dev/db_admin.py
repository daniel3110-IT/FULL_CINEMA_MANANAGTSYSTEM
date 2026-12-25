#!/usr/bin/env python3
"""CINEHAUS — DB admin helper for the Control GUI (Rev. 83 S22, stdlib only).

Thin wrapper around the canonical Rev. 64 open-format backup suite and
read-only container checks (subprocess only — NEVER the Docker socket):

  python3 db_admin.py status                  # container + health + key table counts
  python3 db_admin.py backup                  # backup_cinehaus.sh
  python3 db_admin.py verify   <backup-dir>   # sha256sum -c SHA256SUMS
  python3 db_admin.py restore  <backup-dir> [--yes]   # dry-run default
"""
from __future__ import annotations

import subprocess
import sys
from pathlib import Path

REPO = Path(__file__).resolve().parents[2]
TOOLS = REPO / "dev_and_test" / "tools_dev"
DB_CONTAINER = "cinemagsys-db"
DEV_ENV = REPO / "dev_and_test" / "docker_containers" / ".env"


def _env_value(key: str) -> str:
    if not DEV_ENV.is_file():
        return ""
    for line in DEV_ENV.read_text(encoding="utf-8").splitlines():
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip()
    return ""


def run(cmd: list[str], cwd: Path | None = None) -> tuple[int, str]:
    try:
        res = subprocess.run(cmd, cwd=cwd, capture_output=True, text=True, timeout=180)
        return res.returncode, (res.stdout + res.stderr).strip()
    except Exception as exc:  # noqa: BLE001 — CLI wrapper reports as text
        return 1, f"error: {exc}"


def db_status() -> int:
    code, out = run(["docker", "ps", "--format", "{{.Names}}\t{{.Status}}"])
    if code != 0:
        print(f"docker unavailable: {out}")
        return 1
    rows = [line for line in out.splitlines() if line.startswith(DB_CONTAINER + "\t")]
    print("container:", rows[0] if rows else f"{DB_CONTAINER} NOT running")
    if not rows:
        return 1
    root_pw = _env_value("MARIADB_ROOT_PASS")
    for table in ("films", "members", "reservations", "shifts"):
        cmd = ["docker", "exec", "-e", f"MYSQL_PWD={root_pw}", DB_CONTAINER,
               "mariadb", "--protocol=socket", "-u", "root", "-N", "-B",
               "-e", f"SELECT COUNT(*) FROM {table};"]
        c, o = run(cmd)
        print(f"  {table}: {o.splitlines()[-1] if c == 0 and o else 'n/a'}")
    return 0


def db_backup() -> int:
    code, out = run(["bash", str(TOOLS / "backup_cinehaus.sh")])
    print(out)
    return code


def db_verify(directory: Path) -> int:
    code, out = run(["sha256sum", "-c", "SHA256SUMS"], cwd=directory)
    print(out)
    return code


def db_restore(directory: Path, yes: bool) -> int:
    cmd = ["bash", str(TOOLS / "restore_cinehaus.sh"), str(directory)]
    if yes:
        cmd.append("--yes")
    code, out = run(cmd)
    print(out)
    return code


def main(argv: list[str]) -> int:
    if len(argv) < 2:
        print(__doc__)
        return 2
    cmd = argv[1]
    if cmd == "status":
        return db_status()
    if cmd == "backup":
        return db_backup()
    if cmd == "verify" and len(argv) >= 3:
        return db_verify(Path(argv[2]))
    if cmd == "restore" and len(argv) >= 3:
        return db_restore(Path(argv[2]), "--yes" in argv)
    print(__doc__)
    return 2


if __name__ == "__main__":
    raise SystemExit(main(sys.argv))
