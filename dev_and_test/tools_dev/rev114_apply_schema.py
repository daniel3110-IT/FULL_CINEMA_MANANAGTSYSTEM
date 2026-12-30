#!/usr/bin/env python3
"""Rev. 114 schema helper — applies the device-registration tables to the DB.

Usage (from anywhere; repo root recommended):
    python3 dev_and_test/tools_dev/rev114_apply_schema.py            # apply
    python3 dev_and_test/tools_dev/rev114_apply_schema.py --check    # only check
    python3 dev_and_test/tools_dev/rev114_apply_schema.py --sql-print

Channels (first working wins):
  1) docker exec into the running DB container (cinemagsys-db = full dev
     stack, cinemagsys-quick-db = quick dev stack)
  2) direct TCP via pymysql (exposed host DB, e.g. db-debug override)
  3) prints manual instructions (phpMyAdmin SQL paste / mariadb CLI)

Idempotent: the Rev. 114 block uses CREATE TABLE IF NOT EXISTS / INSERT IGNORE.
Creates: device_counters, devices, master_configs, display_configs + permissions.
"""
from __future__ import annotations

import shutil
import subprocess
import sys
from pathlib import Path

REPO = Path(__file__).resolve().parents[2]
SQL_FILE = REPO / "app" / "sql" / "cinehausdb.sql"
MARKER = "-- Rev. 114:"
TABLES = ["device_counters", "devices", "master_configs", "display_configs"]
CONTAINERS = [
    ("cinemagsys-db", REPO / "dev_and_test" / "docker_containers" / ".env", "MARIADB_ROOT_PASS"),
    ("cinemagsys-quick-db", REPO / ".env", "KINO_DB_ROOT_PASS"),
]


def read_env(path: Path) -> dict:
    """Parse a simple KEY=VALUE .env file (comments + quotes handled)."""
    data: dict = {}
    if not path.is_file():
        return data
    for line in path.read_text(encoding="utf-8", errors="replace").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, val = line.split("=", 1)
        data[key.strip()] = val.strip().strip('"').strip("'")
    return data


def extract_block() -> str:
    """Return the Rev. 114 schema block (from its marker in the SQL file)."""
    sql = SQL_FILE.read_text(encoding="utf-8")
    idx = sql.find(MARKER)
    if idx < 0:
        raise SystemExit("Rev. 114 block not found in app/sql/cinehausdb.sql")
    return sql[idx:]


def split_statements(block: str) -> list:
    """Split the SQL block into statements (comment-only lines stripped)."""
    stmts: list = []
    buf: list = []
    for raw in block.splitlines():
        line = raw.rstrip()
        if not line.strip() or line.lstrip().startswith("--"):
            continue
        buf.append(line)
        if line.endswith(";"):
            stmt = "\n".join(buf).strip()
            if stmt and stmt != ";":
                stmts.append(stmt[:-1].strip())
            buf = []
    return stmts


def docker_available() -> bool:
    return shutil.which("docker") is not None


def container_exists(name: str) -> bool:
    res = subprocess.run(
        ["docker", "inspect", "-f", "{{.Name}}", name],
        capture_output=True, text=True,
    )
    return res.returncode == 0


def container_running(name: str) -> bool:
    res = subprocess.run(
        ["docker", "inspect", "-f", "{{.State.Running}}", name],
        capture_output=True, text=True,
    )
    return res.returncode == 0 and res.stdout.strip() == "true"


def wait_db_ready(container: str, root_pw: str, timeout: int = 90) -> bool:
    """Poll mariadb-admin ping until the DB inside the container answers."""
    import time
    deadline = time.time() + timeout
    while time.time() < deadline:
        res = subprocess.run(
            ["docker", "exec", "-e", "MYSQL_PWD=" + root_pw, container,
             "mariadb-admin", "--protocol=socket", "-u", "root", "ping"],
            capture_output=True, text=True,
        )
        if res.returncode == 0 and "alive" in (res.stdout or "").lower():
            return True
        time.sleep(2)
    return False


def run_docker(container: str, root_pw: str, db_name: str, sql: str):
    return subprocess.run(
        ["docker", "exec", "-i", "-e", "MYSQL_PWD=" + root_pw, container,
         "mariadb", "--protocol=socket", "-u", "root", db_name],
        input=sql, capture_output=True, text=True,
    )


