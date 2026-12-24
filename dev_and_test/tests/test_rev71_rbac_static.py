#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 71 Wave 1 slices (S1 RBAC, S2 cinema_control).

No PHP runtime / database required — asserts cross-file consistency:

  S1  extended RBAC permissions seeded idempotently in the single schema file;
      seiten_recht_map() carries the cinema_control route; darf_schreiben()
      helper exists for the auditor read-only mode
  S2  ?seite=cinema_control route (enum + title), page/controller/view trio,
      requireRecht('cinema_control') server-side guard, standalone shell
      branches in header/footer, admin nav entry gated by hat_recht

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev71_rbac_static.py' -v
"""

from __future__ import annotations

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"


def read(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


class Rev71RbacSeedTest(unittest.TestCase):
    """S1 — extended RBAC permissions in the single guarded schema file."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.sql = read("sql/cinehausdb.sql")
        cls.auth = read("includes/auth.php")
        cls.block = cls.sql[cls.sql.index("-- Rev. 71: Cinema Control Center"):]

    def test_rev71_block_is_idempotent_insert_ignore(self) -> None:
        self.assertIn("INSERT IGNORE INTO `RolleRecht`", self.block)
        for forbidden in ("DROP TABLE", "TRUNCATE", "DELETE FROM"):
            self.assertNotIn(forbidden, self.block)

    def test_new_permission_keys_seeded(self) -> None:
        for key in ("hardware.manage", "chaos.inject", "emergency.trigger",
                    "shift.handover", "concessions.use", "b2b.manage",
                    "auditor.readonly", "tickets.scan"):
            self.assertIn(f"'{key}'", self.block, f"missing permission seed: {key}")

    def test_cinema_control_permission_is_not_bound_to_any_employee_role(self) -> None:
        # mgmt-only by design — never granted via RolleRecht rows.
        self.assertNotIn(", 'cinema_control')", self.block)

    def test_route_map_carries_cinema_control(self) -> None:
        self.assertIn("'cinema_control'      => 'cinema_control'", self.auth)

    def test_auditor_readonly_helper(self) -> None:
        self.assertIn("function darf_schreiben(): bool", self.auth)
        self.assertIn("hat_recht('auditor.readonly')", self.auth)


class Rev71CinemaControlRouteTest(unittest.TestCase):
    """S2 — standalone cinema_control route + scaffold wiring."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.index = read("index.php")
        cls.header = read("includes/header.php")
        cls.footer = read("includes/footer.php")
        cls.nav = read("includes/admin_nav.php")
        cls.controller = read("controllers/cinema_control.php")
        cls.view = read("views/cinema_control.php")

    def test_route_enum_and_title(self) -> None:
        self.assertIn("case CinemaControl        = 'cinema_control';", self.index)
        self.assertIn("self::CinemaControl      => 'Cinema Control Center – CINEHAUS'", self.index)

    def test_page_controller_view_trio_exists(self) -> None:
        for rel in ("pages/cinema_control.php", "controllers/cinema_control.php",
                    "views/cinema_control.php", "assets/css/cinema_control.css"):
            self.assertTrue((KINO / rel).is_file(), f"missing file: app/{rel}")

    def test_controller_guards_with_require_recht(self) -> None:
        self.assertIn("requireRecht('cinema_control');", self.controller)

    def test_view_renders_both_tabs(self) -> None:
        for marker in ("ch-cc-tabs", "operations", "simdeck"):
            self.assertIn(marker, self.view)

    def test_standalone_shell_no_public_nav(self) -> None:
        self.assertIn("=== 'cinema_control'", self.header)
        self.assertIn("cinema_control.css", self.header)
        self.assertIn("=== 'cinema_control'", self.footer)

    def test_admin_nav_entry_permission_gated(self) -> None:
        self.assertIn("hat_recht('cinema_control')", self.nav)

    def test_anti_drift_line_caps(self) -> None:
        for rel in ("controllers/cinema_control.php", "views/cinema_control.php",
                    "pages/cinema_control.php", "assets/css/cinema_control.css"):
            lines = (KINO / rel).read_text(encoding="utf-8").splitlines()
            self.assertLessEqual(len(lines), 350, f"over 350 lines: app/{rel}")


if __name__ == "__main__":
    unittest.main()
