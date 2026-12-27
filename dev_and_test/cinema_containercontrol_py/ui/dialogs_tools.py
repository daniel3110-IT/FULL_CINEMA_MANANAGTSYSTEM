"""Tool dialogs: chaos scenarios, seeds, quick launch, POS simulation, SSO."""
from __future__ import annotations

import customtkinter as ctk

from core import scenarios, theme, tools


class ScenariosDialog(ctk.CTkToplevel):
    """15 chaos triggers grouped by category + reset."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("Chaos Scenarios")
        self.geometry("620x680")
        self.configure(fg_color=theme.CARD_BG)
        top = ctk.CTkFrame(self, fg_color="transparent")
        top.pack(fill="x", padx=12, pady=(10, 4))
        ctk.CTkLabel(
            top, text="Chaos Scenarios", font=ctk.CTkFont(size=18, weight="bold"),
            text_color=theme.TEXT_MAIN,
        ).pack(side="left")
        ctk.CTkButton(
            top, text="Reset chaos", fg_color=theme.BTN_STOP, text_color="#ffffff",
            command=self.app.fire_chaos_reset,
        ).pack(side="right")
        scroll = ctk.CTkScrollableFrame(self, fg_color=theme.CARD_BG)
        scroll.pack(fill="both", expand=True, padx=8, pady=6)
        for group, items in scenarios.scenario_groups():
            ctk.CTkLabel(
                scroll, text=group, font=ctk.CTkFont(weight="bold"),
                text_color=theme.ACCENT, anchor="w",
            ).pack(fill="x", padx=4, pady=(8, 2))
            for sc in items:
                ctk.CTkButton(
                    scroll, text=sc.name, anchor="w", fg_color=theme.ROW_BG,
                    hover_color=theme.BTN_GLOBAL,
                    command=lambda s=sc: self.app.fire_scenario(s),
                ).pack(fill="x", padx=4, pady=2)


class SeedsDialog(ctk.CTkToplevel):
    """seed_massive.php runner: target + modules + mode."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("Seeds")
        self.geometry("520x420")
        self.configure(fg_color=theme.CARD_BG)
        body = ctk.CTkFrame(self, fg_color="transparent")
        body.pack(fill="both", expand=True, padx=14, pady=12)
        ctk.CTkLabel(
            body, text="seed_massive.php", font=ctk.CTkFont(size=18, weight="bold"),
            text_color=theme.TEXT_MAIN,
        ).pack(anchor="w")
        row = ctk.CTkFrame(body, fg_color="transparent")
        row.pack(fill="x", pady=6)
        ctk.CTkLabel(row, text="Target rows", text_color=theme.TEXT_DIM).pack(side="left")
        self.target_menu = ctk.CTkOptionMenu(
            row, values=[str(t) for t in tools.SEED_TARGETS], width=100,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.target_menu.set(str(tools.SEED_TARGETS[0]))
        self.target_menu.pack(side="left", padx=6)
        self.module_vars: dict[str, ctk.BooleanVar] = {}
        for module in tools.SEED_MODULES:
            var = ctk.BooleanVar(value=True)
            self.module_vars[module] = var
            ctk.CTkCheckBox(body, text=module, variable=var).pack(anchor="w", pady=2)
        buttons = ctk.CTkFrame(body, fg_color="transparent")
        buttons.pack(fill="x", pady=(10, 0))
        ctk.CTkButton(
            buttons, text="Run", fg_color=theme.BTN_START, text_color="#ffffff",
            command=lambda: self._run("run"),
        ).pack(side="left")
        ctk.CTkButton(
            buttons, text="Dry-run", fg_color=theme.BTN_GLOBAL, hover_color=theme.ROW_BG,
            command=lambda: self._run("dry-run"),
        ).pack(side="left", padx=6)
        ctk.CTkButton(
            buttons, text="Reset", fg_color=theme.BTN_STOP, text_color="#ffffff",
            command=lambda: self._run("reset"),
        ).pack(side="left")

    def _run(self, mode: str) -> None:
        modules = [m for m, var in self.module_vars.items() if var.get()]
        target = int(self.target_menu.get())
        self.app.run_seed(mode, target, modules)


class QuickLaunchDialog(ctk.CTkToplevel):
    """Open UI and simulator endpoints in the browser."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("Quick Launch")
        self.geometry("540x660")
        self.configure(fg_color=theme.CARD_BG)
        ctk.CTkLabel(
            self, text="Quick Launch", font=ctk.CTkFont(size=18, weight="bold"),
            text_color=theme.TEXT_MAIN,
        ).pack(anchor="w", padx=12, pady=(10, 4))
        scroll = ctk.CTkScrollableFrame(self, fg_color=theme.CARD_BG)
        scroll.pack(fill="both", expand=True, padx=8, pady=6)
        for label, url in scenarios.all_targets(app.registry):
            ctk.CTkButton(
                scroll, text=f"{label}  —  {url}", anchor="w", fg_color=theme.ROW_BG,
                hover_color=theme.BTN_GLOBAL,
                command=lambda u=url: self.app.launch_url(u),
            ).pack(fill="x", padx=4, pady=2)


class PosDialog(ctk.CTkToplevel):
    """POS simulation (bar / karte) outcome writer."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("POS Simulation")
        self.geometry("500x330")
        self.configure(fg_color=theme.CARD_BG)
        body = ctk.CTkFrame(self, fg_color="transparent")
        body.pack(fill="both", expand=True, padx=14, pady=12)
        ctk.CTkLabel(
            body, text="POS Simulation (Bar / Karte)",
            font=ctk.CTkFont(size=18, weight="bold"), text_color=theme.TEXT_MAIN,
        ).pack(anchor="w")
        self.state_label = ctk.CTkLabel(body, text="", text_color=theme.TEXT_DIM)
        self.state_label.pack(anchor="w", pady=(2, 10))
        self.bar_menu = self._outcome_row(body, "Bar (cash)", tools.pos_outcomes("bar"), "bar")
        self.karte_menu = self._outcome_row(
            body, "Karte (card)", tools.pos_outcomes("karte"), "karte"
        )
        self._refresh()

    def _outcome_row(self, parent, label: str, outcomes: list[str], kind: str):
        row = ctk.CTkFrame(parent, fg_color="transparent")
        row.pack(fill="x", pady=4)
        ctk.CTkLabel(row, text=label, text_color=theme.TEXT_MAIN, width=110, anchor="w").pack(
            side="left"
        )
        menu = ctk.CTkOptionMenu(
            row, values=outcomes, width=120, fg_color=theme.BTN_GLOBAL,
            button_color=theme.ROW_BG,
        )
        menu.set(outcomes[0])
        menu.pack(side="left", padx=6)
        ctk.CTkButton(
            row, text="Apply", width=70, fg_color=theme.BTN_START, text_color="#ffffff",
            command=lambda k=kind, m=menu: self._apply(k, m),
        ).pack(side="left")
        return menu

    def _refresh(self) -> None:
        self.state_label.configure(
            text=(
                f"Current state: bar={tools.pos_read('bar')} · "
                f"karte={tools.pos_read('karte')}"
            )
        )

    def _apply(self, kind: str, menu: ctk.CTkOptionMenu) -> None:
        value = menu.get()
        ok = tools.pos_write(value, kind)
        self._refresh()
        self.app.set_status(
            f"POS {kind}: {value}" if ok else f"POS {kind}: invalid outcome {value}"
        )


class SsoDialog(ctk.CTkToplevel):
    """LDAP-SSO-Bridge flag toggle + verification text."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("LDAP-SSO-Bridge")
        self.geometry("500x260")
        self.configure(fg_color=theme.CARD_BG)
        body = ctk.CTkFrame(self, fg_color="transparent")
        body.pack(fill="both", expand=True, padx=14, pady=12)
        ctk.CTkLabel(
            body, text="LDAP-SSO-Bridge",
            font=ctk.CTkFont(size=18, weight="bold"), text_color=theme.TEXT_MAIN,
        ).pack(anchor="w")
        self.verify = ctk.CTkLabel(
            body, text=tools.sso_verify_text(), text_color=theme.TEXT_DIM,
            justify="left", wraplength=440,
        )
        self.verify.pack(anchor="w", pady=8)
        buttons = ctk.CTkFrame(body, fg_color="transparent")
        buttons.pack(fill="x", pady=4)
        ctk.CTkButton(
            buttons, text="Enable SSO", fg_color=theme.BTN_START, text_color="#ffffff",
            command=lambda: self._set(True),
        ).pack(side="left")
        ctk.CTkButton(
            buttons, text="Disable SSO", fg_color=theme.BTN_STOP, text_color="#ffffff",
            command=lambda: self._set(False),
        ).pack(side="left", padx=6)

    def _set(self, enabled: bool) -> None:
        ok = tools.sso_flag_write(enabled)
        self.verify.configure(text=tools.sso_verify_text())
        state = "ON" if enabled else "OFF"
        self.app.set_status(
            f"SSO flag {state}." if ok else f"SSO flag {state}: write failed."
        )
