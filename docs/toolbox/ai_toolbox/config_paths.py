"""Portable path helpers for the AI Toolbox config store (Rev. 116 split).

Extracted from ``config_store.py`` (AGENTS.md §2d 350-line cap). Paths inside
the toolbox folder are stored RELATIVE to ``APP_DIR`` (e.g.
``config/configproject.confproject.json``) — no machine-specific ``/home``
paths, identical in dev/test/prod.

``config_store`` re-exports all three functions, so existing imports
(``from .config_store import portable_path`` …) keep working unchanged.
"""

from __future__ import annotations

from pathlib import Path

APP_DIR: Path = Path(__file__).resolve().parent


def _portable_value(value: str) -> str:
    """Store paths inside the toolbox folder relative (dev/test/prod-safe);
    paths outside stay absolute, relative input is kept as-is."""
    if not value:
        return ""
    p = Path(value).expanduser()
    if not p.is_absolute():
        return str(p)
    try:
        return str(p.resolve().relative_to(APP_DIR.resolve()))
    except (ValueError, OSError):
        return str(p)


def portable_path(value: str) -> str:
    """Display/storage form of a path: relative to the app dir when inside."""
    return _portable_value(str(value or ""))


def _resolved_value(value: str) -> str:
    """Resolve a stored config path (relative → relative to the app folder)."""
    if not value:
        return ""
    p = Path(value).expanduser()
    if not p.is_absolute():
        p = APP_DIR / p
    return str(p.resolve())
