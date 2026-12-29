"""Entry point: ``python -m docs.toolbox.ai_toolbox <command>``."""

from __future__ import annotations

import sys


def _run() -> int:
    """Lazy import keeps tool start-up fast (only the CLI module is loaded)."""
    from .cli import main

    return int(main(sys.argv[1:]))


if __name__ == "__main__":
    raise SystemExit(_run())
