#!/usr/bin/env python3
"""
Unit tests for dev_and_test/tools_dev/stack_executor.py (stdlib unittest, no docker).

Run:  python3 -m unittest discover -s dev_and_test/tests -p 'test_*.py' -v
"""

from __future__ import annotations

import json
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

# Rev. 46: legacy `tools/` symlink removed — import from the canonical tools_dev dir.
_TOOLS_DIR = Path(__file__).resolve().parent.parent / "tools_dev"
if str(_TOOLS_DIR) not in sys.path:
    sys.path.insert(0, str(_TOOLS_DIR))

import stack_executor  # noqa: E402
import stack_model  # noqa: E402
from stack_model import StackModel  # noqa: E402

REGISTRY = {
    "version": 1,
    "budget_mb": 5000,
    "services": [
        {"id": "web", "label": "Web", "stack": "dev", "tier": "core",
         "default_on": True, "locked": True, "ram_mb": 200, "depends_on": ["db"]},
        {"id": "db", "label": "DB", "stack": "dev", "tier": "core",
         "default_on": True, "locked": True, "ram_mb": 300, "depends_on": []},
        {"id": "ldap", "label": "LDAP", "stack": "dev", "profile": "identity",
         "tier": "integration", "default_on": True, "locked": False,
         "ram_mb": 100, "depends_on": []},
        {"id": "lmstudio", "label": "LM Studio", "stack": "host",
         "probe": "http://127.0.0.1:1234/v1/models", "tier": "integration",
         "default_on": True, "locked": False, "ram_mb": 0, "depends_on": []},
    ],
}


