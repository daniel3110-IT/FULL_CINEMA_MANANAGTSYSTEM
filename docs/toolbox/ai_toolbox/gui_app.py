"""GUI entrypoint for the CINEHAUS AI Toolbox.

Launch (recommended):
    python3 -m docs.toolbox.ai_toolbox.gui_app

Or directly from the repository root:
    python3 docs/toolbox/ai_toolbox/gui_app.py

Primary front end (Rev. 118): the CustomTkinter "CINEHAUS AI Studio"
(``gui/app_window.py``) with dockable live preview and CTkTabview layout.
When ``customtkinter`` is not installed the classic tkinter/ttk window
(``gui/main_window.py``) is used as fallback — all CLI commands keep working
unchanged. API keys live in the OS keyring; configure them via Config...
"""

from __future__ import annotations

import sys
from pathlib import Path


def _bootstrap() -> None:
    """When run as a plain script, add the repository root to sys.path."""
    if __package__ in (None, ""):
        repo_root = Path(__file__).resolve().parents[3]
        if str(repo_root) not in sys.path:
            sys.path.insert(0, str(repo_root))


def _launch_legacy() -> int:
    """Fallback: classic tkinter/ttk main window."""
    try:
        if __package__ in (None, ""):
            from docs.toolbox.ai_toolbox.gui.main_window import MainWindow
        else:
            from .gui.main_window import MainWindow
    except ImportError as exc:
        print(f"AI Toolbox GUI is not available: {exc}")
        print("On Linux install tkinter first: sudo apt install python3-tk")
        return 1
    try:
        app = MainWindow()
    except Exception as exc:  # e.g. no display available
        print(f"Cannot open the GUI window: {exc}")
        print("Headless fallback: python -m docs.toolbox.ai_toolbox config-ui")
        return 1
    app.mainloop()
    return 0


def main() -> int:
    """Open the primary CTk studio window (or the legacy fallback)."""
    _bootstrap()
    try:
        if __package__ in (None, ""):
            from docs.toolbox.ai_toolbox.gui.app_window import launch_studio
        else:
            from .gui.app_window import launch_studio
    except ImportError as exc:
        print(f"CustomTkinter Studio nicht verfügbar ({exc}).")
        print("Installieren: pip install -r docs/toolbox/requirements.txt")
        print("Fallback: klassische tkinter-Oberfläche …")
        return _launch_legacy()
    try:
        return launch_studio()
    except Exception as exc:  # e.g. no display available
        print(f"Cannot open the GUI window: {exc}")
        print("Headless fallback: python -m docs.toolbox.ai_toolbox config-ui")
        return 1


if __name__ == "__main__":
    raise SystemExit(main())

