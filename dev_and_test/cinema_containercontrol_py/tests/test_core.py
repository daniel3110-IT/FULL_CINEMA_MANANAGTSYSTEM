"""Unit tests for the core (UI-independent) package — stdlib unittest only."""
from __future__ import annotations

import json
import os
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

from core import compose_sync, scenarios, selfcheck, tools  # noqa: E402
from core.log_pipeline import LogPipeline, filter_lines  # noqa: E402
from core.poller import (  # noqa: E402
    ContainerInfo,
    build_snapshot,
    health_from_status,
    parse_labels,
    published_port,
)
from core.profiles import ConnectionProfile, ProfileStore  # noqa: E402
from core.registry import Registry, normalize_endpoint  # noqa: E402
from core.state_model import (  # noqa: E402
    StateModel,
    read_integration_flag,
    set_integration_flag,
)
from core.transport import Transport, compose_argv, is_local, strv  # noqa: E402


def _mini_registry_payload() -> dict:
    return {
        "groups": [
            {"id": "core", "title": "Core", "subgroups": [["web_app", "Web"]]},
            {"id": "simulation", "title": "Simulation & Test",
             "subgroups": [["sim_data", "Data & Finance"]]},
            {"id": "unassigned", "title": "Unassigned / New", "subgroups": [["new", "New"]]},
        ],
        "services": [
            {
                "id": "public-web", "label": "Public Web", "group": "core",
                "subgroup": "web_app", "stack": "dev", "project": "cinemagsys-dev",
                "container_name": "cinemagsys-public-web", "depends_on": ["db"],
                "endpoint": "localhost:8081",
            },
            {
                "id": "db", "label": "MariaDB", "group": "core",
                "subgroup": "web_app", "stack": "dev", "project": "cinemagsys-dev",
            },
        ],
    }


def _write_registry(tmp: Path) -> Path:
    target = tmp / "container_registry.json"
    target.write_text(json.dumps(_mini_registry_payload()), encoding="utf-8")
    return target


class RegistryTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.reg = Registry.load_from(_write_registry(Path(self.tmp.name)))

    def tearDown(self):
        self.tmp.cleanup()

    def test_loads_groups_and_services(self):
        self.assertEqual(
            [g.id for g in self.reg.groups], ["core", "simulation", "unassigned"]
        )
        self.assertIn("public-web", self.reg.services)
        self.assertEqual(len(self.reg.all()), 2)

    def test_classify_by_container_name(self):
        svc = self.reg.classify("cinemagsys-public-web", "", "")
        self.assertIsNotNone(svc)
        self.assertEqual(svc.id, "public-web")

    def test_classify_by_project_compose(self):
        svc = self.reg.classify("anything", "cinemagsys-dev", "db")
        self.assertEqual(svc.id, "db")

    def test_is_ours(self):
        self.assertTrue(self.reg.is_ours("cinehaus-foo", ""))
        self.assertTrue(self.reg.is_ours("x", "cinemagsys-dev"))
        self.assertFalse(self.reg.is_ours("mystery", "other-project"))

    def test_make_unassigned_honours_sim_prefix_and_label(self):
        self.assertEqual(self.reg.make_unassigned("sim-mystery", {}).group, "simulation")
        pseudo = self.reg.make_unassigned("cinehaus-x", {"cinehaus.group": "core"})
        self.assertEqual(pseudo.group, "core")
        self.assertEqual(self.reg.make_unassigned("other", {}).group, "unassigned")


class StateModelTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.reg = Registry.load_from(_write_registry(Path(self.tmp.name)))
        self.model = StateModel(self.reg, state_path=Path(self.tmp.name) / "switches.json")

    def tearDown(self):
        self.tmp.cleanup()

    def test_effective_auto_implies_dependencies(self):
        # Rev. 94 semantics: a (transitive) dependency of a switched-ON service
        # is effective too — public-web ON pulls db in even when db is OFF.
        self.model.switch["public-web"] = True
        self.model.switch["db"] = False
        self.assertTrue(self.model.effective(self.reg, "public-web"))
        self.assertTrue(self.model.effective(self.reg, "db"))
        self.model.switch["public-web"] = False
        self.assertFalse(self.model.effective(self.reg, "public-web"))
        self.assertFalse(self.model.effective(self.reg, "db"))

    def test_switch_persists(self):
        self.model.set_switch(self.reg, "db", False)
        reloaded = StateModel(self.reg, state_path=self.model.state_path)
        self.assertFalse(reloaded.switch["db"])

    def test_plan_groups_effective(self):
        self.model.switch["public-web"] = True
        self.model.switch["db"] = True
        self.assertEqual(self.model.plan(self.reg), [("dev", ["public-web", "db"])])


