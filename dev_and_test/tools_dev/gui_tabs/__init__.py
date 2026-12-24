"""CINEHAUS Control Center GUI tab modules (Rev. 71).

Split per SPEC_control_gui_upgrade.md §8: scenarios, seeds, logs, quicklaunch.
Every module is import-safe headless (no Tk/customtkinter at import time);
the window builders import the toolkit lazily inside open_window(app).
"""