def check_docker(container: str, root_pw: str, db_name: str) -> list:
    names = ",".join("'" + t + "'" for t in TABLES)
    query = (
        "SELECT TABLE_NAME FROM information_schema.TABLES "
        "WHERE TABLE_SCHEMA='" + db_name + "' AND TABLE_NAME IN (" + names + ");"
    )
    res = run_docker(container, root_pw, db_name, query)
    if res.returncode != 0:
        return []
    return [n.strip() for n in res.stdout.splitlines() if n.strip() in TABLES]


def try_pymysql(stmts: list) -> bool:
    """Channel 2: direct TCP with pymysql using .env root/DB credentials."""
    try:
        import pymysql  # type: ignore
    except Exception:
        return False
    env = read_env(REPO / ".env")
    host = env.get("KINO_DB_HOST", "127.0.0.1")
    port = int(env.get("KINO_DB_PORT", "3306") or "3306")
    user = env.get("KINO_DB_ROOT_USER") or env.get("KINO_DB_USER", "root")
    pw = env.get("KINO_DB_ROOT_PASS") or env.get("KINO_DB_PASS", "")
    db = env.get("KINO_DB_NAME", "cinemagsys")
    try:
        conn = pymysql.connect(host=host, port=port, user=user, password=pw, database=db)
    except Exception:
        return False
    try:
        with conn.cursor() as cur:
            for stmt in stmts:
                cur.execute(stmt)
                if cur.description:
                    cur.fetchall()
            cur.execute(
                "SELECT TABLE_NAME FROM information_schema.TABLES "
                "WHERE TABLE_SCHEMA=%s AND TABLE_NAME IN (%s,%s,%s,%s)",
                (db, TABLES[0], TABLES[1], TABLES[2], TABLES[3]),
            )
            found = [row[0] for row in cur.fetchall()]
        conn.commit()
        print("pymysql channel OK — tables found:", ", ".join(sorted(found)))
        return True
    except Exception as exc:  # pragma: no cover - defensive channel
        print("pymysql channel failed:", str(exc)[:120])
        return False
    finally:
        conn.close()


def print_manual(block: str) -> None:
    print("No direct DB channel available (docker not running / no pymysql TCP).")
    print("Apply ONE of these:")
    print("  A) phpMyAdmin: database cinemagsys -> tab SQL -> paste block -> OK")
    print("  B) terminal:   sudo mariadb -u root < app/sql/cinehausdb.sql")
    print("  C) dev stack:  bash dev_and_test/docker_containers/bin/db-ensure-schema.sh")
    print("  D) copy-ready SQL block:")
    print("-" * 72)
    print(block)
    print("-" * 72)


def main() -> int:
    check_only = "--check" in sys.argv[1:]
    sql_print = "--sql-print" in sys.argv[1:]

    block = extract_block()
    stmts = split_statements(block)

    if sql_print:
        print(block)
        return 0

    # Channel 1: docker container (full dev stack then quick dev stack).
    # A stopped container is auto-started and awaited (all-containers-stopped case).
    if docker_available():
        for container, env_file, pw_key in CONTAINERS:
            env = read_env(env_file)
            root_pw = env.get(pw_key, "")
            db_name = env.get("KINO_DB_NAME", "cinemagsys") or "cinemagsys"
            if not root_pw or not container_exists(container):
                continue
            if not container_running(container):
                print(container, "is stopped — starting it …")
                subprocess.run(["docker", "start", container], capture_output=True, text=True)
                if not wait_db_ready(container, root_pw):
                    print(container, "did not become ready within 90s")
                    continue
            if check_only:
                found = check_docker(container, root_pw, db_name)
                print(container, "tables present:", ", ".join(found) or "(none)")
                return 0 if len(found) == len(TABLES) else 1
            res = run_docker(container, root_pw, db_name, ";\n".join(stmts) + ";")
            if res.returncode != 0:
                print(container, "apply failed:", (res.stderr or res.stdout).strip()[:200])
                continue
            found = check_docker(container, root_pw, db_name)
            print(container, "applied — tables:", ", ".join(sorted(found)))
            return 0 if len(found) == len(TABLES) else 1

    # Channel 2: direct TCP (pymysql).
    if not check_only and try_pymysql(stmts):
        return 0

    # Channel 3: manual instructions.
    print_manual(block)
    return 2


if __name__ == "__main__":
    raise SystemExit(main())

