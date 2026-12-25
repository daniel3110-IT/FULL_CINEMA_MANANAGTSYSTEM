#!/usr/bin/env python3
"""
Unit tests for dev_and_test/tools_dev/stack_model.py (stdlib unittest, no display).

Run:  python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py' -v
"""

from __future__ import annotations

import json
import os
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

# Rev. 46: legacy `tools/` symlink removed — import from the canonical tools_dev dir.
_TOOLS_DIR = Path(__file__).resolve().parent.parent / "tools_dev"
if str(_TOOLS_DIR) not in sys.path:
    sys.path.insert(0, str(_TOOLS_DIR))

from stack_model import (DEFAULT_REGISTRY, StackModel,  # noqa: E402
                         compose_dir_candidates, resolve_compose_dir)

REGISTRY = {
    "version": 1,
    "budget_mb": 1000,
    "services": [
        {"id": "web", "label": "Web", "stack": "dev", "tier": "core",
         "default_on": True, "locked": True, "ram_mb": 200, "depends_on": ["db"]},
        {"id": "db", "label": "DB", "stack": "dev", "tier": "core",
         "default_on": True, "locked": True, "ram_mb": 300, "depends_on": []},
        {"id": "nextcloud", "label": "NC", "stack": "dev", "tier": "integration",
         "profile": "nextcloud", "default_on": True, "locked": False,
         "ram_mb": 200, "depends_on": ["db"]},
        {"id": "collabora", "label": "Office", "stack": "dev", "tier": "integration",
         "profile": "office", "default_on": True, "locked": False,
         "ram_mb": 300, "depends_on": ["nextcloud"]},
    ],
}


class StackModelTest(unittest.TestCase):
    def setUp(self) -> None:
        self.tmp = tempfile.TemporaryDirectory()
        base = Path(self.tmp.name)
        self.registry = base / "registry.json"
        self.registry.write_text(json.dumps(REGISTRY), encoding="utf-8")
        self.state = base / "state.json"
        self.model = StackModel(registry_path=self.registry, state_path=self.state)

    def tearDown(self) -> None:
        self.tmp.cleanup()

    def test_defaults_all_on_and_core_locked(self) -> None:
        self.assertTrue(all(self.model.switch.values()), "first start: every switch ON")
        self.assertTrue(self.model.service("web").locked)
        self.assertTrue(self.model.service("db").locked)
        self.assertEqual(self.model.current_preset(), "full")

    def test_locked_cannot_be_switched_off(self) -> None:
        self.assertTrue(self.model.toggle("web"))
        self.assertTrue(self.model.switch["web"])

    def test_effective_respects_dependency_chain(self) -> None:
        self.model.set_switch("nextcloud", False)
        self.assertFalse(self.model.effective("nextcloud"))
        self.assertFalse(self.model.effective("collabora"),
                         "child of an OFF parent is not effective")
        self.assertTrue(self.model.disabled_by_dependency("collabora"))
        self.assertTrue(self.model.effective("db"),
                        "unrelated service stays effective")

    def test_state_is_persisted_and_reloaded(self) -> None:
        self.model.set_switch("nextcloud", False)
        reloaded = StackModel(registry_path=self.registry, state_path=self.state)
        self.assertFalse(reloaded.switch["nextcloud"])
        self.assertTrue(reloaded.switch["web"], "locked stays ON")

    def test_presets(self) -> None:
        self.model.preset("core")
        self.assertEqual(self.model.current_preset(), "core")
        self.assertTrue(self.model.effective("web"))
        self.assertFalse(self.model.effective("nextcloud"))
        self.model.preset("full")
        self.assertEqual(self.model.current_preset(), "full")

    def test_core_preset_keeps_unlocked_web_and_db_on(self) -> None:
        """Rev. 41: web/db are switchable but still define the core preset."""
        registry = {
            "version": 1,
            "budget_mb": 1000,
            "services": [
                {"id": "web", "label": "Web", "stack": "dev", "tier": "tool",
                 "default_on": True, "locked": False, "core_preset": True,
                 "ram_mb": 200, "depends_on": ["db"]},
                {"id": "db", "label": "DB", "stack": "dev", "tier": "tool",
                 "default_on": True, "locked": False, "core_preset": True,
                 "ram_mb": 300, "depends_on": []},
                {"id": "nextcloud", "label": "NC", "stack": "dev",
                 "tier": "integration", "default_on": True, "locked": False,
                 "ram_mb": 200, "depends_on": ["db"]},
            ],
        }
        base = Path(self.tmp.name)
        reg = base / "registry-core.json"
        reg.write_text(json.dumps(registry), encoding="utf-8")
        model = StackModel(registry_path=reg, state_path=base / "state-core.json")

        model.preset("core")
        self.assertTrue(model.effective("web"))
        self.assertTrue(model.effective("db"))
        self.assertFalse(model.effective("nextcloud"))
        self.assertEqual(model.current_preset(), "core")

        model.set_switch("db", False)
        self.assertFalse(model.switch["db"], "unlocked rows must toggle off")
        self.assertEqual(model.current_preset(), "custom")

    def test_budget_sum_and_levels(self) -> None:
        self.assertEqual(self.model.planned_ram_mb(), 200 + 300 + 200 + 300)
        self.assertEqual(self.model.budget_level(), "warn")   # 1000/1000 = 100 %
        self.model.set_switch("collabora", False)
        self.assertEqual(self.model.planned_ram_mb(), 700)
        self.assertEqual(self.model.budget_level(), "ok")
        self.model.budget_mb = 500
        self.assertEqual(self.model.budget_level(), "over")   # 700/500 = 140 %
        self.model.budget_mb = 1000
        self.model.set_switch("nextcloud", False)          # 500 MB → 50 %
        self.model.set_switch("collabora", True)           # child of OFF parent
        self.assertEqual(self.model.planned_ram_mb(), 500,
                         "collabora is not effective while nextcloud is OFF")

    def test_plan_and_flags(self) -> None:
        plan = self.model.plan()
        self.assertEqual(sorted(plan["dev"]), ["collabora", "db", "nextcloud", "web"])
        self.assertNotIn("mailcow", plan, "Rev. 49: Mailcow-Stack komplett entfernt")
        self.model.set_switch("nextcloud", False)
        flags = self.model.integrations_flags()
        self.assertFalse(flags["nextcloud"])
        self.assertFalse(flags["office"], "office follows nextcloud")
        self.assertTrue(flags["ldap"] is False)  # not in test registry → key default False
        self.model.write_integrations_json(self.state.with_name("integrations.json"))
        written = json.loads((self.state.parent / "integrations.json").read_text())
        self.assertEqual(written["version"], 1)


