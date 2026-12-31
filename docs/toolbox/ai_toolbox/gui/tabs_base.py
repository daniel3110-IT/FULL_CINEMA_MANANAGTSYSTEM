"""Shared constants and tk-variable helpers for the CTkTabview tabs."""

from __future__ import annotations

from pathlib import Path
from tkinter import BooleanVar, DoubleVar, StringVar
from typing import Any

OUTPUT_DIR = Path(__file__).resolve().parents[1] / "output"
SLOTS_PATH = OUTPUT_DIR / "model_slots.json"

MEDIA_LABELS = ["Image", "Image-Edit", "Video", "Video-Edit", "Voice",
                "Sound/SFX", "Music"]
MEDIA_LABEL_TO_TYPE = {"Image": "image", "Image-Edit": "image-edit",
                       "Video": "video", "Video-Edit": "video-edit",
                       "Voice": "audio", "Sound/SFX": "sound", "Music": "music"}
ASSET_TYPES = ["Poster", "Display Landscape", "Display Portrait", "Trailer",
               "Social Reel"]
ASPECT_RATIOS = ["2:3", "3:2", "16:9", "9:16", "21:9", "1:1"]
IMAGE_RESOLUTIONS = ["1K", "2K", "4K"]
VIDEO_RESOLUTIONS = ["480p", "720p", "1080p"]
OUTPUT_FORMATS = ["png", "webp", "jpeg"]
CAPABILITY_CHIPS = ["Bild-Gen", "Bild-Bearb.", "Ref. Bild", "Video-Gen",
                    "Ref. Video", "Stimme-Gen", "Sound-Gen", "Musik-Gen", "Text"]
MAX_REFS = 10


def ensure_var(state: dict[str, Any], key: str, kind: str = "str",
               default: Any = "") -> Any:
    """Create-or-return a tk variable stored in the shared UI state dict."""
    if key not in state:
        cls = {"str": StringVar, "bool": BooleanVar, "dbl": DoubleVar}[kind]
        state[key] = cls(value=default)
    return state[key]


def _label(parent: Any, text: str) -> Any:
    import customtkinter as ctk
    return ctk.CTkLabel(parent, text=text, anchor="w")


# ---------------------------------------------------- fast tk widget kit
# CTk widgets cost ~80-170 ms each on their first draw inside the CTkTabview;
# native dark-styled tk widgets draw instantly (same palette as the listboxes).
BG = "#141A22"
FG = "#E5E7EB"
MUTED = "#8A94A6"
FIELD_BG = "#1B2430"
BORDER = "#3A4350"
HOVER = "#1E2733"
RED = "#C83E3B"


def _tk_label(parent: Any, text: str = "", *, fg: str = FG) -> Any:
    import tkinter as tk
    return tk.Label(parent, text=text, anchor="w", bg=BG, fg=fg)


def _tk_frame(parent: Any) -> Any:
    import tkinter as tk
    return tk.Frame(parent, bg=BG)


def _tk_button(parent: Any, text: str, command: Any) -> Any:
    import tkinter as tk
    return tk.Button(parent, text=text, command=command, bg=FIELD_BG, fg=FG,
                     activebackground=HOVER, activeforeground=FG,
                     relief="flat", highlightthickness=0)


def _tk_check(parent: Any, text: str, var: Any) -> Any:
    import tkinter as tk
    return tk.Checkbutton(parent, text=text, variable=var, bg=BG, fg=FG,
                          selectcolor=HOVER, activebackground=BG,
                          activeforeground=FG, highlightthickness=0, bd=0,
                          anchor="w")


def _tk_menu(parent: Any, values: list[str], var: Any,
             on_change: Any = None) -> Any:
    import tkinter as tk
    menu = tk.OptionMenu(parent, var, *values)
    menu.configure(bg=FIELD_BG, fg=FG, activebackground=HOVER,
                   activeforeground=FG, highlightthickness=1,
                   highlightbackground=BORDER, relief="flat", bd=0,
                   anchor="w", width=14)
    menu["menu"].configure(bg=FIELD_BG, fg=FG, activebackground=RED,
                           activeforeground="#FFFFFF")
    if callable(on_change):
        var.trace_add("write", lambda *_a: on_change())
    return menu


def _tk_scale(parent: Any, from_: float, to: float, var: Any,
              command: Any = None, resolution: float = 1) -> Any:
    import tkinter as tk
    kwargs: dict[str, Any] = {"command": command} if command else {}
    return tk.Scale(parent, from_=from_, to=to, orient="horizontal",
                    variable=var, resolution=resolution, showvalue=False,
                    bg=BG, fg=FG, troughcolor=FIELD_BG,
                    activebackground=RED, highlightthickness=0, bd=0,
                    **kwargs)
