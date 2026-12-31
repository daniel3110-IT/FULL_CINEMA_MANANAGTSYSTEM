"""Live Media Preview panel — images, video/audio metadata + playback.

Right-hand column of the main window. Images render immediately scaled to
fit the canvas (Pillow, fallback plain PhotoImage). Video shows metadata and
a play trigger via the system player; audio/sound shows a waveform preview
for WAV files (stdlib ``wave``) plus play/open actions.
"""

from __future__ import annotations

import os
import subprocess
import sys
import wave
from pathlib import Path
from tkinter import ttk
from typing import Any

try:
    from PIL import Image, ImageTk  # type: ignore
except Exception:  # pragma: no cover - Pillow optional
    Image = None  # type: ignore
    ImageTk = None  # type: ignore

import tkinter as tk

from ..theme import COLORS, PREVIEW_BG, SPACING


def open_with_system(path: Path) -> None:
    """Open a file/folder with the platform default application."""
    try:
        if sys.platform == "win32":
            os.startfile(str(path))  # type: ignore[attr-defined]
        elif sys.platform == "darwin":
            subprocess.Popen(["open", str(path)])
        else:
            subprocess.Popen(["xdg-open", str(path)])
    except Exception:
        pass


def _human_size(num_bytes: int) -> str:
    value = float(num_bytes)
    for unit in ("B", "KB", "MB", "GB"):
        if value < 1024 or unit == "GB":
            return f"{value:.1f} {unit}" if unit != "B" else f"{int(value)} B"
        value /= 1024
    return f"{value:.1f} GB"