class ProfilesTests(unittest.TestCase):
    def test_default_profile_is_local_and_valid(self):
        profile = ConnectionProfile()
        self.assertEqual(profile.kind, "local")
        self.assertEqual(profile.validate(), [])

    def test_ssh_profile_requires_host_and_user(self):
        problems = ConnectionProfile(name="vm", kind="ssh").validate()
        self.assertTrue(any("SSH host" in p for p in problems))
        self.assertTrue(any("SSH user" in p for p in problems))

    def test_context_profile_requires_context_name(self):
        problems = ConnectionProfile(name="ctx", kind="context").validate()
        self.assertTrue(any("Docker context" in p for p in problems))

    def test_port_bounds_are_validated(self):
        problems = ConnectionProfile(port=70000).validate()
        self.assertTrue(any("port must be" in p for p in problems))

    def test_store_roundtrip_uses_config_dir_override(self):
        with tempfile.TemporaryDirectory() as tmp, mock.patch.dict(
            os.environ, {"CINEHAUS_CC_CONFIG_DIR": tmp}
        ):
            store = ProfileStore.load()
            self.assertEqual(store.active_profile().kind, "local")
            store.upsert(
                ConnectionProfile(name="dev-vm", kind="context", docker_context="dev")
            )
            store.set_active("dev-vm")
            reloaded = ProfileStore.load()
            self.assertEqual(reloaded.active, "dev-vm")
            self.assertEqual(reloaded.get("dev-vm").docker_context, "dev")
            self.assertTrue(reloaded.delete("dev-vm"))
            self.assertFalse(reloaded.delete(reloaded.active))  # last profile stays


class TransportTests(unittest.TestCase):
    def test_compose_argv_places_env_file_before_compose_files(self):
        argv = compose_argv(
            ["docker-compose.yml"], Path("/tmp/dev.env"), strv(["up", "-d"])
        )
        self.assertEqual(argv[:4], ["docker", "compose", "--env-file", "/tmp/dev.env"])
        self.assertEqual(argv[4:6], ["-f", "docker-compose.yml"])
        self.assertEqual(argv[6:], ["up", "-d"])

    def test_local_transport_is_local(self):
        self.assertTrue(is_local(Transport(ConnectionProfile())))

    def test_context_profile_rewrites_docker_argv(self):
        t = Transport(ConnectionProfile(name="c", kind="context", docker_context="dev-vm"))
        self.assertEqual(
            t.argv(["docker", "ps", "-a"]),
            ["docker", "--context", "dev-vm", "ps", "-a"],
        )

    def test_tcp_tls_sets_docker_host_env(self):
        t = Transport(ConnectionProfile(name="t", kind="tcp_tls", host="192.0.2.5", port=0))
        env = t.env_map()
        self.assertEqual(env["DOCKER_HOST"], "tcp://192.0.2.5:2376")
        self.assertEqual(env["DOCKER_TLS_VERIFY"], "1")

    def test_missing_binary_returns_127(self):
        res = Transport(ConnectionProfile()).run(["cc-no-such-binary-xyz"], 5)
        self.assertEqual(res.rc, 127)


class LogPipelineTests(unittest.TestCase):
    def test_pipeline_roundtrip(self):
        pipe = LogPipeline()
        pipe.push("alpha\nbeta\n")
        self.assertEqual(pipe.drain_batch(10), ["alpha", "beta"])
        self.assertEqual(pipe.drain_batch(10), [])

    def test_bounded_drop_oldest(self):
        pipe = LogPipeline(limit=3)
        pipe.push("\n".join(f"l{i}" for i in range(5)))
        batch = pipe.drain_batch(10)
        self.assertIn("dropped", batch[0])
        self.assertEqual(batch[1:], ["l2", "l3", "l4"])

    def test_filter_lines_search_and_level(self):
        lines = ["INFO started", "ERROR boom", "warn retry timeout"]
        self.assertEqual(filter_lines(lines, "boom", "All"), ["ERROR boom"])
        self.assertEqual(filter_lines(lines, "", "Warn"), ["warn retry timeout"])
        self.assertEqual(filter_lines(lines, "", "All"), lines)


