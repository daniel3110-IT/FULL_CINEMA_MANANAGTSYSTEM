#!/usr/bin/env python3
"""Cinema ContainerControl — Python/CustomTkinter desktop GUI entry point.

1:1 functional replica of the Rust eframe/egui app (Rev. 86).

Run (as your own user — Docker access comes from the ``docker`` group):
    python3 main.py

Headless CLI:
    … --self-check                        environment + docker + POS diagnostics
    … --set-pos-bar ok|reject              POS simulation (cash)
    … --set-pos-karte ok|reject|timeout    POS simulation (card)
    … --sync-registry [--write]            registry <-> compose drift audit / adopt
    … --list-profiles                      configured connection profiles
    … --allow-root                         debug only — never run as root normally
"""
from __future__ import annotations

import os
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))


def main(argv: list[str]) -> int:
    from core import selfcheck

    rc = selfcheck.run_cli(argv)
    if rc is not None:
        return rc
    if os.name == "posix" and hasattr(os, "geteuid") and os.geteuid() == 0:
        if "--allow-root" not in argv:
            print(
                "ERROR: running as root is not supported — start without sudo.",
                file=sys.stderr,
            )
            return 2
    from core.registry import Registry

    try:
        registry = Registry.load()
    except ValueError as exc:
        print(f"ERROR: registry not loadable: {exc}", file=sys.stderr)
        return 1
    try:
        import app
    except ImportError as exc:
        print(
            f"ERROR: GUI dependencies missing ({exc}). "
            "Install with: pip install -r requirements.txt",
            file=sys.stderr,
        )
        return 2
    return app.run_gui(registry)


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
