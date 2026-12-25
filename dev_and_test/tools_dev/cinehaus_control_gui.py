#!/usr/bin/env python3
"""DEPRECATED launcher shim — forwards to the native Rust ContainerControl (Rev. 87).

The Python/CustomTkinter GUI (Rev. 85) was removed because of its performance
bottlenecks. The GUI is now the native Rust binary
`dev_and_test/cinema_containercontrol/target/release/cinema-containercontrol`
(eframe/egui + tokio, Rev. 86/87).

Build once (as your own user):
    cd dev_and_test/cinema_containercontrol && cargo build --release

This shim keeps the legacy CLI contract working: `--self-check`,
`--set-pos-bar`, `--set-pos-karte`, `--sync-registry`, GUI launch — everything
runs the Rust binary. If the binary is missing, it is built on demand.
"""

from __future__ import annotations

import os
import shutil
import subprocess
import sys
from pathlib import Path

_PKG = Path(__file__).resolve().parent.parent / "cinema_containercontrol"
_BIN_NAMES = ("cinema-containercontrol", "cinema-containercontrol.exe")


def find_binary() -> Path | None:
    for name in _BIN_NAMES:
        rel = _PKG / "target" / "release" / name
        if rel.is_file() and os.access(rel, os.X_OK):
            return rel
    return None


def main(argv: list[str] | None = None) -> int:
    args = list(sys.argv[1:] if argv is None else argv)
    binary = find_binary()
    if binary is None:
        print(
            "[containercontrol] Rust binary not built yet — running cargo build --release …",
            file=sys.stderr,
        )
        cargo = shutil.which("cargo")
        if cargo is None:
            print(
                "ERROR: cargo not found. Install Rust (https://rustup.rs) or run:\n"
                "  cd dev_and_test/cinema_containercontrol && cargo build --release",
                file=sys.stderr,
            )
            return 1
        rc = subprocess.call([cargo, "build", "--release"], cwd=str(_PKG))
        if rc != 0:
            print(
                f"ERROR: cargo build --release failed (rc={rc}) — the legacy Python "
                "GUI was removed (Rev. 87) and cannot be used as a fallback.",
                file=sys.stderr,
            )
            return rc
        binary = find_binary()
        if binary is None:
            print("ERROR: Rust binary still missing after build.", file=sys.stderr)
            return 1
    os.chdir(str(_PKG))
    return subprocess.call([str(binary), *args])


if __name__ == "__main__":
    raise SystemExit(main())