class PreviewPanel(ttk.Frame):
    """Split-pane media preview with metadata and playback/open controls."""

    def __init__(self, parent: Any) -> None:
        super().__init__(parent, padding=(SPACING["pad"], SPACING["pad"]))
        self._media_type = ""
        self._files: list[str] = []
        self._current: Path | None = None
        self._image: Any = None
        self._photo: Any = None

        ttk.Label(self, text="Live Preview", style="Header.TLabel").pack(anchor="w")
        self.canvas = tk.Canvas(self, bg=PREVIEW_BG, highlightthickness=0,
                                height=420)
        self.canvas.pack(fill="both", expand=True,
                         pady=(SPACING["pad_sm"], SPACING["pad_sm"]))
        self.canvas.bind("<Configure>", self._on_resize)
        self._placeholder = self.canvas.create_text(
            10, 10, anchor="nw", fill=COLORS["fg_muted"],
            text="Generated media will appear here.")

        meta_row = ttk.Frame(self)
        meta_row.pack(fill="x")
        self.meta_label = ttk.Label(meta_row, text="", style="Muted.TLabel")
        self.meta_label.pack(side="left", fill="x", expand=True)

        btn_row = ttk.Frame(self)
        btn_row.pack(fill="x", pady=(SPACING["pad_sm"], 0))
        self.play_btn = ttk.Button(btn_row, text="Play", command=self._play,
                                   state="disabled", width=10)
        self.play_btn.pack(side="left")
        self.viewer_btn = ttk.Button(btn_row, text="Open in Viewer",
                                     command=self._open_viewer, state="disabled")
        self.viewer_btn.pack(side="left", padx=(SPACING["pad_sm"], 0))
        self.folder_btn = ttk.Button(btn_row, text="Open Folder",
                                     command=self._open_folder, state="disabled")
        self.folder_btn.pack(side="left", padx=(SPACING["pad_sm"], 0))

    # --- public API ---------------------------------------------------------
    def files(self) -> list[str]:
        """Files of the current result (Tools → Publish to Cinema default)."""
        return list(self._files)

    def show_result(self, files: list[str], media_type: str) -> None:
        """Render the generation result (first file of the batch)."""
        self._files = [f for f in files if Path(f).is_file()]
        self._media_type = media_type
        if not self._files:
            self.meta_label.configure(text="No files returned by the provider.")
            return
        self._current = Path(self._files[0])
        if media_type == "image" and self._current.suffix.lower() in (
            ".png", ".jpg", ".jpeg", ".webp", ".bmp", ".gif",
        ):
            self._show_image(self._current)
        elif media_type == "video":
            self._show_video(self._current)
        else:
            self._show_audio(self._current)
        self._enable_actions(play=media_type in ("video", "audio", "sound"))

    def show_idle(self) -> None:
        """Reset to the empty placeholder."""
        self.canvas.delete("all")
        self._image = None
        self._photo = None
        self._placeholder = self.canvas.create_text(
            10, 10, anchor="nw", fill=COLORS["fg_muted"],
            text="Generated media will appear here.")
        self.meta_label.configure(text="")

    # --- image rendering ------------------------------------------------------
    def _show_image(self, path: Path) -> None:
        try:
            size = path.stat().st_size
            if Image is not None:
                self._image = Image.open(path)
                self._image.load()
                w, h = self._image.size
                self.meta_label.configure(
                    text=f"{path.name} · {w}×{h} · {_human_size(size)}")
            else:
                self._image = None
                self.meta_label.configure(text=f"{path.name} · {_human_size(size)}")
            self._render_image()
        except Exception as exc:
            self.meta_label.configure(text=f"Cannot preview image: {exc}")

    def _render_image(self) -> None:
        self.canvas.delete("all")
        if self._current is None:
            return
        cw = max(60, self.canvas.winfo_width())
        ch = max(60, self.canvas.winfo_height())
        try:
            if self._image is not None and ImageTk is not None:
                img = self._image.copy()
                img.thumbnail((cw - 16, ch - 16))
                self._photo = ImageTk.PhotoImage(img)
            else:
                self._photo = tk.PhotoImage(file=str(self._current))
                factor = max(1, -(-self._photo.width() // max(1, cw - 16)))
                if factor > 1:
                    self._photo = self._photo.subsample(factor, factor)
            self.canvas.create_image(cw // 2, ch // 2, image=self._photo)
        except Exception as exc:
            self.canvas.create_text(10, 10, anchor="nw", fill=COLORS["error"],
                                    text=f"Preview error: {exc}")

    def _on_resize(self, _event: Any) -> None:
        if self._image is not None:
            self._render_image()

    # --- video / audio ---------------------------------------------------------
    def _show_video(self, path: Path) -> None:
        self.canvas.delete("all")
        self._image = None
        size = _human_size(path.stat().st_size)
        self.meta_label.configure(text=f"{path.name} · {size} · press Play to open")
        cw = max(60, self.canvas.winfo_width())
        ch = max(60, self.canvas.winfo_height())
        self.canvas.create_text(
            cw // 2, ch // 2, fill=COLORS["fg"], font=("Helvetica", 22),
            text=f"▶  {path.stem}")

    def _show_audio(self, path: Path) -> None:
        self.canvas.delete("all")
        self._image = None
        size = _human_size(path.stat().st_size)
        if path.suffix.lower() == ".wav":
            info = self._draw_waveform(path)
            self.meta_label.configure(text=f"{path.name} · {info} · {size}")
        else:
            self.meta_label.configure(text=f"{path.name} · {size} · press Play to open")
            cw = max(60, self.canvas.winfo_width())
            ch = max(60, self.canvas.winfo_height())
            self.canvas.create_text(cw // 2, ch // 2, fill=COLORS["fg"],
                                    font=("Helvetica", 22), text=f"♪  {path.stem}")

    def _draw_waveform(self, path: Path) -> str:
        """Draw a simple WAV waveform with the stdlib wave module."""
        try:
            with wave.open(str(path), "rb") as wav:
                channels = wav.getnchannels()
                rate = wav.getframerate()
                frames = wav.getnframes()
                sample_w = wav.getsampwidth()
                duration = frames / float(rate) if rate else 0.0
                raw = wav.readframes(frames)
            cw = max(120, self.canvas.winfo_width())
            ch = max(80, self.canvas.winfo_height())
            step = max(1, len(raw) // max(1, cw - 16) // max(1, sample_w))
            bars = min(cw - 16, 400)
            mid = ch // 2
            for i in range(bars):
                start = i * step * max(1, sample_w)
                chunk = raw[start:start + step * max(1, sample_w)]
                if not chunk:
                    break
                if sample_w == 2:
                    vals = [int.from_bytes(chunk[j:j + 2], "little", signed=True)
                            for j in range(0, len(chunk) - 1, 2)]
                    peak = max((abs(v) for v in vals), default=0) / 32768.0
                else:
                    peak = max((abs(b - 128) for b in chunk), default=0) / 128.0
                y = max(2, int(peak * (ch // 2 - 6)))
                x = 8 + i
                self.canvas.create_line(x, mid - y, x, mid + y,
                                        fill=COLORS["accent"])
            return f"{duration:.1f}s · {rate} Hz · {channels} ch"
        except Exception as exc:
            return f"waveform unavailable ({exc})"

    # --- actions ---------------------------------------------------------------
    def _enable_actions(self, *, play: bool) -> None:
        state = "normal" if self._current else "disabled"
        self.viewer_btn.configure(state=state)
        self.folder_btn.configure(state=state)
        self.play_btn.configure(
            state="normal" if play and self._current else "disabled")

    def _play(self) -> None:
        if self._current:
            open_with_system(self._current)

    def _open_viewer(self) -> None:
        if self._current:
            open_with_system(self._current)

    def _open_folder(self) -> None:
        if self._current:
            open_with_system(self._current.parent)
