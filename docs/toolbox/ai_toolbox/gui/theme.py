"""Styling constants and ttk theme setup for the AI Toolbox GUI.

Palette follows the CineHouse brand tokens (obsidian canvas surfaces with
crimson -> amber accents) so the toolbox shares the visual language of the
cinema tooling. Pure tkinter/ttk — no third-party theme packages.
"""

from __future__ import annotations

from typing import Any

COLORS: dict[str, str] = {
    "bg": "#090A0F",
    "surface": "#12141D",
    "surface_alt": "#1B1E2B",
    "border": "#2A2E3F",
    "fg": "#E8E6F0",
    "fg_muted": "#8B8FA3",
    "accent": "#D64541",
    "accent_hover": "#F5A623",
    "success": "#3FB950",
    "error": "#F85149",
    "info": "#58A6FF",
    "warning": "#D29922",
    "log_bg": "#0D1017",
}

FONTS: dict[str, tuple[Any, ...]] = {
    "base": ("Helvetica", 10),
    "heading": ("Helvetica", 11, "bold"),
    "title": ("Helvetica", 13, "bold"),
    "small": ("Helvetica", 9),
    "mono": ("Courier", 10),
}

SPACING: dict[str, int] = {"pad": 8, "pad_sm": 4, "pad_lg": 12}

WINDOW_TITLE = "AI Toolbox — CINEHAUS"
WINDOW_SIZE = "1260x780"
WINDOW_MIN = (1000, 640)

# Studio dark neutral surfaces for text/canvas widgets (tk, not ttk)
PREVIEW_BG = "#0B0D13"


def apply_theme(root: Any) -> None:
    """Apply the dark cinema palette to a tkinter root and ttk styles."""
    from tkinter import ttk

    style = ttk.Style(root)
    for candidate in ("clam", "alt", "default"):
        if candidate in style.theme_names():
            style.theme_use(candidate)
            break

    root.configure(bg=COLORS["bg"])
    root.option_add("*TCombobox*Listbox.background", COLORS["surface"])
    root.option_add("*TCombobox*Listbox.foreground", COLORS["fg"])
    root.option_add("*TCombobox*Listbox.selectBackground", COLORS["border"])
    root.option_add("*TCombobox*Listbox.selectForeground", COLORS["fg"])

    style.configure(
        ".",
        background=COLORS["bg"],
        foreground=COLORS["fg"],
        font=FONTS["base"],
    )
    style.configure("TFrame", background=COLORS["bg"])
    style.configure("Card.TFrame", background=COLORS["surface"])
    style.configure("TLabel", background=COLORS["bg"], foreground=COLORS["fg"])
    style.configure("Muted.TLabel", foreground=COLORS["fg_muted"])
    style.configure("Title.TLabel", font=FONTS["title"], foreground=COLORS["fg"])
    style.configure("Header.TLabel", font=FONTS["heading"], foreground=COLORS["fg"])
    style.configure("CardTitle.TLabel", background=COLORS["surface"],
                    foreground=COLORS["fg_muted"], font=FONTS["small"])
    style.configure("Status.TLabel", foreground=COLORS["fg_muted"])
    style.configure(
        "TLabelframe", background=COLORS["bg"], bordercolor=COLORS["border"]
    )
    style.configure(
        "TLabelframe.Label",
        background=COLORS["bg"],
        foreground=COLORS["fg_muted"],
    )
    style.configure("TNotebook", background=COLORS["bg"], borderwidth=0)
    style.configure(
        "TNotebook.Tab",
        background=COLORS["surface"],
        foreground=COLORS["fg_muted"],
        padding=(12, 6),
    )
    style.map(
        "TNotebook.Tab",
        background=[("selected", COLORS["surface_alt"])],
        foreground=[("selected", COLORS["fg"])],
    )
    style.configure(
        "TButton",
        background=COLORS["surface_alt"],
        foreground=COLORS["fg"],
        padding=(10, 4),
    )
    style.map(
        "TButton",
        background=[("active", COLORS["border"]), ("disabled", COLORS["surface"])],
        foreground=[("disabled", COLORS["fg_muted"])],
    )
    style.configure(
        "Accent.TButton", background=COLORS["accent"], foreground="#FFFFFF"
    )
    style.map(
        "Accent.TButton",
        background=[
            ("active", COLORS["accent_hover"]),
            ("disabled", COLORS["surface"]),
        ],
    )
    style.configure(
        "TEntry",
        fieldbackground=COLORS["surface"],
        foreground=COLORS["fg"],
        insertcolor=COLORS["fg"],
        bordercolor=COLORS["border"],
    )
    style.configure(
        "TCombobox",
        fieldbackground=COLORS["surface"],
        background=COLORS["surface_alt"],
        foreground=COLORS["fg"],
        arrowcolor=COLORS["fg"],
    )
    style.configure(
        "TSpinbox",
        fieldbackground=COLORS["surface"],
        foreground=COLORS["fg"],
        arrowcolor=COLORS["fg"],
    )
    style.configure("TCheckbutton", background=COLORS["bg"], foreground=COLORS["fg"])
    style.configure("TRadiobutton", background=COLORS["bg"], foreground=COLORS["fg"])
    style.configure(
        "Treeview",
        background=COLORS["surface"],
        fieldbackground=COLORS["surface"],
        foreground=COLORS["fg"],
        rowheight=24,
    )
    style.configure(
        "Treeview.Heading",
        background=COLORS["surface_alt"],
        foreground=COLORS["fg"],
    )
    style.map("Treeview", background=[("selected", COLORS["border"])])
    style.configure("TPanedwindow", background=COLORS["bg"])
    style.configure("TSeparator", background=COLORS["border"])
