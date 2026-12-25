"""Static regression guards for Rev. 46 Phase 2 (foundation & quality gates).

Covers — static, no PHP/Docker runtime needed:
  H-11 registry <-> compose sync + preflight compose validation + symlinks
  H-4  quality gate (quality_gate.sh, phpstan.neon, CI php-gates job)
  G-3  CI extension (bash -n, py_compile, code_audit, unittest)
  H-7  uptime probe script + documented alarm thresholds
"""
import json
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


def compose_services() -> set[str]:
    text = src("dev_and_test/docker_containers/docker-compose.yml")
    body = text[text.index("\nservices:\n"):text.index("\nvolumes:\n")]
    return set(re.findall(r"^  ([a-z][a-z0-9_-]*):", body, re.M))


class DevTestFoundationTest(unittest.TestCase):
    """H-11: registry mirrors compose; symlinks valid; preflight covers compose."""

    def test_registry_syncs_every_compose_service(self) -> None:
        registry = json.loads(src("dev_and_test/tools_dev/stack_registry.json"))
        ids = {s["id"] for s in registry["services"]}
        missing = sorted(compose_services() - ids)
        self.assertEqual(missing, [], f"compose services missing in stack_registry: {missing}")

    def test_legacy_compat_symlinks_removed(self) -> None:
        """Rev. 46 (FR-1/FR-3): canonical dev_and_test/ only, no legacy symlinks."""
        import os
        for rel in ("tools", "tests", "simulations", "docker/dev"):
            path = ROOT / rel
            self.assertFalse(
                os.path.lexists(path),
                f"legacy compat symlink still present: {rel} (remove it; use dev_and_test/...)",
            )
        for area in ("dev_and_test/tests", "dev_and_test/tools_dev",
                     "dev_and_test/simulations", "dev_and_test/docker_containers"):
            self.assertTrue((ROOT / area).is_dir(), f"canonical dir missing: {area}")
        # docker/ root dir stays: Dockerfile copies docker/apache-vhost.conf
        self.assertTrue((ROOT / "docker" / "apache-vhost.conf").is_file())
        # no broken symlinks anywhere in the canonical tree
        broken = [p for p in (ROOT / "dev_and_test").rglob("*") if p.is_symlink() and not p.exists()]
        self.assertEqual(broken, [], f"broken symlinks in dev_and_test: {broken}")

    def test_dev_and_test_areas_present(self) -> None:
        for area in ("bin", "docker_containers", "simulations", "tests", "tools_dev"):
            self.assertTrue((ROOT / "dev_and_test" / area).is_dir(), f"missing area: {area}")

    def test_preflight_validates_compose_config(self) -> None:
        preflight = src("dev_and_test/docker_containers/bin/preflight.sh")
        self.assertIn("docker compose config -q", preflight)


class QualityGateTest(unittest.TestCase):
    """H-4 / G-3: php -l sweep + PHPStan level 5 wired into script and CI."""

    def setUp(self) -> None:
        self.gate = src("dev_and_test/tests/quality_gate.sh")
        self.ci = src(".github/workflows/ci.yml")

    def test_quality_gate_script_covers_all_rules(self) -> None:
        for needle in ("find app -name '*.php'", "php", "-l", "bash -n",
                       "py_compile", "code_audit.py", "phpstan", "phpstan.neon"):
            self.assertIn(needle, self.gate)

    def test_phpstan_config_level5_over_app(self) -> None:
        conf = src("phpstan.neon")
        self.assertRegex(conf, r"level:\s*5")
        self.assertRegex(conf, r"paths:\s*\n\s*-\s*app")

    def test_ci_has_php_gates_job(self) -> None:
        self.assertIn("php-gates:", self.ci)
        self.assertIn("php -l", self.ci)
        self.assertIn("phpstan analyse", self.ci)
        self.assertIn('php-version: "8.5"', self.ci)

    def test_ci_static_job_extended_for_g3(self) -> None:
        self.assertIn("bash -n", self.ci)
        self.assertIn("py_compile", self.ci)
        self.assertIn("code_audit.py", self.ci)
        self.assertIn("unittest discover", self.ci)


class MonitoringProbeTest(unittest.TestCase):
    """H-7: uptime probe script exists and thresholds are documented."""

    def test_health_probe_script(self) -> None:
        probe = src("dev_and_test/tests/health_probe.sh")
        self.assertIn("set -euo pipefail", probe)
        self.assertIn("endpunkt=health", probe)
        self.assertIn("X-API-Token", probe)
        self.assertIn("KINO_API_TOKEN", probe)

    def test_alarm_thresholds_documented(self) -> None:
        guide = src("docs/03_guides/GUIDE_Production.md")
        self.assertIn("health_probe.sh", guide)
        self.assertIn("Alarm thresholds", guide)
        self.assertIn("api_lockout", guide)


if __name__ == "__main__":
    unittest.main()
