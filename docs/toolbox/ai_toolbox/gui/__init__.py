"""CINEHAUS AI Toolbox — graphical user interface package.

Studio (CustomTkinter, Rev. 118):
    app_window    Root CTk window: toolbar, split layout, fixed Generate footer.
    tabs_controls CTkTabview tabs (Basis, Modelle, Medien-Inputs, Advanced).
    markup_canvas Interactive brush/rect/eraser canvas with RGBA overlay export.
    preview_panel Dockable live preview (docked / CTkToplevel popup / hidden).
    config_dialog API key, budget status & connection test (CTkToplevel).

Classic tkinter/ttk (fallback when customtkinter is missing):
    theme         Styling constants and ttk theme setup.
    icon_manager  Multi-resolution window icon loader (wm_iconphoto).
    worker        Cancellable background job runner with queue-based events.
    main_window   Root window assembly, menu bar, 2-column split layout.
    panels        Control, advanced options, preview, status strip, config.
"""

__all__ = ["theme", "icon_manager", "worker", "main_window", "panels",
           "app_window", "tabs_controls", "markup_canvas", "preview_panel",
           "config_dialog"]

