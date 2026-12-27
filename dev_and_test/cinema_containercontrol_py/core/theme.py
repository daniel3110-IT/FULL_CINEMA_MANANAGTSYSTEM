"""Boutique-Cinema palette and state colours (same hex values as theme.rs).

Pure data module — safe to import without tkinter/customtkinter.
"""
from __future__ import annotations

ACCENT = "#d4af37"
ACCENT_HOVER = "#e5c158"
WINDOW_BG = "#0b0d12"
CARD_BG = "#141821"
ROW_BG = "#1c2230"
ROW_SELECTED = "#3a3220"
SUBTLE_BG = "#10131a"
TEXT_MAIN = "#eef1f8"
TEXT_DIM = "#9aa3b5"
OK_GREEN = "#34d399"
WARN_YELLOW = "#e5c158"
OVER_RED = "#f87171"
DOT_OFF = "#4a4a55"
BTN_STOP = "#a8433e"
BTN_RESTART = "#b07a35"
BTN_LOGS = "#3f639c"
BTN_START = "#2e9e5b"
BTN_GLOBAL = "#2e2e38"
TERM_BG = "#141019"
TERM_FG = "#e8e2d6"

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
