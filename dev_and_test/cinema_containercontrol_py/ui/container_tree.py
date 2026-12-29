"""Collapsible container tree: 3 main groups + subgroups + rows."""
from __future__ import annotations

import customtkinter as ctk

from core import theme
from core.registry import Service, normalize_endpoint


class ContainerTree(ctk.CTkFrame):
    """Scrollable collapsible tree: group -> subgroup -> service rows."""

    def __init__(self, parent, app):
        super().__init__(parent, fg_color=theme.CARD_BG, corner_radius=0)
        self.app = app
        self._rows: dict[str, dict] = {}
        self._group_wrappers: dict[str, ctk.CTkFrame] = {}
        self._group_bodies: dict[str, ctk.CTkFrame] = {}
        self._group_glyphs: dict[str, ctk.CTkButton] = {}
        self._group_counters: dict[str, ctk.CTkLabel] = {}
        self._group_actions: list[ctk.CTkButton] = []
        self._sub_bodies: dict[str, ctk.CTkFrame] = {}
        self._sub_glyphs: dict[str, ctk.CTkButton] = {}
        self._sub_counters: dict[str, ctk.CTkLabel] = {}
        self._unassigned_box: ctk.CTkFrame | None = None
        self._unassigned_sig: tuple = ()
        self._tooltip: ctk.CTkToplevel | None = None
        self._applied_busy = False
        self.expanded_groups: set[str] = {g.id for g in app.registry.groups}
        self.expanded_subs: set[str] = {
            f"{g.id}/{sg}" for g in app.registry.groups for sg, _ in g.subgroups
        }
        self._build()

    def _build(self) -> None:
        header = ctk.CTkFrame(self, fg_color="transparent")
        header.pack(fill="x", padx=8, pady=(6, 2))
        ctk.CTkLabel(
            header, text="Container Tree",
            font=ctk.CTkFont(size=19, weight="bold"), text_color=theme.TEXT_MAIN,
        ).pack(side="left")
        ctk.CTkLabel(
            header, text="click groups to collapse · hover for details",
            text_color=theme.TEXT_DIM,
        ).pack(side="left", padx=8)
        ctk.CTkButton(
            header, text="Collapse All", width=100, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.collapse_all,
        ).pack(side="right")
        ctk.CTkButton(
            header, text="Expand All", width=100, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.expand_all,
        ).pack(side="right", padx=4)
        self.scroll = ctk.CTkScrollableFrame(self, fg_color=theme.CARD_BG)
        self.scroll.pack(fill="both", expand=True, padx=4, pady=4)
        for group in self.app.registry.groups:
            self._build_group(group.id, group.title, group.subgroups)

    def _build_group(self, gid: str, title: str, subgroups) -> None:
        wrapper = ctk.CTkFrame(self.scroll, fg_color="transparent")
        wrapper.pack(fill="x", padx=2, pady=(4, 0))
        self._group_wrappers[gid] = wrapper
        header = ctk.CTkFrame(wrapper, fg_color=theme.ROW_BG, corner_radius=6)
        header.pack(fill="x", pady=(0, 2))
        glyph = ctk.CTkButton(
            header, text="▾", width=28, fg_color="transparent", hover_color=theme.ROW_BG,
            text_color=theme.ACCENT, command=lambda g=gid: self.toggle_group(g),
        )
        glyph.pack(side="left", padx=(6, 2), pady=4)
        ctk.CTkLabel(
            header, text=title, font=ctk.CTkFont(weight="bold"), text_color=theme.ACCENT
        ).pack(side="left")
        counter = ctk.CTkLabel(header, text="", text_color=theme.TEXT_DIM)
        counter.pack(side="left", padx=8)
        self._group_glyphs[gid] = glyph
        self._group_counters[gid] = counter
        if gid != "unassigned":
            for text, color, action in (
                ("Stop", theme.BTN_STOP, "stop"),
                ("Start", theme.BTN_START, "start"),
            ):
                btn = ctk.CTkButton(
                    header, text=text, width=56, fg_color=color, text_color="#ffffff",
                    command=lambda g=gid, a=action: self.app.group_action(g, a),
                )
                btn.pack(side="right", padx=(2, 6), pady=4)
                self._group_actions.append(btn)
        body = ctk.CTkFrame(wrapper, fg_color="transparent")
        body.pack(fill="x")
        self._group_bodies[gid] = body
        if gid == "unassigned":
            self._unassigned_box = ctk.CTkFrame(body, fg_color="transparent")
            self._unassigned_box.pack(fill="x", padx=18, pady=2)
            wrapper.pack_forget()  # hidden until a snapshot reports unassigned rows
            return
        # Rev. 112: a group with a single subgroup renders flat — one row per
        # container, no sub-group header (simulation bundles are flat now).
        if len(subgroups) == 1:
            sg_id = subgroups[0][0]
            for svc in self.app.registry.services_in_subgroup(gid, sg_id):
                self._build_row(body, svc)
            return
        for sg_id, sg_title in subgroups:
            self._build_subgroup(body, gid, sg_id, sg_title)

    def _build_subgroup(self, parent, gid: str, sg_id: str, sg_title: str) -> None:
        key = f"{gid}/{sg_id}"
        header = ctk.CTkFrame(parent, fg_color="transparent")
        header.pack(fill="x", padx=14, pady=(2, 0))
        glyph = ctk.CTkButton(
            header, text="▾", width=24, fg_color="transparent", hover_color=theme.ROW_BG,
            text_color=theme.TEXT_DIM, command=lambda k=key: self.toggle_sub(k),
        )
        glyph.pack(side="left")
        ctk.CTkLabel(
            header, text=sg_title, font=ctk.CTkFont(weight="bold"), text_color=theme.TEXT_DIM
        ).pack(side="left")
        counter = ctk.CTkLabel(header, text="", text_color=theme.TEXT_DIM)
        counter.pack(side="left", padx=6)
        self._sub_glyphs[key] = glyph
        self._sub_counters[key] = counter
        body = ctk.CTkFrame(parent, fg_color="transparent")
        body.pack(fill="x", padx=18, pady=(0, 4))
        self._sub_bodies[key] = body
        for svc in self.app.registry.services_in_subgroup(gid, sg_id):
            self._build_row(body, svc)

    def _build_row(self, parent, svc: Service) -> None:
        row = ctk.CTkFrame(parent, fg_color=theme.ROW_BG, corner_radius=6)
        row.pack(fill="x", pady=2)
        row.grid_columnconfigure(1, weight=1)
        var = ctk.BooleanVar(value=self.app.model.switch.get(svc.id, svc.default_on))
        check = ctk.CTkCheckBox(
            row, text="", width=24, variable=var,
            command=lambda sid=svc.id, v=var: self.app.on_toggle(sid, v.get()),
        )
        if svc.locked:
            check.configure(state="disabled")
        check.grid(row=0, column=0, padx=(8, 2), pady=4)
        text_box = ctk.CTkFrame(row, fg_color="transparent")
        text_box.grid(row=0, column=1, sticky="w", pady=3)
        title = ctk.CTkLabel(
            text_box, text=svc.label, text_color=theme.TEXT_MAIN, anchor="w"
        )
        title.pack(anchor="w")
        desc = ctk.CTkLabel(
            text_box, text=svc.description, text_color=theme.TEXT_DIM, anchor="w",
            font=ctk.CTkFont(size=11),
        )
        desc.pack(anchor="w")
        dot = ctk.CTkLabel(row, text="●", text_color=theme.DOT_OFF, width=16)
        dot.grid(row=0, column=2, padx=(6, 0))
        state = ctk.CTkLabel(
            row, text="off", text_color=theme.TEXT_DIM, width=100, anchor="w"
        )
        state.grid(row=0, column=3, padx=(0, 4))
        endpoint = ctk.CTkButton(
            row, text="–", width=170, fg_color="transparent", hover_color=theme.ROW_BG,
            text_color=theme.TEXT_DIM, command=lambda sid=svc.id: self.app.open_endpoint(sid),
        )
        endpoint.grid(row=0, column=4, padx=4)
        buttons: list[ctk.CTkButton] = []
        specs = (
            ("Start", theme.BTN_START, "start"),
            ("Stop", theme.BTN_STOP, "stop"),
            ("Rst", theme.BTN_RESTART, "restart"),
        )
        for offset, (text, color, action) in enumerate(specs):
            btn = ctk.CTkButton(
                row, text=text, width=52, fg_color=color, text_color="#ffffff",
                command=lambda sid=svc.id, a=action: self.app.service_action(sid, a),
            )
            btn.grid(row=0, column=5 + offset, padx=2, pady=4)
            buttons.append(btn)
        logs = ctk.CTkButton(
            row, text="Logs", width=52, fg_color=theme.BTN_LOGS, text_color="#ffffff",
            command=lambda sid=svc.id: self.app.show_logs(sid),
        )
        logs.grid(row=0, column=8, padx=(2, 8), pady=4)
        self._rows[svc.id] = {
            "dot": dot, "state": state, "endpoint": endpoint,
            "check": check, "var": var, "buttons": buttons, "row": row,
        }
        for widget in (row, text_box, title, desc):
            widget.bind("<Enter>", lambda _e, sid=svc.id: self._show_tooltip(sid))
            widget.bind("<Leave>", lambda _e: self._hide_tooltip())

    # ------------------------------------------------ collapse / expand ---

    def toggle_group(self, gid: str) -> None:
        if gid in self.expanded_groups:
            self.expanded_groups.discard(gid)
            self._group_bodies[gid].pack_forget()
            self._group_glyphs[gid].configure(text="▸")
        else:
            self.expanded_groups.add(gid)
            self._group_bodies[gid].pack(fill="x")
            self._group_glyphs[gid].configure(text="▾")

    def toggle_sub(self, key: str) -> None:
        if key in self.expanded_subs:
            self.expanded_subs.discard(key)
            self._sub_bodies[key].pack_forget()
            self._sub_glyphs[key].configure(text="▸")
        else:
            self.expanded_subs.add(key)
            self._sub_bodies[key].pack(fill="x", padx=18, pady=(0, 4))
            self._sub_glyphs[key].configure(text="▾")

    def expand_all(self) -> None:
        for gid in list(self._group_bodies):
            if gid not in self.expanded_groups:
                self.toggle_group(gid)
        for key in list(self._sub_bodies):
            if key not in self.expanded_subs:
                self.toggle_sub(key)

    def collapse_all(self) -> None:
        for gid in list(self._group_bodies):
            if gid in self.expanded_groups:
                self.toggle_group(gid)
        for key in list(self._sub_bodies):
            if key in self.expanded_subs:
                self.toggle_sub(key)

    # --------------------------------------------------------- snapshot ---

    def apply_snapshot(self, snapshot) -> None:
        # Rev. 112: diff guard — skip update when the snapshot is unchanged.
        sig = (
            tuple(sorted(snapshot.states.items())),
            tuple(sorted(snapshot.health.items())),
            tuple(sorted(snapshot.endpoints.items())),
        )
        if getattr(self, "_last_sig", None) == sig:
            return
        self._last_sig = sig
        states = snapshot.states
        for sid, refs in self._rows.items():
            state = states.get(sid, "off")
            health = snapshot.health.get(sid, "")
            color = theme.state_color(state)
            refs["dot"].configure(text_color=color)
            label = f"{state} · {health}" if health and health != "healthy" else state
            refs["state"].configure(text=label, text_color=color)
            svc = self.app.registry.services[sid]
            endpoint = normalize_endpoint(snapshot.endpoints.get(sid) or svc.endpoint)
            refs["endpoint"].configure(
                text=endpoint or "–",
                text_color=theme.ACCENT if theme.is_live(state) else theme.TEXT_DIM,
            )
        for gid, counter in self._group_counters.items():
            services = self.app.registry.services_in_group(gid)
            if not services:
                counter.configure(text="")
                continue
            running = sum(1 for s in services if states.get(s.id) == "running")
            counter.configure(text=f"{running}/{len(services)} running")
        for key, counter in self._sub_counters.items():
            gid, sgid = key.split("/", 1)
            services = self.app.registry.services_in_subgroup(gid, sgid)
            if not services:
                counter.configure(text="")
                continue
            running = sum(1 for s in services if states.get(s.id) == "running")
            counter.configure(text=f"{running}/{len(services)}")
        self._apply_unassigned(snapshot)

    def _apply_unassigned(self, snapshot) -> None:
        sig = tuple(
            (svc.id, svc.label, snapshot.states.get(svc.id, "unknown"))
            for svc in snapshot.unassigned
        )
        if sig == self._unassigned_sig:
            return
        self._unassigned_sig = sig
        wrapper = self._group_wrappers.get("unassigned")
        if wrapper is not None:
            if sig:
                wrapper.pack(fill="x", padx=2, pady=(4, 0))
            else:
                wrapper.pack_forget()
        if self._unassigned_box is None:
            return
        for child in self._unassigned_box.winfo_children():
            child.destroy()
        for _sid, label, state in sig:
            row = ctk.CTkFrame(self._unassigned_box, fg_color=theme.ROW_BG, corner_radius=6)
            row.pack(fill="x", pady=2)
            ctk.CTkLabel(row, text=label, text_color=theme.TEXT_MAIN).pack(side="left", padx=8)
            ctk.CTkLabel(
                row, text="Unregistered container — run --sync-registry to adopt",
                text_color=theme.TEXT_DIM, font=ctk.CTkFont(size=11),
            ).pack(side="left")
            ctk.CTkLabel(
                row, text=state, text_color=theme.state_color(state)
            ).pack(side="right", padx=8)

    # -------------------------------------------------- switches / busy ---

    def sync_switches(self) -> None:
        for sid, refs in self._rows.items():
            svc = self.app.registry.services[sid]
            refs["var"].set(self.app.model.switch.get(sid, svc.default_on))

    def set_busy(self, busy: bool) -> None:
        if busy == self._applied_busy:
            return
        self._applied_busy = busy
        state = "disabled" if busy else "normal"
        for btn in self._group_actions:
            btn.configure(state=state)
        for refs in self._rows.values():
            for btn in refs["buttons"]:
                btn.configure(state=state)

    # --------------------------------------------------------- tooltip ---

    def _show_tooltip(self, sid: str) -> None:
        svc = self.app.registry.services.get(sid)
        if svc is None:
            return
        snapshot = self.app.snapshot
        text = self.app.tooltip_text(
            svc, snapshot.states.get(sid, "off"), snapshot.health.get(sid, "")
        )
        self.app.request_stats()
        self._hide_tooltip()
        tip = ctk.CTkToplevel(self)
        tip.overrideredirect(True)
        try:
            tip.attributes("-topmost", True)
        except Exception:
            pass
        ctk.CTkLabel(
            tip, text=text, justify="left", text_color=theme.TEXT_MAIN,
            fg_color=theme.SUBTLE_BG, corner_radius=6,
            font=ctk.CTkFont(size=12),
        ).pack(padx=8, pady=6)
        tip.geometry(f"+{self.winfo_pointerx() + 18}+{self.winfo_pointery() + 18}")
        self._tooltip = tip

    def _hide_tooltip(self) -> None:
        if self._tooltip is not None:
            try:
                self._tooltip.destroy()
            except Exception:
                pass
            self._tooltip = None
