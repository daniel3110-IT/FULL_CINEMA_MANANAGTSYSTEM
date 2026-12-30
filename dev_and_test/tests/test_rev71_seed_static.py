#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 71 S7 seed engine (massive seed data).

No PHP runtime / database required — asserts cross-file consistency:

  * `dev_and_test/tes_seed/seed_massive.php` orchestrator with the documented flags
  * CLI-only guard (PHP_SAPI !== 'cli')
  * deterministic PRNG + fixed ID bands (50000 customers, 80000 staff)
  * chunked inserts (≤ 1000 rows per batch) + INSERT IGNORE idempotency
  * module files exist: customers, staff, catalog, concessions_erp
  * KDM / SaalSensor / BetriebsUebergabe tables in the single schema file

Run:  python3 -m unittest discover -s dev_and_test/tests \\
          -p 'test_rev71_seed_static.py' -v
"""

from __future__ import annotations

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"
CLI = KINO / "cli"


def read(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


class Rev71SeedEngineTest(unittest.TestCase):
    """S7 — massive seed engine orchestrator + module wiring."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.seed = (CLI / "seed_massive.php").read_text(encoding="utf-8")
        cls.modules = {
            name: (CLI / "seed_massive" / f"{name}.php").read_text(encoding="utf-8")
            for name in ("customers", "staff", "catalog", "concessions_erp")
        }

    def test_orchestrator_exists_with_flags(self) -> None:
        for flag in ("--target=", "--dry-run", "--reset", "--only="):
            self.assertIn(flag, self.seed, f"missing flag: {flag}")

    def test_cli_only_guard(self) -> None:
        self.assertIn("PHP_SAPI !== 'cli'", self.seed)

    def test_deterministic_prng(self) -> None:
        self.assertIn("mt_srand(71)", self.seed)

    def test_fixed_id_bands(self) -> None:
        self.assertIn("SEED_MASSIVE_CUSTOMERS_BASE = 50000", self.modules["customers"])
        self.assertIn("SEED_MASSIVE_STAFF_BASE = 80000", self.modules["staff"])

    def test_chunked_inserts_and_idempotency(self) -> None:
        self.assertIn("SEED_MASSIVE_CHUNK = 500", self.modules["customers"])
        self.assertIn("INSERT IGNORE INTO Benutzer", self.modules["customers"])

    def test_module_files_under_350_lines(self) -> None:
        files = [CLI / "seed_massive.php"] + [CLI / "seed_massive" / f"{n}.php"
                                               for n in self.modules]
        for path in files:
            lines = len(path.read_text(encoding="utf-8").splitlines())
            self.assertLessEqual(lines, 350, f"over 350 lines: {path.name}")

    def test_kdm_and_sensor_tables_in_schema(self) -> None:
        sql = read("sql/cinehausdb.sql")
        for table in ("kdm_keys", "hall_sensors", "shift_handovers"):
            self.assertIn(f"CREATE TABLE IF NOT EXISTS `{table}`", sql)

    def test_progress_line_present(self) -> None:
        self.assertIn("[seed_massive] customers", self.modules["customers"])
        self.assertIn("ETA", self.modules["customers"])

    def test_no_destructive_reset_outside_flag(self) -> None:
        # DELETE statements exist only inside seed_massive_reset().
        before_reset = self.seed.split("function seed_massive_reset")[0]
        self.assertNotIn("DELETE FROM", before_reset)


if __name__ == "__main__":
    unittest.main()
