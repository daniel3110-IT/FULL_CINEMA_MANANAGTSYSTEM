"""Dockable live preview panel: docked column / CTkToplevel popup / hidden."""

from __future__ import annotations

import subprocess
import sys
from pathlib import Path
from typing import Any, Callable

import customtkinter as ctk
from PIL import Image

from ..media_utils import import_to_cinema_pool
from .image_photo import pil_to_photo

VIDEO_EXT = (".mp4", ".mov", ".webm", ".mkv")


def _open_path(path: Path, reveal: bool = False) -> None:
    """Open a file/folder with the OS default handler (best effort)."""
    if not path.exists():
        return
    target = str(path.parent if reveal and path.is_file() else path)
    try:
        if sys.platform.startswith("win"):
            subprocess.Popen(["explorer", target])
        elif sys.platform == "darwin":
            subprocess.Popen(["open", target])
        else:
            subprocess.Popen(["xdg-open", target])
    except OSError:
        pass


class DockablePreviewPanel(ctk.CTkFrame):
    """Shows generated images/videos with batch navigation and action buttons."""

    def __init__(self, master: Any, on_mode_change: Callable[[str], None] | None = None):
        super().__init__(master)
        self.grid_columnconfigure(0, weight=1)
        self.grid_rowconfigure(1, weight=1)
        self.files: list[str] = []
        self.index = 0
        self.callbacks: dict[str, Callable[..., Any]] = {}
        self.on_mode_change = on_mode_change
        self._photo_key: Any = None
        self._photo: Any = None
        self._last_box: Any = None
        self._render_pending = False
        self._pil: Any = None
        self._video = False
        self._popup: Any = None
        self._build()
        self._render_image()

    def _build(self) -> None:
        head = ctk.CTkFrame(self, fg_color="transparent")
        head.grid(row=0, column=0, sticky="ew", padx=10, pady=(10, 4))
        head.grid_columnconfigure(0, weight=1)
        ctk.CTkLabel(head, text="Live Preview",
                     font=ctk.CTkFont(size=15, weight="bold")
                     ).grid(row=0, column=0, sticky="w")
        ctk.CTkButton(head, text="↗ In Popup öffnen", width=132, fg_color="transparent",
                      border_width=1, command=self._toggle_popup
                      ).grid(row=0, column=1, padx=(6, 0))
        ctk.CTkButton(head, text="✕ Ausblenden", width=104, fg_color="transparent",
                      border_width=1, command=self._hide
                      ).grid(row=0, column=2, padx=(6, 0))
        self.image_label = ctk.CTkLabel(self, text="Noch keine Vorschau",
                                        fg_color="#141A22", corner_radius=8)
        self.image_label.grid(row=1, column=0, sticky="nsew", padx=10, pady=4)
        self.image_label.bind("<Configure>", self._on_configure)
        nav = ctk.CTkFrame(self, fg_color="transparent")
        nav.grid(row=2, column=0, sticky="ew", padx=10)
        nav.grid_columnconfigure(2, weight=1)
        ctk.CTkButton(nav, text="◀", width=40, fg_color="transparent", border_width=1,
                      command=lambda: self._step(-1)).grid(row=0, column=0)
        ctk.CTkButton(nav, text="▶", width=40, fg_color="transparent", border_width=1,
                      command=lambda: self._step(1)).grid(row=0, column=1, padx=(4, 0))
        self.counter = ctk.CTkLabel(nav, text="0 / 0",
                                    text_color=("gray40", "gray60"))
        self.counter.grid(row=0, column=2)
        actions = ctk.CTkFrame(self, fg_color="transparent")
        actions.grid(row=3, column=0, sticky="ew", padx=10, pady=(6, 10))
        for col in range(3):
            actions.grid_columnconfigure(col, weight=1)
        ctk.CTkButton(actions, text="Play", height=28, command=self._open_file
                      ).grid(row=0, column=0, sticky="ew", padx=(0, 4))
        ctk.CTkButton(actions, text="Open in Viewer", height=28,
                      command=self._open_file
                      ).grid(row=0, column=1, sticky="ew", padx=4)
        ctk.CTkButton(actions, text="Open Folder", height=28, command=self._open_folder
                      ).grid(row=0, column=2, sticky="ew", padx=(4, 0))
        ctk.CTkButton(actions, text="Als Ref #1 nutzen", height=28,
                      fg_color="transparent", border_width=1,
                      command=self._use_as_ref
                      ).grid(row=1, column=0, columnspan=2, sticky="ew", pady=(6, 0))
        ctk.CTkButton(actions, text="In Media Pool importieren", height=28,
                      fg_color="transparent", border_width=1,
                      command=self._import_pool
                      ).grid(row=1, column=2, sticky="ew", padx=(4, 0), pady=(6, 0))

    # ---------------------------------------------------------------- state
    def set_files(self, files: list[str]) -> None:
        self.files = [str(f) for f in (files or [])]
        self.index = 0
        self._load_current()

    def show_image(self, path: str | Path) -> None:
        self.set_files([str(path)])

    def current(self) -> str | None:
        if not self.files:
            return None
        self.index = max(0, min(len(self.files) - 1, self.index))
        return self.files[self.index]

    def _load_current(self) -> None:
        current = self.current()
        self._pil = None
        self._video = False
        if current:
            path = Path(current)
            if path.suffix.lower() in VIDEO_EXT:
                self._video = True
            elif path.is_file():
                try:
                    self._pil = Image.open(str(path)).convert("RGB")
                except OSError:
                    self._pil = None
        self.counter.configure(
            text=f"{self.index + 1} / {len(self.files)}" if self.files else "0 / 0")
        self._photo = None
        self._photo_key = None
        self._last_box = None
        self._render_image()
        self._render_popup()

    def _step(self, delta: int) -> None:
        if len(self.files) < 2:
            return
        self.index = (self.index + delta) % len(self.files)
        self._load_current()

    # -------------------------------------------------------------- actions
    def _open_file(self) -> None:
        current = self.current()
        if current:
            _open_path(Path(current))

    def _open_folder(self) -> None:
        current = self.current()
        if current:
            _open_path(Path(current), reveal=True)

    def _use_as_ref(self) -> None:
        current = self.current()
        callback = self.callbacks.get("use_ref")
        if current and callable(callback):
            callback(current)

    def _import_pool(self) -> None:
        current = self.current()
        if not current:
            return
        category = "trailer" if self._video else "poster"
        try:
            dst = import_to_cinema_pool(Path(current), category)
        except OSError:
            return
        callback = self.callbacks.get("imported")
        if callable(callback):
            callback(str(dst))

    # -------------------------------------------------------------- render
    def _on_configure(self, _event: Any) -> None:
        if self._render_pending:
            return
        self._render_pending = True
        self.after_idle(self._render_image)

    def _render_image(self) -> None:
        self._render_pending = False
        self._render_into(self.image_label)

    def _render_into(self, label: Any) -> None:
        if label is None or not label.winfo_exists():
            return
        if label is getattr(self, "image_label", None):
            box = (label.winfo_width(), label.winfo_height())
            if box == self._last_box:
                return
            self._last_box = box
        current = self.current()
        if self._video:
            label.configure(image=None,
                            text=f"▶ Video: {Path(current).name}\n"
                                 "(Play öffnet den Player)")
            return
        if self._pil is None:
            label.configure(image=None, text="Noch keine Vorschau")
            return
        avail_w = max(160, label.winfo_width() - 16)
        avail_h = max(120, label.winfo_height() - 16)
        img_w, img_h = self._pil.size
        ratio = min(avail_w / img_w, avail_h / img_h)
        size = (max(1, int(img_w * ratio)), max(1, int(img_h * ratio)))
        key = (id(self._pil), size)
        if self._photo_key == key and self._photo is not None:
            photo = self._photo
        else:
            photo = pil_to_photo(self._pil, size)
            self._photo = photo
            self._photo_key = key
        label._preview_photo = photo  # keep the PhotoImage reference alive
        label.configure(image=photo, text="")

    def _render_popup(self) -> None:
        if self._popup is not None and self._popup.winfo_exists():
            self._render_into(self._popup.image_label)

    # --------------------------------------------------------------- popup
    def _toggle_popup(self) -> None:
        if self._popup is not None and self._popup.winfo_exists():
            self.dock_back()
        else:
            self._open_popup()

    def _open_popup(self) -> None:
        popup = ctk.CTkToplevel(self)
        popup.title("Live Preview — CINEHAUS AI Studio")
        popup.geometry("900x750")
        popup.minsize(520, 420)
        popup.grid_columnconfigure(0, weight=1)
        popup.grid_rowconfigure(1, weight=1)
        head = ctk.CTkFrame(popup, fg_color="transparent")
        head.grid(row=0, column=0, sticky="ew", padx=10, pady=(10, 4))
        head.grid_columnconfigure(0, weight=1)
        ctk.CTkLabel(head, text="Live Preview — Popup",
                     font=ctk.CTkFont(size=15, weight="bold")
                     ).grid(row=0, column=0, sticky="w")
        ctk.CTkButton(head, text="↙ Wieder andocken", width=150,
                      command=self.dock_back).grid(row=0, column=1)
        popup.image_label = ctk.CTkLabel(popup, text="Noch keine Vorschau",
                                         fg_color="#141A22", corner_radius=8)
        popup.image_label.grid(row=1, column=0, sticky="nsew", padx=10, pady=4)
        popup.image_label.bind("<Configure>", lambda _e: self._render_popup())
        nav = ctk.CTkFrame(popup, fg_color="transparent")
        nav.grid(row=2, column=0, sticky="ew", padx=10, pady=(0, 10))
        nav.grid_columnconfigure(1, weight=1)
        ctk.CTkButton(nav, text="◀", width=40,
                      command=lambda: self._step(-1)).grid(row=0, column=0)
        ctk.CTkButton(nav, text="▶", width=40,
                      command=lambda: self._step(1)).grid(row=0, column=2, padx=(4, 0))
        popup.protocol("WM_DELETE_WINDOW", self.dock_back)
        self._popup = popup
        self._render_popup()
        if callable(self.on_mode_change):
            self.on_mode_change("popup")

    def dock_back(self, notify: bool = True) -> None:
        popup, self._popup = self._popup, None
        if popup is not None and popup.winfo_exists():
            popup.destroy()
        self._render_image()
        if notify and callable(self.on_mode_change):
            self.on_mode_change("docked")

    def _hide(self) -> None:
        if callable(self.on_mode_change):
            self.on_mode_change("hidden")