class StackExecutorTest(unittest.TestCase):
    def setUp(self) -> None:
        self.tmp = tempfile.TemporaryDirectory()
        base = Path(self.tmp.name)
        self.registry = base / "registry.json"
        self.registry.write_text(json.dumps(REGISTRY), encoding="utf-8")
        self.state = base / "state.json"
        self.model = StackModel(registry_path=self.registry, state_path=self.state)

    def tearDown(self) -> None:
        self.tmp.cleanup()

    def test_host_probe_is_an_argv_list_not_a_string(self) -> None:
        commands = stack_executor.plan_commands(self.model)
        probes = [argv for cwd, argv in commands if cwd == "probe"]
        self.assertEqual(len(probes), 1)
        self.assertIsInstance(probes[0], list, "a string argv is split into characters")
        self.assertEqual(probes[0][0], "probe")
        self.assertEqual(probes[0][1], "http://127.0.0.1:1234/v1/models")

    def test_ldap_ldif_is_rendered_before_compose_up(self) -> None:
        if not stack_executor.LDAP_RENDER.is_file():
            self.skipTest("docker/dev/bin/ldap-render.sh not present")
        commands = stack_executor.plan_commands(self.model)
        render_at = [i for i, (_cwd, argv) in enumerate(commands)
                     if argv == stack_executor._ldap_render_args()]
        compose_at = [i for i, (_cwd, argv) in enumerate(commands)
                      if argv[:2] == ["docker", "compose"]]
        self.assertEqual(len(render_at), 1, "ldap is switched ON → render step planned")
        self.assertLess(render_at[0], compose_at[0],
                        "LDIFs must exist before the container is created")

    def test_probe_pseudo_command_never_spawns_a_process(self) -> None:
        with mock.patch.object(stack_executor, "probe_url", return_value=True) as probe, \
                mock.patch.object(stack_executor.subprocess, "run") as spawn:
            rc, out = stack_executor._exec("probe", ["probe", "http://x/v1/models"])
        self.assertEqual(rc, 0)
        self.assertIn("reachable", out)
        probe.assert_called_once_with("http://x/v1/models")
        spawn.assert_not_called()

    def test_compose_uses_the_resolved_layout_aware_compose_dir(self) -> None:
        """Rev. 47: compose must run in dev_and_test/docker_containers, not docker/dev."""
        commands = stack_executor.plan_commands(self.model)
        cwds = [cwd for cwd, argv in commands if argv[:2] == ["docker", "compose"]]
        self.assertEqual(cwds, [str(stack_model.COMPOSE_DIR)])
        self.assertEqual(stack_executor.COMPOSE_DIR, stack_model.COMPOSE_DIR)

    def test_ldap_off_skips_render_step(self) -> None:
        self.model.set_switch("ldap", False)
        commands = stack_executor.plan_commands(self.model)
        self.assertNotIn(stack_executor._ldap_render_args(),
                         [argv for _cwd, argv in commands])

    def test_start_service_does_not_rebuild_images(self) -> None:
        """Rev. 40: a single-container start must not trigger --build."""
        with mock.patch.object(stack_executor, "_ensure_integration_network"), \
                mock.patch.object(stack_executor, "compose",
                                  return_value=(0, "ok")) as compose_call:
            rc = stack_executor.start_service(self.model, "web", lambda _m: None)
        self.assertEqual(rc, 0)
        args = compose_call.call_args.args
        self.assertIn("up", args)
        self.assertNotIn("--build", args,
                         "rebuild in a single start recreates ldap mid-wait")

    def test_unhealthy_container_diagnostics_are_logged(self) -> None:
        ps_json = json.dumps({"Service": "ldap", "State": "running",
                              "Health": "unhealthy"})
        responses = [(0, ps_json), (0, "slapd: no such object")]
        lines: list[str] = []

        def fake_compose(*_args, **_kwargs):
            return responses.pop(0)

        with mock.patch.object(stack_executor, "compose", side_effect=fake_compose):
            stack_executor._diagnose_dev_stack(["ldap"], lines.append)
        text = "\n".join(lines)
        self.assertIn("unhealthy", text)
        self.assertIn("ldap-reset.sh", text)

    def test_stop_all_uses_all_profiles_and_removes_leftovers(self) -> None:
        """Rev. 40: profile services + label-based fallback must be removed."""
        calls: list[tuple[str, tuple]] = []

        def fake_compose(*args, **_kwargs):
            calls.append(("compose", args))
            return (0, "compose ok")

        def fake_run(args, **_kwargs):
            calls.append(("run", tuple(args)))
            if args[:3] == ["docker", "ps", "-aq"]:
                return (0, "abc123\ndef456")
            return (0, "ok")

        with mock.patch.object(stack_executor, "compose", side_effect=fake_compose), \
                mock.patch.object(stack_executor, "run", side_effect=fake_run):
            rc = stack_executor.stop_all(self.model, lambda _m: None)
        self.assertEqual(rc, 0)
        compose_args = [args for kind, args in calls if kind == "compose"][0]
        for profile in stack_executor.DEV_PROFILES:
            self.assertIn(profile, compose_args)
        self.assertIn("down", compose_args)
        self.assertIn("--remove-orphans", compose_args)
        rm_calls = [args for kind, args in calls if kind == "run"
                    and args[:3] == ("docker", "rm", "-f")]
        self.assertEqual(len(rm_calls), 1, "leftovers must be force-removed")
        self.assertIn("abc123", rm_calls[0])

    def test_credential_hint_only_fires_for_missing_helper(self) -> None:
        """Rev. 48: Docker-Desktop-Rest (credsStore=desktop) nennt den Fix."""
        self.assertEqual(stack_executor.credential_hint("compose ok"), "")
        msg = ('error getting credentials - err: exec: "docker-credential-desktop": '
               'executable file not found in $PATH')
        self.assertIn("~/.docker/config.json", stack_executor.credential_hint(msg))

    def test_start_service_logs_credential_helper_hint(self) -> None:
        """Rev. 48: ein fehlgeschlagener Start erklaert den Credential-Fehler."""
        err = ('error getting credentials - err: exec: "docker-credential-desktop": '
               'executable file not found in $PATH')
        lines: list[str] = []
        with mock.patch.object(stack_executor, "_ensure_integration_network"), \
                mock.patch.object(stack_executor, "compose", return_value=(1, err)):
            rc = stack_executor.start_service(self.model, "web", lines.append)
        self.assertEqual(rc, 1)
        self.assertIn("credsStore", "\n".join(lines))

    def test_stop_all_stops_simulators_before_compose_down(self) -> None:
        order: list[str] = []

        def fake_run(args, **_kwargs):
            if args[:2] == ["bash", str(stack_executor.SIMCTL)]:
                order.append("sims")
                return (0, "sims ok")
            if args[:3] == ["docker", "ps", "-aq"]:
                return (0, "")
            return (0, "ok")

        def fake_compose(*_args, **_kwargs):
            order.append("down")
            return (0, "down ok")

        with mock.patch.object(stack_executor, "run", side_effect=fake_run), \
                mock.patch.object(stack_executor, "compose", side_effect=fake_compose):
            rc = stack_executor.stop_all(self.model, lambda _m: None)
        self.assertEqual(rc, 0)
        self.assertEqual(order, ["sims", "down"])


if __name__ == "__main__":
    unittest.main()
