"""Header: environment switcher, presets, bulk actions, tools menu."""
from __future__ import annotations

import tkinter as tk

import customtkinter as ctk

from core import theme
from core.state_model import PRESET_LABELS


class TopBar(ctk.CTkFrame):
    """Two-row top bar (row 1: env + settings + badge, row 2: actions)."""

    def __init__(self, parent, app):
        super().__init__(parent, fg_color=theme.SUBTLE_BG, corner_radius=0)
        self.app = app
        self._build_row1()
        self._build_row2()

    def _build_row1(self) -> None:
        row = ctk.CTkFrame(self, fg_color="transparent")
        row.pack(fill="x", padx=12, pady=(8, 2))
        ctk.CTkLabel(
            row,
            text="CINEHAUS · ContainerControl",
            font=ctk.CTkFont(size=21, weight="bold"),
            text_color=theme.TEXT_MAIN,
        ).pack(side="left")
        self.profile_menu = ctk.CTkOptionMenu(
            row,
            width=220,
            values=self.app.profiles.names() or ["Local Dev"],
            command=self.app.switch_profile,
            fg_color=theme.BTN_GLOBAL,
            button_color=theme.ROW_BG,
        )
        self.profile_menu.pack(side="left", padx=(12, 6))
        ctk.CTkButton(
            row,
            text="Settings",
            width=80,
            fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG,
            command=self.app.open_profile_dialog,
        ).pack(side="left")
        self.badge = ctk.CTkLabel(row, text="connecting …", text_color=theme.TEXT_DIM)
        self.badge.pack(side="left", padx=10)
        ctk.CTkButton(
            row, text="Help", width=60, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.app.open_help,
        ).pack(side="right")
        ctk.CTkButton(
            row, text="Info", width=60, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.app.open_info,
        ).pack(side="right", padx=4)

    def _build_row2(self) -> None:
        row = ctk.CTkFrame(self, fg_color="transparent")
        row.pack(fill="x", padx=12, pady=(2, 8))
        self.preset_buttons: dict[str, ctk.CTkButton] = {}
        for key, label in PRESET_LABELS:
            btn = ctk.CTkButton(
                row, text=label, width=100,
                command=lambda k=key: self.app.apply_preset(k),
            )
            btn.pack(side="left", padx=(0, 4))
            self.preset_buttons[key] = btn
        self.busy_buttons: list[ctk.CTkButton] = []
        specs = [
            ("Start Stack", theme.BTN_START, self.app.start_stack, True),
            ("Stop All", theme.BTN_GLOBAL, self.app.request_stop_all, False),
            ("Restart Selected", theme.BTN_RESTART, self.app.restart_selected, True),
        ]
        for text, color, callback, busy_guarded in specs:
            btn = ctk.CTkButton(
                row, text=text, fg_color=color, text_color="#ffffff",
                hover_color=theme.ROW_BG, command=callback,
            )
            btn.pack(side="left", padx=(4, 0))
            if busy_guarded:
                self.busy_buttons.append(btn)
        ctk.CTkButton(
            row, text="Refresh", width=80, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.app.request_refresh,
        ).pack(side="left", padx=(8, 0))
        self.tools_btn = ctk.CTkButton(
            row, text="Tools & Simulators ▾", width=160, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self._open_tools_menu,
        )
        self.tools_btn.pack(side="right")

    def _open_tools_menu(self) -> None:
        menu = tk.Menu(self, tearoff=0)
        entries = [
            ("Scenarios …", self.app.open_scenarios),
            ("Seeds …", self.app.open_seeds),
            ("Quick Launch …", self.app.open_quicklaunch),
            ("Connection Tests", self.app.run_connection_tests),
            ("IAM Sync", self.app.run_iam_sync),
            ("POS Simulation (Bar / Karte) …", self.app.open_pos),
            ("LDAP-SSO-Bridge …", self.app.open_sso),
            # Rev. 112: start/stop all 10 simulation bundles (max 10 events/cycle).
            ("Start all Sim Bundles", self.app.start_all_bundles),
            ("Stop all Sim Bundles", self.app.stop_all_bundles),
        ]
        for label, callback in entries:
            menu.add_command(label=label, command=callback)
        try:
            menu.tk_popup(
                self.tools_btn.winfo_rootx(),
                self.tools_btn.winfo_rooty() + self.tools_btn.winfo_height(),
            )
        finally:
            menu.grab_release()

    def refresh(self) -> None:
        """Sync badge, preset highlight, busy state and profile list."""
        snapshot = self.app.snapshot
        # Rev. 112: skip redundant Tk updates when nothing relevant changed.
        sig = (
            snapshot.error, snapshot.running, snapshot.polled_at != 0,
            self.app.busy, self.app.profiles.active,
        )
        if getattr(self, "_last_sig", None) == sig:
            return
        self._last_sig = sig
        if snapshot.error:
            self.badge.configure(
                text=f"offline — {snapshot.error[:70]}", text_color=theme.OVER_RED
            )
        else:
            total = len(self.app.registry.services)
            self.badge.configure(
                text=(
                    f"connected · {snapshot.running}/{total} running · "
                    f"{self.app.profiles.active}"
                ),
                text_color=theme.OK_GREEN,
            )
        current = self.app.model.current_preset(self.app.registry)
        for key, btn in self.preset_buttons.items():
            if key == current:
                btn.configure(fg_color=theme.ACCENT, text_color=theme.WINDOW_BG)
            else:
                btn.configure(fg_color=theme.BTN_GLOBAL, text_color=theme.TEXT_MAIN)
        state = "disabled" if self.app.busy else "normal"
        for btn in self.busy_buttons:
            btn.configure(state=state)
        names = self.app.profiles.names()
        if list(self.profile_menu.cget("values")) != names:
            self.profile_menu.configure(values=names)
        if self.profile_menu.get() != self.app.profiles.active:
            self.profile_menu.set(self.app.profiles.active)
