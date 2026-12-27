#!/usr/bin/env python3
"""DEPRECATED launcher shim — forwards to the Python ContainerControl (Rev. 86-py).

The native Rust GUI (Rev. 86/87) was removed; ContainerControl now runs as the
Python/CustomTkinter implementation in `dev_and_test/cinema_containercontrol_py/`
(entry `main.py`; easiest start: `./run.sh` — no venv needed when the system
Python can import `customtkinter`).

This shim keeps the legacy CLI contract working: `--self-check`,
`--set-pos-bar`, `--set-pos-karte`, `--sync-registry`, GUI launch — everything
runs the Python implementation.
"""

from __future__ import annotations

import subprocess
import sys
from pathlib import Path

_PKG = Path(__file__).resolve().parent.parent / "cinema_containercontrol_py"
_MAIN = _PKG / "main.py"


def main(argv: list[str] | None = None) -> int:
    args = list(sys.argv[1:] if argv is None else argv)
    if not _MAIN.is_file():
        print(
            f"ERROR: {_MAIN} not found — is the Python package present?",
            file=sys.stderr,
        )
        return 1
    return subprocess.call([sys.executable, str(_MAIN), *args], cwd=str(_PKG))


if __name__ == "__main__":
    raise SystemExit(main())
