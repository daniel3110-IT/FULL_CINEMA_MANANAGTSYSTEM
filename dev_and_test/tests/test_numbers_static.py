"""Static guards for the number generator (Rev. 52 · B-03, GoBD).

The LIKE pattern used two year parameters (CONCAT(?, '-', ?, '-%') fed with
[$prefix.'-'.$jahr, $jahr] -> 'B-2026-2026-%'), never matched a real number and
made MAX() return 0. After ~5 bookings every number fell back to a random
"X" suffix - invoices were no longer sequential (GoBD violation).
"""
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class NumbersStaticTest(unittest.TestCase):
    def test_single_year_parameter_in_like(self) -> None:
        n = src("app/includes/numbers.php")
        self.assertIn("LIKE CONCAT(?, '-%')", n)
        self.assertNotIn("CONCAT(?, '-', ?", n)

    def test_numeric_suffix_parsing(self) -> None:
        n = src("app/includes/numbers.php")
        # SUBSTRING(-5) truncated >99999 and counted legacy "...12345X" rows
        self.assertNotIn("SUBSTRING(`$spalte`, -5)", n)
        self.assertIn("SUBSTRING_INDEX(`$spalte`, '-', -1)", n)
        self.assertIn("REGEXP '^[0-9]+$'", n)

    def test_no_random_suffix_fallback(self) -> None:
        n = src("app/includes/numbers.php")
        self.assertNotIn("%05dX", n)
        self.assertNotIn("random_int(1, 99999)", n)
        self.assertIn("Nummernkreis", n)


if __name__ == "__main__":
    unittest.main()
