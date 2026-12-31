"""CTkTabview advanced tab mixin: style/seed/format grid + parallel options.

Native dark-styled tk widgets (uniform panel) instead of CTk controls: the
first draw inside the CTkTabview is ~10x faster; all values live in the same
shared tk state vars (ensure_var), so payload/CLI behaviour is unchanged.
"""

from __future__ import annotations

import tkinter as tk
from typing import Any

import customtkinter as ctk

from .tabs_base import ASPECT_RATIOS, IMAGE_RESOLUTIONS, OUTPUT_FORMATS, ensure_var

BG = "#141A22"
FG = "#E5E7EB"
FIELD_BG = "#1B2430"
BORDER = "#3A4350"
HOVER = "#1E2733"
RED = "#C83E3B"


class AdvancedTabMixin:
    # ---------------------------------------------------- Tab 4: Advanced
    def _pair(self, parent: Any, row: int, col: int, label: str,
              widget: Any) -> None:
        pad = (0, 0) if col == 0 else (12, 0)
        tk.Label(parent, text=label, anchor="w", bg=BG, fg=FG).grid(
            row=row, column=col, sticky="w", padx=pad, pady=2)
        widget.grid(row=row, column=col + 1, sticky="ew", padx=(8, 0), pady=2)

    @staticmethod
    def _entry(parent: Any, var: Any) -> tk.Entry:
        return tk.Entry(parent, textvariable=var, bg=FIELD_BG, fg=FG,
                        insertbackground=FG, relief="flat", highlightthickness=1,
                        highlightbackground=BORDER, highlightcolor=RED)

    @staticmethod
    def _menu(parent: Any, values: list[str], var: Any) -> tk.OptionMenu:
        menu = tk.OptionMenu(parent, var, *values)
        menu.configure(bg=FIELD_BG, fg=FG, activebackground=HOVER,
                       activeforeground=FG, highlightthickness=1,
                       highlightbackground=BORDER, relief="flat", bd=0,
                       anchor="w", width=14)
        menu["menu"].configure(bg=FIELD_BG, fg=FG, activebackground=RED,
                               activeforeground="#FFFFFF")
        return menu

    @staticmethod
    def _scale(parent: Any, from_: float, to: float, var: Any,
               resolution: float = 1, command: Any = None) -> tk.Scale:
        kwargs: dict[str, Any] = {"command": command} if command else {}
        return tk.Scale(parent, from_=from_, to=to, orient="horizontal",
                        variable=var, resolution=resolution, showvalue=False,
                        bg=BG, fg=FG, troughcolor=FIELD_BG,
                        activebackground=RED, highlightthickness=0, bd=0,
                        **kwargs)

    @staticmethod
    def _check(parent: Any, row: int, text: str, var: Any) -> None:
        tk.Checkbutton(parent, text=text, variable=var, bg=BG, fg=FG,
                       selectcolor=HOVER, activebackground=BG,
                       activeforeground=FG, highlightthickness=0, bd=0,
                       anchor="w").grid(row=row, column=0, columnspan=4,
                                        sticky="w", pady=(4, 0))

    def _build_advanced(self) -> None:
        tab = self.tv.tab("Advanced")
        tab.grid_columnconfigure(0, weight=1)
        tab.grid_rowconfigure(0, weight=1)
        scroll = ctk.CTkScrollableFrame(tab, height=140, fg_color=BG)
        scroll.grid(row=0, column=0, sticky="nsew")
        for col in (1, 3):
            scroll.grid_columnconfigure(col, weight=1)
        row = 0
        tk.Label(scroll, text="Style / system prompt", anchor="w", bg=BG,
                 fg=FG).grid(row=row, column=0, sticky="w", pady=2)
        style_box = tk.Text(scroll, height=2, bg=FIELD_BG, fg=FG,
                            insertbackground=FG, relief="flat",
                            highlightthickness=1, highlightbackground=BORDER,
                            highlightcolor=RED, wrap="word")
        style_box.grid(row=row, column=1, columnspan=3, sticky="ew",
                       padx=(8, 0), pady=2)
        self.style_box = style_box
        row += 1
        self._pair(scroll, row, 0, "Negative prompt",
                   self._entry(scroll, ensure_var(self.state, "v_negative")))
        tk.Label(scroll, text="Temperature", anchor="w", bg=BG, fg=FG).grid(
            row=row, column=2, sticky="w")
        self._scale(
            scroll, 0, 2, ensure_var(self.state, "v_temp", "dbl", 0.7), 0.1,
            lambda _v: self._notify_change()
        ).grid(row=row, column=3, sticky="ew", padx=(8, 0))
        row += 1
        seed_box = tk.Frame(scroll, bg=BG)
        seed_box.grid(row=row, column=1, sticky="ew", padx=(8, 0))
        seed_box.grid_columnconfigure(0, weight=1)
        tk.Label(scroll, text="Seed", anchor="w", bg=BG, fg=FG).grid(
            row=row, column=0, sticky="w")
        self._entry(seed_box, ensure_var(self.state, "v_seed")).grid(
            row=0, column=0, sticky="ew")
        tk.Button(seed_box, text="Random", bg=FIELD_BG, fg=FG,
                  activebackground=HOVER, activeforeground=FG,
                  relief="flat", highlightthickness=0,
                  command=self._random_seed).grid(row=0, column=1, padx=(6, 0))
        self._menu(scroll, ["1", "2", "3", "4"],
                   ensure_var(self.state, "v_variants", default="1")
                   ).grid(row=row, column=3, sticky="ew", padx=(8, 0))
        tk.Label(scroll, text="Batch count", anchor="w", bg=BG, fg=FG).grid(
            row=row, column=2, sticky="w")
        row += 1
        self._pair(scroll, row, 0, "Aspect ratio",
                   self._menu(scroll, ASPECT_RATIOS, ensure_var(
                       self.state, "v_aspect_ratio", default="2:3")))
        self._pair(scroll, row, 2, "Resolution",
                   self._menu(scroll, IMAGE_RESOLUTIONS, ensure_var(
                       self.state, "v_resolution", default="2K")))
        row += 1
        self._pair(scroll, row, 0, "Width",
                   self._entry(scroll, ensure_var(self.state, "v_width")))
        self._pair(scroll, row, 2, "Height",
                   self._entry(scroll, ensure_var(self.state, "v_height")))
        row += 1
        self._pair(scroll, row, 0, "Output format",
                   self._menu(scroll, OUTPUT_FORMATS, ensure_var(
                       self.state, "v_output_format", default="png")))
        tk.Label(scroll, text="Compression", anchor="w", bg=BG, fg=FG).grid(
            row=row, column=2, sticky="w")
        self._scale(scroll, 0, 100, ensure_var(self.state, "v_compression",
                                               "dbl", 80)).grid(
            row=row, column=3, sticky="ew", padx=(8, 0))
        row += 1
        self._pair(scroll, row, 0, "Steps",
                   self._entry(scroll, ensure_var(self.state, "v_steps",
                                                  default="28")))
        self._pair(scroll, row, 2, "CFG / guidance",
                   self._entry(scroll, ensure_var(self.state, "v_cfg",
                                                  default="3.5")))
        row += 1
        self._pair(scroll, row, 0, "Sampler",
                   self._entry(scroll, ensure_var(self.state, "v_sampler",
                                                  default="euler")))
        self._pair(scroll, row, 2, "Extra JSON",
                   self._entry(scroll, ensure_var(self.state, "v_extra_json")))
        row += 1
        self._check(scroll, row,
                    "Parallel: Media-Types / Presets / Output-Formats mischen",
                    ensure_var(self.state, "v_parallel_mix", "bool", False))
        row += 1
        self._check(scroll, row, "Als strukturierten AI Agent ausführen",
                    ensure_var(self.state, "v_parallel_agent", "bool", False))
        self._adv_scroll = scroll
        self._adv_row = row

    def _random_seed(self) -> None:
        import random
        ensure_var(self.state, "v_seed").set(str(random.randint(1, 2_147_483_647)))