class PollerParserTests(unittest.TestCase):
    def test_labels_parse_from_docker_text(self):
        labels = parse_labels("a=1, com.docker.compose.project=cinehaus-dev, b=x=y")
        self.assertEqual(labels["com.docker.compose.project"], "cinehaus-dev")
        self.assertEqual(labels["b"], "x=y")

    def test_health_and_port_parsers(self):
        self.assertEqual(health_from_status("Up 5 minutes (healthy)"), "healthy")
        self.assertEqual(health_from_status("Up 1 minute (unhealthy)"), "unhealthy")
        self.assertEqual(health_from_status("Up 1 minute (health: starting)"), "starting")
        self.assertEqual(health_from_status("Exited (0) 3 seconds ago"), "")
        self.assertEqual(published_port("0.0.0.0:8081->80/tcp"), 8081)
        self.assertEqual(published_port("127.0.0.1:9033->9033/tcp, 127.0.0.1:9433->9433/tcp"), 9033)
        self.assertIsNone(published_port(""))

    def test_snapshot_merges_and_counts_running(self):
        with tempfile.TemporaryDirectory() as tmp:
            reg = Registry.load_from(_write_registry(Path(tmp)))
            infos = {
                "cinemagsys-public-web": ContainerInfo(
                    project="cinemagsys-dev",
                    compose_service="public-web",
                    state="running",
                    health="healthy",
                    image="img",
                    ports="127.0.0.1:8081->80/tcp",
                    labels={},
                )
            }
            snap = build_snapshot(reg, infos)
            self.assertEqual(snap.states.get("public-web"), "running")
            self.assertEqual(snap.health.get("public-web"), "healthy")
            self.assertEqual(snap.endpoints.get("public-web"), "http://localhost:8081")
            self.assertEqual(snap.running, 1)
            self.assertEqual(snap.unassigned, [])

    def test_snapshot_reports_unassigned_containers(self):
        with tempfile.TemporaryDirectory() as tmp:
            reg = Registry.load_from(_write_registry(Path(tmp)))
            infos = {
                "cinehaus-mystery": ContainerInfo(
                    project="cinehaus-dev",
                    compose_service="mystery",
                    state="running",
                    health="",
                    image="",
                    ports="",
                    labels={},
                )
            }
            snap = build_snapshot(reg, infos)
            self.assertEqual(len(snap.unassigned), 1)
            self.assertEqual(snap.unassigned[0].label, "cinehaus-mystery")


class MiscCoreTests(unittest.TestCase):
    def test_loopback_endpoints_get_http_scheme(self):
        self.assertEqual(normalize_endpoint("localhost:8092"), "http://localhost:8092")
        self.assertEqual(normalize_endpoint("127.0.0.1:8093"), "http://127.0.0.1:8093")
        self.assertEqual(normalize_endpoint("http://localhost:8092"), "http://localhost:8092")
        self.assertEqual(normalize_endpoint("https://example.test"), "https://example.test")
        self.assertEqual(normalize_endpoint("intern :3306"), "intern :3306")
        self.assertEqual(normalize_endpoint(""), "")

    def test_scenario_catalogue_covers_required_groups(self):
        groups = scenarios.scenario_groups()
        names = [name for name, _items in groups]
        for expected in ("Hardware Failure", "Environmental", "Payment", "Crowd", "Network"):
            self.assertIn(expected, names)
        self.assertEqual(sum(len(items) for _n, items in groups), 15)

    def test_seeds_build_argv(self):
        argv = tools.seeds_build_argv("dry-run", 5000, ["customers", "erp"])
        self.assertIn("--target=5000", argv)
        self.assertIn("--only=customers,erp", argv)
        self.assertIn("--dry-run", argv)
        self.assertNotIn("--reset", argv)

    def test_pos_roundtrip_in_temp_state_file(self):
        with tempfile.TemporaryDirectory() as tmp:
            target = Path(tmp) / "pos_terminal_state.json"
            with mock.patch("core.paths.pos_state_file", return_value=target):
                self.assertEqual(tools.pos_read("karte"), "ok")
                self.assertTrue(tools.pos_write("reject", "karte"))
                self.assertEqual(tools.pos_read("karte"), "reject")
                self.assertFalse(tools.pos_write("bogus", "bar"))

    def test_sso_flag_roundtrip_with_compose_dir_override(self):
        with tempfile.TemporaryDirectory() as tmp, mock.patch.dict(
            os.environ, {"CINEHAUS_COMPOSE_DIR": tmp}
        ):
            self.assertFalse(read_integration_flag("sso"))
            self.assertTrue(set_integration_flag("sso", True))
            self.assertTrue(read_integration_flag("sso"))

    def test_compose_sync_guess_group_and_adopt(self):
        self.assertEqual(compose_sync.guess_group("sim-payment"), ("simulation", "sim_data"))
        self.assertEqual(compose_sync.guess_group("mysql-db"), ("core", "databases"))
        self.assertEqual(compose_sync.guess_group("zzz"), ("unassigned", "new"))
        with tempfile.TemporaryDirectory() as tmp:
            reg = Registry.load_from(_write_registry(Path(tmp)))
            reports = [
                compose_sync.DriftReport("dev", ["new-service"], []),
            ]
            added = compose_sync.adopt(reg, reports)
            self.assertEqual(added, ["new-service"])
            data = json.loads(reg.path.read_text(encoding="utf-8"))
            self.assertIn("new-service", [s["id"] for s in data["services"]])

    def test_cli_dispatch(self):
        self.assertIsNone(selfcheck.run_cli([]))
        with tempfile.TemporaryDirectory() as tmp, mock.patch.dict(
            os.environ, {"CINEHAUS_CC_CONFIG_DIR": tmp}
        ):
            self.assertEqual(selfcheck.run_cli(["--list-profiles"]), 0)
