"""CinemaApp action mixin: switches, presets, profiles, endpoints, stats.

Mirrors the Rust ``app_actions.rs`` and ``tree_tooltip.rs`` modules:
view state is mutated here and every batch/stat operation is offloaded to
a background thread.
"""
from __future__ import annotations

import json
import threading
import time
import webbrowser

from core import paths
from core.registry import normalize_endpoint
from core.transport import strv


class ActionsMixin:
    """Switch/preset/profile handlers + endpoint, tooltip and stats helpers."""

    def on_toggle(self, sid: str, value: bool) -> None:
        nxt = self.model.set_switch(self.registry, sid, value)
        self.set_status(
            f"{sid}: switch {'ON' if nxt else 'OFF'} (applies on the next Start Stack)"
        )
        self.top_bar.refresh()

    def apply_preset(self, key: str) -> None:
        if key != "custom":
            self.model.preset(self.registry, key)
        self.set_status(f"Preset applied: {self.model.preset_label(self.registry)}")
        self.tree.sync_switches()
        self.top_bar.refresh()

    def select_service(self, sid: str) -> None:
        self.pick = sid

    def switch_profile(self, name: str) -> None:
        if name == self.profiles.active:
            return
        self.profiles.set_active(name)
        self.stop_stream()
        self.set_status(f"Profile switched: {name}")
        self.top_bar.refresh()
        self.request_refresh()

    def on_profiles_changed(self) -> None:
        self.stop_stream()
        self.top_bar.refresh()
        self.request_refresh()

    # ------------------------------------ simulation modes (F-201) ---

    def set_sim_mode(self, mode: str) -> None:
        """Switch Test/Chaos <-> Continuous Guest & Event mode (F-201)."""
        from core import sim_mode as sim_mode_mod

        ok, detail = sim_mode_mod.set_mode(mode)
        if not ok:
            self.set_status(f"sim mode: {detail}")
            return
        self.set_status(detail)
        self.request_refresh()

    def sim_mode_status(self) -> dict:
        """Current dual-mode state (mode, guard scope, guest scenarios)."""
        from core import sim_mode as sim_mode_mod

        return sim_mode_mod.status()

    def sim_event_guard(self, event_count: int) -> tuple[bool, str]:
        """10-event guard — active in Test/Chaos mode only (F-180/F-201)."""
        from core import sim_mode as sim_mode_mod

        return sim_mode_mod.event_guard(event_count)

    # ------------------------------------------- endpoint and tooltip ---

    def open_endpoint(self, sid: str) -> None:
        svc = self.registry.services.get(sid)
        endpoint = normalize_endpoint(
            self.snapshot.endpoints.get(sid) or (svc.endpoint if svc else "")
        )
        if not endpoint:
            self.set_status(f"{sid}: no endpoint")
            return
        self.clipboard_clear()
        self.clipboard_append(endpoint)
        webbrowser.open(endpoint)
        self.set_status(f"Opened endpoint: {endpoint}")

    def tooltip_text(self, svc, state: str, health: str) -> str:
        """Rich hover tooltip text (image, ports, volumes, dependencies, stats)."""
        lines = [f"{svc.label}  ({svc.id})"]
        if svc.description:
            lines.append(svc.description)
        image = self.snapshot.images.get(svc.id) or svc.image or "—"
        lines.append(f"Image: {image}")
        lines.append(f"Ports / endpoint: {svc.endpoint or '—'}")
        if svc.volumes_text:
            lines.append(f"Volumes: {svc.volumes_text}")
        if svc.depends_on:
            lines.append(f"Depends on: {', '.join(svc.depends_on)}")
        else:
            lines.append("Dependencies: none")
        if svc.profile:
            lines.append(f"Profile: {svc.profile}")
        else:
            lines.append("Compose profile: none (core)")
        state_line = f"State: {state} ({health})" if health else f"State: {state}"
        lines.append(state_line)
        if svc.health_text:
            lines.append(f"Healthcheck: {svc.health_text}")
        key = svc.container_name or svc.id
        if key in self.stats:
            cpu, mem = self.stats[key]
            lines.append(f"CPU: {cpu} · RAM: {mem}")
        else:
            lines.append("CPU/RAM: open the tooltip again after stats load")
        lines.append(f"Stack: {svc.stack}")
        return "\n".join(lines)

    # ---------------------------------------------------------- stats ---

    def request_stats(self) -> None:
        self.want_stats = True

    def _maybe_spawn_stats(self) -> None:
        """On-demand ``docker stats --no-stream`` (cached 10 s — no permanent task)."""
        if not self.want_stats:
            return
        self.want_stats = False
        if self.stats_busy or time.time() - self.stats_at < 10:
            return
        self.stats_busy = True
        transport = self.current_transport()

        def worker() -> None:
            try:
                res = transport.run(
                    strv(["docker", "stats", "--no-stream", "--format", "{{json .}}"]),
                    25,
                    paths.repo_root(),
                )
                if res.rc != 0:
                    return
                parsed: dict[str, tuple[str, str]] = {}
                for line in res.out.splitlines():
                    line = line.strip()
                    if not line.startswith("{"):
                        continue
                    try:
                        raw = json.loads(line)
                    except json.JSONDecodeError:
                        continue
                    name = (raw.get("Name") or "").lstrip("/")
                    if not name:
                        continue
                    cpu = raw.get("CPUPerc") or ""
                    mem = f"{raw.get('MemUsage') or ''} ({raw.get('MemPerc') or ''})"
                    parsed[name] = (cpu, mem)
                self.stats = parsed
                self.stats_at = time.time()
            finally:
                self.stats_busy = False

        threading.Thread(target=worker, name="stats-sampler", daemon=True).start()
