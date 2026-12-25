#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 71 S3/S4/S9/S11 GUI + simulator fleet.

No PHP runtime / Docker required:

  * gui_tabs modules exist and compile (scenarios, seeds, logs, quicklaunch)
  * ControlCenter wires the four tab windows (lazy imports)
  * grouped service categories include the simulator groups
  * docker-compose.sim.yml registers 33 simulators on loopback ports
  * stack_registry.json mirrors all simulators
  * simctl.sh exposes the fleet group action
  * integrations.json carries the Rev. 71 flags

Run:  python3 -m unittest discover -s dev_and_test/tests \\
          -p 'test_rev71_gui_static.py' -v
"""

from __future__ import annotations

import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
TOOLS = ROOT / "dev_and_test" / "tools_dev"
DOCKER = ROOT / "dev_and_test" / "docker_containers"


class Rev71GuiTabsTest(unittest.TestCase):
    """S4/S11 — gui_tabs modules + ControlCenter wiring."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.gui = (TOOLS / "cinehaus_control_gui.py").read_text(encoding="utf-8")
        cls.cc = ROOT / "dev_and_test" / "cinema_containercontrol"
        cls.tab_files = {n: TOOLS / "gui_tabs" / f"{n}.py"
                         for n in ("scenarios", "seeds", "logs", "quicklaunch")}

    def test_gui_tab_modules_exist_and_compile(self) -> None:
        for name, path in self.tab_files.items():
            self.assertTrue(path.is_file(), f"missing gui_tabs/{name}.py")
            source = path.read_text(encoding="utf-8")
            compile(source, str(path), "exec")   # syntax gate

    def test_control_center_wires_tab_windows(self) -> None:
        # Rev. 85: moved to dev_and_test/cinema_containercontrol/; Rev. 86: Rust GUI.
        # Rev. 87: legacy Python removed — checks the Rust UI modules.
        self.assertIn("cinema_containercontrol", self.gui)
        app_src = (self.cc / "src" / "app.rs").read_text(encoding="utf-8")
        for dialog in ("scenarios_open", "seeds_open", "quicklaunch_open"):
            self.assertIn(dialog, app_src)
        terminal = (self.cc / "src" / "ui" / "terminal.rs").read_text(encoding="utf-8")
        self.assertIn("fn draw_logs_tab", terminal)      # inline logs drawer

    def test_grouped_categories_include_sim_groups(self) -> None:
        # Rev. 85: grouping lives in container_registry.json (v2 subgroups)
        registry = json.loads(
            (self.cc / "container_registry.json").read_text(encoding="utf-8"))
        subgroups = {sg for g in registry["groups"] for sg, _t in g["subgroups"]}
        for group in ("sim_hardware", "sim_pos", "sim_gate", "sim_chaos",
                      "sim_foyer", "sim_data", "erp_invoicing"):
            self.assertIn(group, subgroups)

    def test_scenarios_cover_required_groups(self) -> None:
        source = self.tab_files["scenarios"].read_text(encoding="utf-8")
        for group in ("Hardware Failure", "Environmental", "Payment"):
            self.assertIn(group, source)

    def test_seed_runner_builds_flags(self) -> None:
        source = self.tab_files["seeds"].read_text(encoding="utf-8")
        for flag in ("--target=", "--dry-run", "--reset", "--only="):
            self.assertIn(flag, source)


class Rev71SimulatorFleetTest(unittest.TestCase):
    """S3/S9 — simulator fleet compose + registry + simctl wiring."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.compose = (DOCKER / "docker-compose.sim.yml").read_text(encoding="utf-8")
        cls.registry = json.loads(
            (TOOLS / "stack_registry.json").read_text(encoding="utf-8"))
        cls.integrations = json.loads(
            (DOCKER / "integrations.json").read_text(encoding="utf-8"))
        cls.simctl = (ROOT / "dev_and_test" / "simulations" /
                      "simctl.sh").read_text(encoding="utf-8")

    def test_compose_has_33_simulators(self) -> None:
        self.assertEqual(self.compose.count("container_name: sim-"), 33)

    def test_registry_mirrors_all_simulators(self) -> None:
        ids = {s["id"] for s in self.registry["services"]}
        sims = {s for s in ids if s.startswith("sim-")}
        self.assertGreaterEqual(len(sims), 33)

    def test_simctl_fleet_group_action(self) -> None:
        self.assertIn("fleet)", self.simctl)
        self.assertIn("FLEET_GROUPS", self.simctl)
        self.assertIn("docker-compose.sim.yml", self.simctl)

    def test_integration_flags_present(self) -> None:
        flags = self.integrations["flags"]
        for flag in ("sim_cinema_control", "sim_chaos_engine", "mqtt_bus",
                     "erp_dolibarr", "erp_invoiceninja", "nc_calendar_sync",
                     "nc_deck_sync"):
            self.assertIn(flag, flags, f"missing integration flag: {flag}")

    def test_no_inkvoice_in_stack(self) -> None:
        compose = (DOCKER / "docker-compose.yml").read_text(encoding="utf-8")
        # Client decision (Rev. 71): no Inkvoice service definition in the stack
        # (comments may mention the decision, a service block must not exist).
        self.assertNotRegex(compose, r"(?m)^  inkvoice[-_a-z]*:")


if __name__ == "__main__":
    unittest.main()
