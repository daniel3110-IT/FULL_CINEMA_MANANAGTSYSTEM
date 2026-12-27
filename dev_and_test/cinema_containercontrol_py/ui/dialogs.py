"""Connection-profile editor, Info and Help dialogs."""
from __future__ import annotations

import threading

import customtkinter as ctk

from core import paths, theme
from core.profiles import KINDS, ConnectionProfile
from core.transport import Transport

_RESULT_COLORS = {
    0: theme.TEXT_DIM,
    1: theme.OK_GREEN,
    2: theme.OVER_RED,
    3: theme.WARN_YELLOW,
}


class ProfileDialog(ctk.CTkToplevel):
    """Connection profile CRUD + connection test."""

    def __init__(self, master, app):
        super().__init__(master)
        self.app = app
        self.title("Connection Profiles")
        self.geometry("660x760")
        self.configure(fg_color=theme.CARD_BG)
        self._kind_by_label = {label: key for key, label in KINDS}
        self._label_by_kind = {key: label for key, label in KINDS}
        self._build()
        names = self.app.profiles.names()
        if names:
            self._load(names[0])

    def _build(self) -> None:
        top = ctk.CTkFrame(self, fg_color="transparent")
        top.pack(fill="x", padx=12, pady=(10, 4))
        ctk.CTkLabel(top, text="Profile", text_color=theme.TEXT_DIM).pack(side="left")
        self.select = ctk.CTkOptionMenu(
            top, values=self.app.profiles.names() or ["Local Dev"], width=190,
            command=self._load, fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.select.pack(side="left", padx=6)
        ctk.CTkButton(
            top, text="New", width=60, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self._new,
        ).pack(side="left", padx=2)
        ctk.CTkButton(
            top, text="Delete", width=70, fg_color=theme.BTN_STOP, text_color="#ffffff",
            command=self._delete,
        ).pack(side="left", padx=2)
        form = ctk.CTkFrame(self, fg_color="transparent")
        form.pack(fill="x", padx=12, pady=6)
        form.grid_columnconfigure(1, weight=1)
        self.fields: dict[str, ctk.CTkEntry] = {}
        row = 0
        defs = [
            ("name", "Name"),
            ("host", "Host (SSH / TCP)"),
            ("port", "Port (22 / 2376 — 0 = default)"),
            ("ssh_user", "SSH user"),
            ("ssh_key", "SSH key path"),
            ("docker_context", "Docker context"),
            ("compose_dir", "Remote compose dir"),
        ]
        for key, label in defs[:1]:
            ctk.CTkLabel(form, text=label, text_color=theme.TEXT_DIM).grid(
                row=row, column=0, sticky="w", pady=3
            )
            entry = ctk.CTkEntry(form, width=380)
            entry.grid(row=row, column=1, sticky="ew", pady=3)
            self.fields[key] = entry
            row += 1
        ctk.CTkLabel(form, text="Kind", text_color=theme.TEXT_DIM).grid(
            row=row, column=0, sticky="w", pady=3
        )
        self.kind_menu = ctk.CTkOptionMenu(
            form, values=[label for _key, label in KINDS], width=380,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.kind_menu.grid(row=row, column=1, sticky="w", pady=3)
        row += 1
        for key, label in defs[1:]:
            ctk.CTkLabel(form, text=label, text_color=theme.TEXT_DIM).grid(
                row=row, column=0, sticky="w", pady=3
            )
            entry = ctk.CTkEntry(form, width=380)
            entry.grid(row=row, column=1, sticky="ew", pady=3)
            self.fields[key] = entry
            row += 1
        ctk.CTkLabel(
            self,
            text="Env overrides (KEY=VALUE, one per line — local only)",
            text_color=theme.TEXT_DIM,
        ).pack(anchor="w", padx=12, pady=(6, 2))
        self.env_box = ctk.CTkTextbox(self, height=90)
        self.env_box.pack(fill="x", padx=12)
        buttons = ctk.CTkFrame(self, fg_color="transparent")
        buttons.pack(fill="x", padx=12, pady=8)
        ctk.CTkButton(
            buttons, text="Save profile", fg_color=theme.BTN_START, text_color="#ffffff",
            command=self._save,
        ).pack(side="left")
        ctk.CTkButton(
            buttons, text="Test connection", fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self._test,
        ).pack(side="left", padx=6)
        self.result = ctk.CTkLabel(self, text="", text_color=theme.TEXT_DIM)
        self.result.pack(anchor="w", padx=12, pady=(0, 10))

    # ------------------------------------------------------------ state ---

    def _set_result(self, text: str, kind: int = 0) -> None:
        self.result.configure(text=text, text_color=_RESULT_COLORS.get(kind, theme.TEXT_DIM))

    def set_result(self, ok: bool, text: str) -> None:
        self._set_result(text, 1 if ok else 2)

    def _load(self, name: str) -> None:
        profile = self.app.profiles.get(name)
        if profile is None:
            return
        self.select.set(profile.name)
        for key, entry in self.fields.items():
            entry.delete(0, "end")
            entry.insert(0, str(getattr(profile, key)))
        self.kind_menu.set(self._label_by_kind.get(profile.kind, KINDS[0][1]))
        self.env_box.delete("1.0", "end")
        self.env_box.insert(
            "end", "\n".join(f"{k}={v}" for k, v in profile.env_overrides.items())
        )
        self._set_result("", 0)

    def _new(self) -> None:
        for entry in self.fields.values():
            entry.delete(0, "end")
        self.fields["name"].insert(0, "New Profile")
        self.kind_menu.set(KINDS[0][1])
        self.env_box.delete("1.0", "end")
        self._set_result("Edit the fields, then Save profile.", 0)

    def _delete(self) -> None:
        name = self.select.get()
        if self.app.profiles.delete(name):
            self._refresh_names()
            self._set_result(f"Profile deleted: {name}", 0)
            self.app.on_profiles_changed()
        else:
            self._set_result("Cannot delete the last remaining profile.", 2)

    def _refresh_names(self) -> None:
        names = self.app.profiles.names()
        self.select.configure(values=names)
        active = self.app.profiles.active
        self.select.set(active if active in names else names[0])

    def _collect(self) -> ConnectionProfile | None:
        raw = {key: entry.get().strip() for key, entry in self.fields.items()}
        try:
            port = int(raw["port"] or 0)
        except ValueError:
            self._set_result("Port must be a number.", 2)
            return None
        env_overrides: dict[str, str] = {}
        for line in self.env_box.get("1.0", "end").splitlines():
            line = line.strip()
            if "=" in line:
                key, value = line.split("=", 1)
                if key.strip():
                    env_overrides[key.strip()] = value.strip()
        profile = ConnectionProfile(
            name=raw["name"],
            kind=self._kind_by_label.get(self.kind_menu.get(), "local"),
            host=raw["host"],
            port=port,
            ssh_user=raw["ssh_user"],
            ssh_key=raw["ssh_key"],
            docker_context=raw["docker_context"],
            compose_dir=raw["compose_dir"],
            env_overrides=env_overrides,
        )
        problems = profile.validate()
        if problems:
            self._set_result("; ".join(problems), 2)
            return None
        return profile

    def _save(self) -> None:
        profile = self._collect()
        if profile is None:
            return
        self.app.profiles.upsert(profile)
        self._refresh_names()
        self._set_result(f"Profile saved: {profile.name}", 1)
        self.app.on_profiles_changed()

    def _test(self) -> None:
        profile = self._collect()
        if profile is None:
            return
        self._set_result("Testing connection …", 3)

        def worker(prof: ConnectionProfile) -> None:
            transport = Transport(prof)
            ver = transport.docker_version()
            comp = transport.compose_version()
            ok = ver.rc == 0 and comp.rc == 0
            docker_text = ver.out if ver.rc == 0 else f"unavailable ({ver.out})"
            compose_text = comp.out if comp.rc == 0 else "MISSING"
            text = f"docker: {docker_text} · compose: {compose_text}"
            self.app.events.put(("profile_test", ok, text))

        threading.Thread(target=worker, args=(profile,), daemon=True).start()


class InfoDialog(ctk.CTkToplevel):
    """Static application information."""

    def __init__(self, master, app):
        super().__init__(master)
        self.title("Info")
        self.geometry("640x420")
        self.configure(fg_color=theme.CARD_BG)
        text = "\n".join(
            [
                f"{paths.APP_NAME} {paths.APP_VERSION} — Python/CustomTkinter edition",
                "",
                "Dev/Test container administration for the CINEHAUS stacks.",
                "1:1 functional replica of the Rust eframe/egui app (Rev. 86).",
                "",
                f"compose dir : {paths.compose_dir()}",
                f"registry    : {paths.registry_file()}",
                f"config dir  : {paths.config_dir()}",
                "",
                "No Docker SDK: every docker call runs through the CLI as a subprocess.",
                "Dev/Test only — never point a connection profile at a production host.",
            ]
        )
        box = ctk.CTkTextbox(self, wrap="word", font=ctk.CTkFont(size=13))
        box.pack(fill="both", expand=True, padx=12, pady=12)
        box.insert("1.0", text)
        box.configure(state="disabled")


class HelpDialog(ctk.CTkToplevel):
    """Usage hints and workflow cheatsheet."""

    def __init__(self, master, app):
        super().__init__(master)
        self.title("Help")
        self.geometry("640x480")
        self.configure(fg_color=theme.CARD_BG)
        text = "\n".join(
            [
                "Container tree",
                "  • Tick switches, then Start Stack to start all effective services.",
                "  • Row buttons: Start / Stop / Rst / Logs per container.",
                "  • Hover a row for image, ports, dependencies, state and CPU/RAM.",
                "  • Click the endpoint to open it in the browser and copy the URL.",
                "",
                "Presets",
                "  Full / Core Only / Custom — switches persist in switches.json.",
                "",
                "Logs drawer",
                "  • Pick a container, + Add, then Load or Stream.",
                "  • Search + Level filter, Copy / Save / Clear.",
                "  • Shell tab attaches to a container (local profile only).",
                "",
                "Tools & Simulators",
                "  Scenarios, Seeds, Quick Launch, Connection Tests, IAM Sync,",
                "  POS Simulation and the LDAP-SSO-Bridge.",
                "",
                "CLI flags",
                "  --self-check · --set-pos-bar ok|reject ·",
                "  --set-pos-karte ok|reject|timeout · --sync-registry [--write] ·",
                "  --list-profiles",
            ]
        )
        box = ctk.CTkTextbox(self, wrap="word", font=ctk.CTkFont(size=13))
        box.pack(fill="both", expand=True, padx=12, pady=12)
        box.insert("1.0", text)
        box.configure(state="disabled")
