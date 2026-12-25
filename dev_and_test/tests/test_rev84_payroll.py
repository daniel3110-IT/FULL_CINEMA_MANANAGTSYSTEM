"""Rev. 84 S4 — workforce & payroll foundation (static gates)."""

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class PayrollSchemaTest(unittest.TestCase):
    def setUp(self) -> None:
        self.sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")

    def test_tables_exist_guarded(self) -> None:
        self.assertIn("CREATE TABLE IF NOT EXISTS `Holiday`", self.sql)
        self.assertIn("CREATE TABLE IF NOT EXISTS `TipPool`", self.sql)
        start = self.sql.index("CREATE TABLE IF NOT EXISTS `TipPool`")
        block = self.sql[start:start + 900]
        self.assertIn("record_mode", block)
        self.assertIn("enum('prod','dev','sim')", block)

    def test_guarded_alters(self) -> None:
        self.assertIn("COLUMN_NAME = 'cost_center'", self.sql)
        self.assertIn("''kino'',''gastronomie'',''bar''", self.sql)
        self.assertIn("COLUMN_NAME = 'zone'", self.sql)
        self.assertIn("ALTER TABLE `Schicht` ADD COLUMN `Zone`", self.sql)

    def test_surcharge_config_keys(self) -> None:
        for key in ("payroll_surcharge_night", "payroll_surcharge_weekend", "payroll_surcharge_holiday"):
            self.assertIn(f"'{key}'", self.sql)


class PayrollRulesTest(unittest.TestCase):
    def setUp(self) -> None:
        self.lib = _read("includes/payroll_rules.php")

    def test_functions_defined(self) -> None:
        for fn in (
            "payroll_surcharge_rates", "payroll_surcharge_split",
            "payroll_surcharge_amount", "payroll_tip_split",
            "payroll_cost_center_totals", "payroll_holiday_dates",
        ):
            self.assertIn(f"function {fn}(", self.lib)

    def test_split_priority_and_windows(self) -> None:
        self.assertIn("$result['holiday'] += $seg;", self.lib)
        self.assertIn("$result['weekend'] += $seg;", self.lib)
        self.assertIn("$std >= 23 || $std < 6", self.lib)
        self.assertIn("$wochentag >= 6", self.lib)
        self.assertIn("' 06:00:00'", self.lib)
        self.assertIn("' 23:00:00'", self.lib)

    def test_tip_split_and_cost_centers(self) -> None:
        self.assertIn("largest-remainder", self.lib)
        self.assertIn("$verteilt[$userId] = round($verteilt[$userId] + 0.01, 2);", self.lib)
        self.assertIn("$summen = ['kino' => 0, 'gastronomie' => 0, 'bar' => 0];", self.lib)

    def test_rates_from_config(self) -> None:
        for key in ("payroll_surcharge_night", "payroll_surcharge_weekend", "payroll_surcharge_holiday"):
            self.assertIn(f"konfiguration('{key}'", self.lib)


class WorkforceRulesTest(unittest.TestCase):
    def test_break_rule_and_enforcement(self) -> None:
        tt = _read("includes/time_tracking.php")
        self.assertIn("function time_tracking_break_required_seconds(", tt)
        self.assertIn("return 45 * 60;", tt)
        self.assertIn("return 30 * 60;", tt)
        self.assertIn("Pflichtpause fehlt", tt)
        self.assertIn("time_tracking_break_required_seconds(max(0, $roh - $pause))", tt)

    def test_clock_in_cost_center(self) -> None:
        tt = _read("includes/time_tracking.php")
        self.assertIn("?string $costCenter = null", tt)
        self.assertIn("in_array($costCenter, ['kino', 'gastronomie', 'bar'], true)", tt)
        self.assertIn("(ID_Benutzer, Projekt, Notiz, Quelle, CostCenter, RecordMode)", tt)

    def test_shift_zone_planning(self) -> None:
        ctrl = _read("controllers/admin_shifts.php")
        self.assertIn("in_array($zone, ['kino', 'lounge', 'club', 'restaurant', 'bar'], true)", ctrl)
        self.assertIn("INSERT INTO Schicht (ID_Benutzer, Beginn, Ende, Notiz, Zone)", ctrl)
        self.assertIn("$shiftAbdeckung", ctrl)
        view = _read("views/admin_shifts.php")
        self.assertIn('name="zone"', view)
        self.assertIn("Abdeckung (kommende Schichten je Bereich)", view)


class PayrollExportsTest(unittest.TestCase):
    def test_accounting_export_rows(self) -> None:
        exp = _read("includes/accounting_timelog_export.php")
        self.assertIn("require_once __DIR__ . '/payroll_rules.php';", exp)
        self.assertIn("payroll_surcharge_split($start, max($start, $end), $holidays)", exp)
        self.assertIn("'NachtMinuten'", exp)
        self.assertIn("'WochenendeMinuten'", exp)
        self.assertIn("'FeiertagMinuten'", exp)
        self.assertIn("'Kostenstelle'", exp)
        self.assertIn("payroll_holiday_dates()", exp)

    def test_payroll_cli_surcharges_and_cost_centers(self) -> None:
        cli = _read("cli/payroll_export.php")
        self.assertIn("require __DIR__ . '/../includes/payroll_rules.php';", cli)
        self.assertIn("payroll_surcharge_split($start, max($start, $ende), $feiertage)", cli)
        self.assertIn("NachtStunden;WochenendeStunden;FeiertagStunden;", cli)
        self.assertIn("KostenstelleKino;KostenstelleGastronomie;KostenstelleBar;Monat", cli)
        self.assertIn("z.cost_center", cli)

    def test_line_cap(self) -> None:
        count = len(_read("includes/payroll_rules.php").splitlines())
        self.assertLessEqual(count, 350, f"payroll_rules.php exceeds 350 lines ({count})")


if __name__ == "__main__":
    unittest.main()
