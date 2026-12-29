"""Boutique-Cinema palette and state colours (same hex values as theme.rs).

Loads an optional JSON theme preset (env ``CINEHAUS_CC_THEME`` or the local
``theme_cinehaus.json`` next to this file); falls back to the built-in defaults
so the palette stays a pure data module (safe to import without tkinter).
"""
from __future__ import annotations

import json
import os
from pathlib import Path

_DEFAULTS: dict[str, str] = {
    "ACCENT": "#d4af37",
    "ACCENT_HOVER": "#e5c158",
    "WINDOW_BG": "#0b0d12",
    "CARD_BG": "#141821",
    "ROW_BG": "#1c2230",
    "ROW_SELECTED": "#3a3220",
    "SUBTLE_BG": "#10131a",
    "TEXT_MAIN": "#eef1f8",
    "TEXT_DIM": "#9aa3b5",
    "OK_GREEN": "#34d399",
    "WARN_YELLOW": "#e5c158",
    "OVER_RED": "#f87171",
    "DOT_OFF": "#4a4a55",
    "BTN_STOP": "#a8433e",
    "BTN_RESTART": "#b07a35",
    "BTN_LOGS": "#3f639c",
    "BTN_START": "#2e9e5b",
    "BTN_GLOBAL": "#2e2e38",
    "TERM_BG": "#141019",
    "TERM_FG": "#e8e2d6",
}


def _is_hex(value: object) -> bool:
    if not isinstance(value, str) or not value.startswith("#"):
        return False
    body = value[1:]
    return len(body) in (3, 6, 8) and all(c in "0123456789abcdefABCDEF" for c in body)


def _theme_path() -> Path | None:
    env = os.environ.get("CINEHAUS_CC_THEME", "").strip()
    if env:
        p = Path(env)
        if p.is_file():
            return p
    local = Path(__file__).with_name("theme_cinehaus.json")
    return local if local.is_file() else None


def _load_palette() -> tuple[dict[str, str], str]:
    palette = dict(_DEFAULTS)
    name = "default"
    path = _theme_path()
    if path is not None:
        try:
            data = json.loads(path.read_text(encoding="utf-8"))
            src = data.get("palette", data) if isinstance(data, dict) else {}
            if isinstance(src, dict):
                for key, val in src.items():
                    if key in palette and _is_hex(val):
                        palette[key] = val
            name = str(data.get("name", path.stem)) if isinstance(data, dict) else path.stem
        except (OSError, ValueError):
            pass
    return palette, name


_PALETTE, THEME_NAME = _load_palette()

ACCENT = _PALETTE["ACCENT"]
ACCENT_HOVER = _PALETTE["ACCENT_HOVER"]
WINDOW_BG = _PALETTE["WINDOW_BG"]
CARD_BG = _PALETTE["CARD_BG"]
ROW_BG = _PALETTE["ROW_BG"]
ROW_SELECTED = _PALETTE["ROW_SELECTED"]
SUBTLE_BG = _PALETTE["SUBTLE_BG"]
TEXT_MAIN = _PALETTE["TEXT_MAIN"]
TEXT_DIM = _PALETTE["TEXT_DIM"]
OK_GREEN = _PALETTE["OK_GREEN"]
WARN_YELLOW = _PALETTE["WARN_YELLOW"]
OVER_RED = _PALETTE["OVER_RED"]
DOT_OFF = _PALETTE["DOT_OFF"]
BTN_STOP = _PALETTE["BTN_STOP"]
BTN_RESTART = _PALETTE["BTN_RESTART"]
BTN_LOGS = _PALETTE["BTN_LOGS"]
BTN_START = _PALETTE["BTN_START"]
BTN_GLOBAL = _PALETTE["BTN_GLOBAL"]
TERM_BG = _PALETTE["TERM_BG"]
TERM_FG = _PALETTE["TERM_FG"]

_STATE_COLORS = {
    "running": OK_GREEN,
    "healthy": OK_GREEN,
    "starting": WARN_YELLOW,
    "restarting": WARN_YELLOW,
    "created": WARN_YELLOW,
    "paused": WARN_YELLOW,
    "off": DOT_OFF,
    "exited": OVER_RED,
    "dead": OVER_RED,
    "unreachable": OVER_RED,
}

_LIVE_STATES = ("running", "healthy", "starting")


def state_color(state: str) -> str:
    """Colour for a container state string (same mapping as theme.rs)."""
    return _STATE_COLORS.get(state, TEXT_DIM)


def is_live(state: str) -> bool:
    """True for states that count as live (endpoint gets the accent colour)."""
    return state in _LIVE_STATES


def dark_ctk_theme() -> dict:
    """Palette hints applied to CustomTkinter widgets by the UI layer."""
    return {
        "appearance_mode": "dark",
        "window_bg": WINDOW_BG,
        "card_bg": CARD_BG,
        "row_bg": ROW_BG,
        "subtle_bg": SUBTLE_BG,
        "text_main": TEXT_MAIN,
        "text_dim": TEXT_DIM,
        "accent": ACCENT,
        "term_bg": TERM_BG,
        "term_fg": TERM_FG,
    }
