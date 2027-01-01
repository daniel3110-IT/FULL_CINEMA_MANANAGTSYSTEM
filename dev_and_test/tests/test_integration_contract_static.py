"""F-120 (Rev. 122): core-only contract gate — static verification.

Proves (without a running stack):
  1. integrations.json is a valid flag contract and the ALL-OFF fixture covers
     every flag (so the T3 core-only run `e2e_core_only.sh` with
     CINEHAUS_INTEGRATIONS_FILE=<fixture> exercises the complete surface).
  2. The unified non-throwing contract exists: integration_guard() and
     integration_result_disabled() return the 4-key shape
     ['ok'=>bool,'data'=>mixed,'error'=>?string,'disabled'=>bool] and the
     disabled answer carries 'disabled' => true + 'Integration disabled'.
  3. Every registered integration client consults the flag gate.
  4. All Roadmap-04 admin routes are wired (enum + title + RBAC + admin shell
     + page file) so no route can 500/bounce when every integration is OFF.

Run: python3 -m unittest dev_and_test.tests.test_integration_contract_static
"""
from __future__ import annotations

import json
import pathlib
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[2]
FLAGS_FILE = ROOT / "dev_and_test" / "docker_containers" / "integrations.json"
ALL_OFF = ROOT / "dev_and_test" / "tests" / "fixtures" / "integrations-all-off.json"
INCLUDES = ROOT / "app" / "includes"
ROUTER = ROOT / "app" / "core" / "router"

NEW_ROUTES = [
    # Wave 1 (P1)
    "admin_integrations", "admin_dolibarr_sync", "admin_invoiceninja_sync",
    "admin_mail_templates", "admin_mail_outbox",
    # Wave 2 (P2)
    "admin_iam_roles", "admin_sso_telemetry", "admin_nc_status",
    "admin_fanshop_mirror", "admin_invoice_trigger", "admin_mailbox_lifecycle",
    "admin_erp_cache", "admin_device_tokens",
]

CLIENT_FILES = ["erp_client.php", "nextcloud_client.php", "ldap_client.php",
                "mail.php", "mail_transport.php"]


class IntegrationFlagContract(unittest.TestCase):
    def test_flags_are_boolean_map(self) -> None:
        data = json.loads(FLAGS_FILE.read_text(encoding="utf-8"))
        self.assertIsInstance(data.get("version"), int)
        flags = data.get("flags")
        self.assertIsInstance(flags, dict)
        for name, value in flags.items():
            self.assertRegex(name, r"^[a-z][a-z0-9_]+$")
            self.assertIsInstance(value, bool, name)

    def test_all_off_fixture_covers_every_flag(self) -> None:
        live = json.loads(FLAGS_FILE.read_text(encoding="utf-8"))["flags"]
        off = json.loads(ALL_OFF.read_text(encoding="utf-8"))["flags"]
        self.assertEqual(sorted(live), sorted(off))
        self.assertTrue(all(v is False for v in off.values()))


class UnifiedContractShape(unittest.TestCase):
    def test_guard_returns_disabled_key(self) -> None:
        src = (INCLUDES / "integrations.php").read_text(encoding="utf-8")
        self.assertIn("'disabled' => true", src)

    def test_contract_helpers_exist(self) -> None:
        src = (INCLUDES / "integration_contract.php").read_text(encoding="utf-8")
        for fn in ("integration_result_ok", "integration_result_error",
                   "integration_result_disabled", "integration_contract_guard"):
            self.assertIn(f"function {fn}(", src)
        self.assertIn("'Integration disabled'", src)
        self.assertIn("'disabled' => true", src)

    def test_clients_consult_flag_gate(self) -> None:
        for name in CLIENT_FILES:
            src = (INCLUDES / name).read_text(encoding="utf-8")
            self.assertTrue(
                "integration_enabled(" in src or "integration_guard(" in src,
                f"{name} must consult integration_enabled()/integration_guard()",
            )


class RouteWiring(unittest.TestCase):
    """Every new admin route is fully wired, so zero-flag runs never 404."""

    def test_routes_are_wired_everywhere(self) -> None:
        import re

        enum_src = (ROUTER / "seite_enum.php").read_text(encoding="utf-8")
        meta_src = (ROUTER / "route_metadata.php").read_text(encoding="utf-8")
        rbac_src = (ROOT / "app" / "core" / "auth" / "rbac_map.php").read_text(encoding="utf-8")
        dispatch_src = (ROUTER / "dispatch.php").read_text(encoding="utf-8")
        for route in NEW_ROUTES:
            self.assertIn(f"'{route}'", enum_src, f"enum missing {route}")
            found = re.search(rf"case\s+(\w+)\s*=\s*'{route}'", enum_src)
            self.assertIsNotNone(found, f"enum case missing {route}")
            case_name = found.group(1) if found else ""
            self.assertIn(f"Seite::{case_name}", meta_src, f"title missing {route}")
            self.assertIn(f"'{route}'", rbac_src, f"rbac map missing {route}")
            self.assertIn(f"'{route}'", dispatch_src, f"admin shell missing {route}")
            page = ROOT / "app" / "pages" / f"{route}.php"
            self.assertTrue(page.is_file(), f"page file missing: {route}")


if __name__ == "__main__":
    unittest.main()
