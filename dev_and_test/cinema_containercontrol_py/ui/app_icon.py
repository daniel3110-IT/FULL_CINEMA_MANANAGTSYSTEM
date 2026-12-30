"""Desktop icon + WM_CLASS helpers for the Cinema ContainerControl window.

Loads the generated CINEHAUS mascot icon set
(``assets/icons/cinema-container-control-*.png``) as multi-resolution
PhotoImages and applies them via ``wm_iconphoto(True, ...)``. The window is
created with ``className="cinema-container-control"`` so the X11/Wayland
WM_CLASS never defaults to "Tk" and the Ubuntu dock shows the exact app name
and the custom mascot icon on hover.
"""
from __future__ import annotations

from pathlib import Path
from typing import Any

from core import paths

ICON_SIZES = (16, 32, 48, 64, 128, 256)
ICON_STEM = "cinema-container-control"
APP_ID = "cinema-container-control"


def icon_paths(stem: str = ICON_STEM) -> list[Path]:
    """Return existing PNG icon files for ``stem`` (largest first)."""
    base = paths.icons_dir()
    found: list[Path] = []
    for size in sorted(ICON_SIZES, reverse=True):
        candidate = base / f"{stem}-{size}.png"
        if candidate.is_file():
            found.append(candidate)
    return found


def load_icon_images(stem: str = ICON_STEM) -> list[Any]:
    """Load icon PNGs as PhotoImage objects (PIL first, tk fallback)."""
    images: list[Any] = []
    files = icon_paths(stem)
    if not files:
        return images
    try:
        from PIL import Image, ImageTk  # type: ignore

        for path in files:
            try:
                with Image.open(path) as img:
                    images.append(ImageTk.PhotoImage(img.convert("RGBA")))
            except Exception:
                continue
        if images:
            return images
    except Exception:
        images = []
    import tkinter as tk

    for path in files:
        try:
            images.append(tk.PhotoImage(file=str(path)))
        except Exception:
            continue
    return images


def apply_window_icon(window: Any, stem: str = ICON_STEM) -> list[Any]:
    """Apply the multi-resolution icon set to the Tk/CTk window."""
    images = load_icon_images(stem)
    if images:
        try:
            window.wm_iconphoto(True, *images)
        except Exception:
            pass
    # Keep strong references; Tk images are garbage-collected otherwise.
    setattr(window, "_icon_refs", images)
    return images


def apply_taskbar_identity(window: Any, app_id: str = APP_ID) -> None:
    """Best-effort Linux WM_CLASS + Windows AppUserModelID hardening."""
    try:
        window.wm_class(app_id, app_id)
    except Exception:
        pass
    try:  # Windows taskbar grouping (no-op on Linux)
        import ctypes

        ctypes.windll.shell32.SetCurrentProcessExplicitAppUserModelID(app_id)  # type: ignore[attr-defined]
    except Exception:
        pass