class ShippedRegistryTest(unittest.TestCase):
    """Rev. 41: web/db are switchable and LM Studio is gone from the GUI."""

    def test_web_and_db_are_switchable_and_lmstudio_is_gone(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            model = StackModel(registry_path=DEFAULT_REGISTRY,
                               state_path=Path(tmp) / "state.json")
        for sid in ("web", "db"):
            svc = model.service(sid)
            self.assertFalse(svc.locked, f"{sid} must be switchable")
            self.assertTrue(svc.core_preset, f"{sid} belongs to the core preset")
            self.assertTrue(model.switch[sid], f"{sid} is ON by default")
        self.assertNotIn("lmstudio", model.services)
        self.assertNotIn("mailcow", model.services,
                         "Rev. 49: Mailcow wurde aus der Registry entfernt")
        self.assertIn("stalwart-mail", model.services,
                      "Rev. 50: Stalwart ist Teil der Control-Center-Registry")
        # Rev. 51: the registry labels list the exposed mail ports after the
        # host:port, so assert on the address prefix instead of the full label.
        self.assertTrue(
            model.service("stalwart-mail").endpoint.startswith("localhost:8091"),
            "Stalwart UI must stay reachable on localhost:8091",
        )


class ComposeDirResolutionTest(unittest.TestCase):
    """Rev. 47: the dev compose dir must resolve in every repo layout."""

    def setUp(self) -> None:
        # A stale CINEHAUS_COMPOSE_DIR in the caller's shell must not decide tests.
        patcher = mock.patch.dict(os.environ, {"CINEHAUS_COMPOSE_DIR": ""})
        patcher.start()
        self.addCleanup(patcher.stop)

    def test_current_layout_dev_and_test_docker_containers(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            (repo / "dev_and_test" / "docker_containers").mkdir(parents=True)
            module_dir = repo / "dev_and_test" / "tools_dev"
            module_dir.mkdir(parents=True)
            self.assertEqual(
                resolve_compose_dir(compose_dir_candidates(module_dir)),
                repo / "dev_and_test" / "docker_containers")

    def test_legacy_layout_tools_next_to_docker_containers(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            (repo / "docker" / "dev").mkdir(parents=True)
            module_dir = repo / "tools"
            module_dir.mkdir(parents=True)
            self.assertEqual(
                resolve_compose_dir(compose_dir_candidates(module_dir)),
                repo / "docker" / "dev")

    def test_compat_symlink_at_repo_root_is_used(self) -> None:
        """dev_and_test/docker_containers gone, <repo>/docker/dev (symlink) present."""
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            (repo / "docker" / "dev").mkdir(parents=True)
            module_dir = repo / "dev_and_test" / "tools_dev"
            module_dir.mkdir(parents=True)
            self.assertEqual(
                resolve_compose_dir(compose_dir_candidates(module_dir)),
                repo / "docker" / "dev")

    def test_missing_compose_dir_falls_back_to_primary_candidate(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            primary = Path(tmp) / "docker_containers"
            self.assertEqual(resolve_compose_dir([primary, Path(tmp) / "absent"]),
                             primary, "error text must name the expected dir")

    def test_shipped_checkout_has_a_dev_compose_dir(self) -> None:
        resolved = resolve_compose_dir()
        self.assertTrue(resolved.is_dir(), f"dev compose dir not found: {resolved}")
        self.assertTrue((resolved / "docker-compose.yml").is_file(),
                        f"no docker-compose.yml in {resolved}")

    def test_env_override_wins_over_layout_search(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            repo = Path(tmp)
            (repo / "dev_and_test" / "docker_containers").mkdir(parents=True)
            module_dir = repo / "dev_and_test" / "tools_dev"
            module_dir.mkdir(parents=True)
            custom = repo / "elsewhere"
            with mock.patch.dict(os.environ,
                                 {"CINEHAUS_COMPOSE_DIR": str(custom)}):
                resolved = resolve_compose_dir(compose_dir_candidates(module_dir))
        self.assertEqual(resolved, custom)


if __name__ == "__main__":
    unittest.main()
