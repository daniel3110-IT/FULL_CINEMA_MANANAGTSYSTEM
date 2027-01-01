"""Static guard: core containers stay startable independently (Rev. 123).

The 7 core services (db, core-api, public-web, admin-suite, pos-kiosk,
cinema-control, kiosk-display) MUST stay profile-free and depend ONLY on db,
so `docker compose up -d <core...>` / the Control-Center "Core Only" preset
never pulls sso/nextcloud/erp/mail/sim containers in.

Compose text is parsed line-based (no PyYAML dependency — repo rule: stdlib).
"""
from __future__ import annotations

import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
COMPOSE = ROOT / "dev_and_test" / "docker_containers" / "docker-compose.yml"

CORE_SERVICES = (
    "db", "core-api", "public-web", "admin-suite",
    "pos-kiosk", "cinema-control", "kiosk-display",
)
SERVICE_RE = re.compile(r"^  ([a-z0-9][a-z0-9-]*):\s*$")
DEP_ENTRY_RE = re.compile(r"^      ([a-z0-9][a-z0-9-]*):\s*$")


def service_blocks(text: str) -> dict[str, list[str]]:
    """Map compose service name -> its raw lines (inside the services: block)."""
    blocks: dict[str, list[str]] = {}
    current: str | None = None
    for line in text.splitlines():
        if line and not line.startswith(" ") and not line.startswith("#"):
            current = None  # left the services: section
            continue
        m = SERVICE_RE.match(line)
        if m:
            current = m.group(1)
            blocks[current] = [line]
            continue
        if current is not None:
            blocks[current].append(line)
    return blocks


def depends_on_names(block: list[str]) -> list[str]:
    """Collect dependency names (map or list form) from a service block."""
    deps: list[str] = []
    in_deps = False
    for line in block:
        if line.strip() == "depends_on:":
            in_deps = True
            continue
        if not in_deps:
            continue
        if line.startswith("      "):
            m = DEP_ENTRY_RE.match(line)
            if m:
                deps.append(m.group(1))
            stripped = line.strip()
            if stripped.startswith("- "):
                deps.append(stripped[2:].strip())
        elif line.strip():
            in_deps = False
    return deps


class CoreIndependenceStaticTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.blocks = service_blocks(COMPOSE.read_text(encoding="utf-8"))

    def test_compose_readable(self) -> None:
        self.assertTrue(self.blocks, "docker-compose.yml services not parsed")

    def test_core_services_exist(self) -> None:
        for name in CORE_SERVICES:
            self.assertIn(name, self.blocks, f"core service missing: {name}")

    def test_core_services_have_no_profile(self) -> None:
        for name in CORE_SERVICES:
            block = "\n".join(self.blocks[name])
            self.assertNotIn(
                "profiles:", block,
                f"core service {name} must stay profile-free (always startable)",
            )

    def test_core_services_depend_only_on_db(self) -> None:
        for name in CORE_SERVICES:
            deps = depends_on_names(self.blocks[name])
            self.assertTrue(
                set(deps) <= {"db"},
                f"core service {name} depends on non-core services: {deps}",
            )

    def test_legacy_monolith_stays_profile_gated(self) -> None:
        block = "\n".join(self.blocks.get("web", []))
        self.assertIn("profiles:", block,
                      "legacy monolith 'web' must stay behind profile legacy-web")
        self.assertIn("legacy-web", block)


if __name__ == "__main__":
    unittest.main()
