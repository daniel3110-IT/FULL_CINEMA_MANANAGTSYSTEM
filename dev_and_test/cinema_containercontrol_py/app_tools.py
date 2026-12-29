"""CinemaApp tool actions and dialog openers (mixin).

Mirrors the Rust ``app_tools.rs`` module: connection tests, IAM sync, seeds,
chaos scenarios and the tool dialogs all run their blocking part off-thread.
"""
from __future__ import annotations

import threading

from core import paths, scenarios, tools
from ui import dialogs, dialogs_tools


class ToolsMixin:
    """Tools & Simulators actions plus the dialog openers."""

    # ---------------------------------------------------- sim bundles (Rev. 112)

    def _bundles_compose(self, action: str, bundle_id: str = "") -> None:
        """Start/stop one bundle (bundle_id) or all 10 bundles via bundle compose."""
        from core import bundles as bundle_mod

        items = bundle_mod.load_bundles()
        if bundle_id:
            bundle = bundle_mod.find_bundle(bundle_id)
            if bundle is None:
                self.set_status(f"Unknown bundle: {bundle_id}")
                return
            functions = bundle.functions
            services = [bundle.id]
            label = f"{action} bundle {bundle_id}"
        else:
            functions = [fn for b in items for fn in b.functions]
            services = []
            label = f"{action} all bundles ({len(items)})"
        if not functions:
            self.set_status("No simulation bundles found.")
            return
        transport = self.current_transport()
        pipe = self.pipeline
        argv = [
            "docker", "compose", "-f", "docker-compose.sim-bundles.yml",
            "--profile", "*", action, "-d", *services,
        ]

        def work() -> int:
            res = transport.run(argv, 180, paths.compose_dir())
            pipe.push(f"\n--- {label} (rc={res.rc}) ---\n{res.out}\n")
            return res.rc

        self.spawn_action(label, work)

    def start_all_bundles(self) -> None:
        self._bundles_compose("up")

    def stop_all_bundles(self) -> None:
        self._bundles_compose("stop")

    def run_connection_tests(self) -> None:
        transport = self.current_transport()
        model = self._model_snapshot()
        registry = self.registry
        pipe = self.pipeline
        self.set_status("Running connection tests …")

        def worker() -> None:
            try:
                results = tools.connection_tests(transport, model, registry)
            except Exception as exc:
                pipe.push(f"[tests] failed: {exc}\n")
                self.events.put(("status", "Connection tests failed — see the log pane."))
                return
            lines = [
                f"[tests] {name}: {'OK' if ok else 'FAIL'}" for name, ok in results
            ]
            pipe.push("\n--- connection tests ---\n" + "\n".join(lines) + "\n")
            ok_count = sum(1 for _name, ok in results if ok)
            self.events.put(
                (
                    "status",
                    f"Connection tests finished ({ok_count}/{len(results)} OK).",
                )
            )

        threading.Thread(target=worker, name="connection-tests", daemon=True).start()

    def run_iam_sync(self) -> None:
        transport = self.current_transport()
        pipe = self.pipeline
        self.set_status("IAM sync --pull …")

        def worker() -> None:
            try:
                rc = tools.iam_sync(transport, pipe)
            except Exception as exc:
                pipe.push(f"[iam] failed: {exc}\n")
                rc = 1
            self.events.put(("action_done", "IAM sync", rc))

        threading.Thread(target=worker, name="iam-sync", daemon=True).start()

    def run_seed(self, mode: str, target: int, modules: list[str]) -> None:
        transport = self.current_transport()
        pipe = self.pipeline
        argv = tools.seeds_build_argv(mode, target, modules)
        self.set_status(f"seed_massive {mode} …")

        def worker() -> None:
            try:
                res = transport.run(argv, 600, paths.repo_root())
                pipe.push(f"\n--- seed_massive {mode} (rc={res.rc}) ---\n{res.out}\n")
                rc = res.rc
            except Exception as exc:
                pipe.push(f"[seed] failed: {exc}\n")
                rc = 1
            self.events.put(("seed_done", mode, rc))

        threading.Thread(target=worker, name="seed-run", daemon=True).start()

    # ------------------------------------------------------- scenarios ---

    def fire_scenario(self, scenario) -> None:
        self.set_status(f"Scenario firing: {scenario.name}")

        def worker() -> None:
            ok, detail = scenarios.fire(scenario)
            verdict = "OK" if ok else "FAIL"
            self.events.put(("status", f"Scenario {scenario.name}: {verdict} — {detail}"))

        threading.Thread(target=worker, name="scenario-fire", daemon=True).start()

    def fire_chaos_reset(self) -> None:
        self.set_status("Resetting chaos state …")

        def worker() -> None:
            ok, detail = scenarios.chaos_reset()
            verdict = "OK" if ok else "FAIL"
            self.events.put(("status", f"Chaos reset: {verdict} — {detail}"))

        threading.Thread(target=worker, name="chaos-reset", daemon=True).start()

    def launch_url(self, url: str) -> None:
        self.clipboard_clear()
        self.clipboard_append(url)
        scenarios.open_url(url)
        self.set_status(f"Opened: {url}")

    # -------------------------------------------------- dialog openers ---

    def _open_dialog(self, key: str, factory):
        existing = self._dialogs.get(key)
        if existing is not None:
            try:
                if existing.winfo_exists():
                    existing.lift()
                    existing.focus()
                    return existing
            except Exception:
                pass
        dialog = factory(self, self)
        self._dialogs[key] = dialog
        return dialog

    def open_profile_dialog(self) -> None:
        self.profile_dialog = self._open_dialog("profiles", dialogs.ProfileDialog)

    def open_info(self) -> None:
        self._open_dialog("info", dialogs.InfoDialog)

    def open_help(self) -> None:
        self._open_dialog("help", dialogs.HelpDialog)

    def open_scenarios(self) -> None:
        self._open_dialog("scenarios", dialogs_tools.ScenariosDialog)

    def open_seeds(self) -> None:
        self._open_dialog("seeds", dialogs_tools.SeedsDialog)

    def open_quicklaunch(self) -> None:
        self._open_dialog("quicklaunch", dialogs_tools.QuickLaunchDialog)

    def open_pos(self) -> None:
        self._open_dialog("pos", dialogs_tools.PosDialog)

    def open_sso(self) -> None:
        self._open_dialog("sso", dialogs_tools.SsoDialog)
