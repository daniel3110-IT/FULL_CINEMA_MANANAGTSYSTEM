#!/usr/bin/env python3
"""CINEHAUS — .env editor foundation (Rev. 83 S22, stdlib only).

Safe read/update helper for .env files — also importable by the Control GUI:

  python3 env_editor.py list  <env-file> [--reveal]
  python3 env_editor.py get   <env-file> <KEY>
  python3 env_editor.py set   <env-file> <KEY> <VALUE>        # dry-run (default)
  python3 env_editor.py set   <env-file> <KEY> <VALUE> --yes  # writes + backup

Rules: secret-looking keys (PASS|SECRET|TOKEN|KEY) are masked unless --reveal;
a timestamped backup (<file>.bak-YYYYmmdd_HHMMSS) is written before any change;
KEY must match [A-Za-z_][A-Za-z0-9_]*; VALUE must be a single line.
"""
from __future__ import annotations

import re
import shutil
import sys
import time
from pathlib import Path

KEY_RE = re.compile(r"^[A-Za-z_][A-Za-z0-9_]*$")
SECRET_WORDS = ("PASS", "SECRET", "TOKEN", "KEY")


def is_secret(key: str) -> bool:
    up = key.upper()
    return any(w in up for w in SECRET_WORDS)


def mask(value: str) -> str:
    if value == "":
        return "(leer)"
    return f"*** ({len(value)} chars)"


def read_env(path: Path) -> dict[str, str]:
    out: dict[str, str] = {}
    if not path.is_file():
        return out
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, value = line.partition("=")
        out[key.strip()] = value.strip()
    return out


def set_env(path: Path, key: str, value: str, write: bool = False) -> tuple[bool, str]:
    if not KEY_RE.match(key):
        return False, f"invalid key: {key!r}"
    if "\n" in value or "\r" in value:
        return False, "value must be a single line"
    lines = path.read_text(encoding="utf-8").splitlines() if path.is_file() else []
    newline = f"{key}={value}"
    replaced = False
    for i, raw in enumerate(lines):
        if raw.strip().startswith(f"{key}="):
            lines[i] = newline
            replaced = True
            break
    if not replaced:
        lines.append(newline)
    text = "\n".join(lines) + "\n"
    if not write:
        action = "update" if replaced else "append"
        shown = mask(value) if is_secret(key) else value
        return True, f"DRY-RUN ({action}): {key}={shown}  ->  add --yes to write"
    backup = path.with_name(path.name + ".bak-" + time.strftime("%Y%m%d_%H%M%S"))
    if path.is_file():
        shutil.copy2(path, backup)
    path.write_text(text, encoding="utf-8")
    return True, f"written: {key} (backup: {backup.name})"


def main(argv: list[str]) -> int:
    if len(argv) < 3:
        print(__doc__)
        return 2
    cmd, env_path = argv[1], Path(argv[2])
    reveal = "--reveal" in argv
    if cmd == "list":
        data = read_env(env_path)
        for k in sorted(data):
            shown = data[k] if (reveal or not is_secret(k)) else mask(data[k])
            print(f"{k}={shown}")
        return 0
    if cmd == "get" and len(argv) >= 4:
        data = read_env(env_path)
        key = argv[3]
        if key not in data:
            print(f"{key}: not set", file=sys.stderr)
            return 1
        print(data[key] if (reveal or not is_secret(key)) else mask(data[key]))
        return 0
    if cmd == "set" and len(argv) >= 5:
        ok, msg = set_env(env_path, argv[3], argv[4], write="--yes" in argv)
        print(msg, file=sys.stdout if ok else sys.stderr)
        return 0 if ok else 1
    print(__doc__)
    return 2


if __name__ == "__main__":
    raise SystemExit(main(sys.argv))
