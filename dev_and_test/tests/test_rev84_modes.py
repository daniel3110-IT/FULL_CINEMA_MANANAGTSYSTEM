"""Rev. 84 S5 — account mode isolation, env banner & floors board (static gates)."""

import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class ModeSchemaTest(unittest.TestCase):
    def setUp(self) -> None:
        self.sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")

    def test_account_mode_alter(self) -> None:
        self.assertIn("COLUMN_NAME = 'account_mode'", self.sql)
        self.assertIn("ADD COLUMN `AccountMode`", self.sql)
        self.assertIn("enum(''prod'',''dev'',''sim'') NOT NULL DEFAULT ''prod'' AFTER `Rolle`", self.sql)

    def test_record_mode_on_six_ledger_tables(self) -> None:
        for table in ("reservations", "payments", "invoices", "pos_transactions",
                      "time_entries", "shifts"):
            self.assertIn(f"AND TABLE_NAME = '{table}'", self.sql)
        count = self.sql.count("ADD COLUMN `RecordMode`")
        self.assertGreaterEqual(count, 6)

    def test_ops_zone_and_permissions(self) -> None:
        self.assertIn("CREATE TABLE IF NOT EXISTS `OpsZone`", self.sql)
        self.assertIn("(4, 'club',    'Member Club 15'", self.sql)
        # Rev. 92: consolidated union seeds (floors.view 1/2/4/15, manage 1/15/16).
        self.assertIn("(1,'floors.manage')", self.sql)
        self.assertIn("(16,'floors.manage')", self.sql)


class ModeSessionTest(unittest.TestCase):
    def test_record_mode_helpers_and_login_stamp(self) -> None:
        auth = _read("includes/auth.php")
        self.assertIn("function record_mode(): string", auth)
        self.assertIn("function ist_sim_konto(): bool", auth)
        self.assertIn("$_SESSION['account_mode'] = 'prod';", auth)
        self.assertIn("SELECT AccountMode FROM Benutzer WHERE ID_Benutzer = ?", auth)

    def test_env_banner_partial_and_includes(self) -> None:
        banner = _read("includes/env_banner.php")
        self.assertIn("ch-env-banner--", banner)
        self.assertIn("return;", banner)
        self.assertIn("env_banner.php", _read("includes/header.php"))
        self.assertIn("require __DIR__ . '/env_banner.php';", _read("includes/admin_panel_shell.php"))
        self.assertIn("env_banner.php", _read("views/admin_pos.php"))
        css = _read("assets/css/cinehouse.css")
        self.assertIn(".ch-env-banner--dev", css)
        self.assertIn(".ch-env-banner--sim", css)

    def test_sim_payment_guard(self) -> None:
        pay = _read("includes/pos_payment.php")
        self.assertIn("ist_sim_konto()", pay)
        self.assertIn("$zustand = 'simuliert';", pay)

    def test_clock_in_stamps_record_mode(self) -> None:
        tt = _read("includes/time_tracking.php")
        self.assertIn("(ID_Benutzer, Projekt, Notiz, Quelle, CostCenter, RecordMode)", tt)
        self.assertIn("$modus = function_exists('record_mode') ? record_mode() : 'prod';", tt)

    def test_exports_prod_only(self) -> None:
        exp = _read("includes/accounting_timelog_export.php")
        self.assertIn("=== 'prod'", exp)
        cli = _read("cli/payroll_export.php")
        self.assertIn("AND z.record_mode = 'prod'", cli)
        self.assertIn("Legacy DB without the RecordMode column", cli)


class FloorsRouteTest(unittest.TestCase):
    def test_admin_enum_cases_exist(self) -> None:
        index = _read("index.php")
        self.assertIn("case AdminRestaurant      = 'admin_restaurant';", index)
        self.assertIn("case AdminBar             = 'admin_bar';", index)
        self.assertIn("case AdminFloors          = 'admin_floors';", index)
        self.assertIn("self::AdminRestaurant", index)
        self.assertIn("self::AdminBar", index)
        self.assertIn("self::AdminFloors", index)
        self.assertIn("'admin_floors',", index)

    def test_floors_rbac_and_nav(self) -> None:
        self.assertIn("'admin_floors'        => 'floors.view',", _read("includes/auth.php"))
        self.assertIn("'admin_floors' => [__t('Etagen-Board', 'Floor board'), 'map-pin'],",
                      _read("includes/management_nav.php"))
        csv = (ROOT / "dev_and_test" / "tests" / "rbac_matrix.csv").read_text(encoding="utf-8")
        self.assertIn("service,Personal#26,admin_floors,200", csv)
        self.assertIn("kasse,Personal#26,admin_floors,403", csv)

    def test_floors_mvc(self) -> None:
        for rel in ("pages/admin_floors.php", "controllers/admin_floors.php",
                    "views/admin_floors.php"):
            self.assertTrue((APP / rel).exists(), rel)
        self.assertIn("empty($inAdminShell)", _read("views/admin_floors.php"))
        ctrl = _read("controllers/admin_floors.php")
        self.assertIn("FROM OpsZone ORDER BY SortOrder", ctrl)
        self.assertIn("catch (Throwable", ctrl)

    def test_seed_mode_accounts_cli(self) -> None:
        cli = _read("cli/seed_mode_accounts.php")
        self.assertIn("PHP_SAPI !== 'cli'", cli)
        self.assertIn("88001, 'dev@cinehaus.local'", cli)
        self.assertIn("88002, 'sim@cinehaus.local'", cli)
        self.assertIn("account_mode", cli)
        manifest = (ROOT / "database" / "seeds" / "dev_test" / "seed_manifest.json").read_text(encoding="utf-8")
        self.assertIn("seed_mode_accounts.php", manifest)
        creds = (ROOT / "docs" / "archive" / "superseded" / "rev85" /
                 "credential_stubs" / "test_credentials.md").read_text(encoding="utf-8")
        self.assertIn("dev@cinehaus.local", creds)
        self.assertIn("sim@cinehaus.local", creds)

    def test_line_caps(self) -> None:
        for rel in ("includes/env_banner.php", "controllers/admin_floors.php",
                    "views/admin_floors.php", "cli/seed_mode_accounts.php"):
            count = len(_read(rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 ({count})")


if __name__ == "__main__":
    unittest.main()
