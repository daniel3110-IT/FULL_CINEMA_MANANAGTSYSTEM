"""Rev. 84 S3 — bar & lounge domain (static gates)."""

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class BarSchemaTest(unittest.TestCase):
    def setUp(self) -> None:
        self.sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")

    def test_tables_exist_guarded(self) -> None:
        self.assertIn("CREATE TABLE IF NOT EXISTS `BarDrink`", self.sql)
        self.assertIn("CREATE TABLE IF NOT EXISTS `BarPreorder`", self.sql)

    def test_preorder_record_mode_and_fk(self) -> None:
        start = self.sql.index("CREATE TABLE IF NOT EXISTS `BarPreorder`")
        block = self.sql[start:start + 1600]
        self.assertIn("record_mode", block)
        self.assertIn("enum('prod','dev','sim')", block)
        self.assertIn("FK_BarPreorder_Screening", block)

    def test_occupancy_config_keys(self) -> None:
        for key in ("bar_occupancy_lively", "bar_occupancy_peak", "bar_occupancy_override"):
            self.assertIn(f"'{key}'", self.sql)

    def test_drink_seeds(self) -> None:
        self.assertIn("INSERT IGNORE INTO `BarDrink`", self.sql)
        self.assertIn("Crimson Carpet Spritz", self.sql)
        self.assertIn("(12, 'snack', 'Truffle Popcorn'", self.sql)

    def test_permission_seeds(self) -> None:
        # Rev. 92: consolidated union seeds (bar.manage 1/4/10/15, preorders 4/9).
        self.assertIn("(1,'bar.manage')", self.sql)
        self.assertIn("(4,'bar.preorders')", self.sql)


class BarLibTest(unittest.TestCase):
    def setUp(self) -> None:
        self.lib = _read("includes/bar.php")

    def test_functions_defined(self) -> None:
        for fn in (
            "bar_kategorien", "bar_drinks", "bar_occupancy", "bar_lounge_slots",
            "bar_preorder_total", "bar_preorder_create", "bar_vip_banner",
        ):
            self.assertIn(f"function {fn}(", self.lib)

    def test_occupancy_derivation_and_override(self) -> None:
        self.assertIn("bar_occupancy_override", self.lib)
        self.assertIn("$level   = $ladung >= $peak ? 'peak' : ($ladung >= $lebhaft ? 'lively' : 'quiet');", self.lib)
        self.assertIn("in_array($override, ['quiet', 'lively', 'peak'], true)", self.lib)

    def test_preorder_server_side_total(self) -> None:
        self.assertIn("SELECT ID_BarDrink, Name, Price FROM BarDrink", self.lib)
        self.assertIn("'total' => round($total, 2)", self.lib)

    def test_preorder_validation(self) -> None:
        self.assertIn("FILTER_VALIDATE_EMAIL", self.lib)
        self.assertIn("in_array($slot, ['preshow', 'intermission'], true)", self.lib)
        self.assertIn("function_exists('record_mode')", self.lib)
        self.assertIn("audit('bar_vorbestellung_angelegt'", self.lib)

    def test_vip_banner_staff_hidden(self) -> None:
        self.assertIn("in_array($rolle, ['mitarbeiter', 'mgmt'], true)", self.lib)
        self.assertIn("return ['visible' => false, 'member' => false];", self.lib)
        self.assertIn("hat_aktive_mitgliedschaft(", self.lib)


class BarRoutesTest(unittest.TestCase):
    def test_enum_alias_and_shell(self) -> None:
        index = _read("index.php")
        self.assertIn("case Bar              = 'bar';", index)
        self.assertIn("self::Bar", index)
        self.assertIn("'lounge-bar' => 'bar',", index)
        self.assertIn("'admin_bar',", index)

    def test_app_mode_and_nav(self) -> None:
        self.assertIn("'gastronomie', 'bar',", _read("includes/app_mode.php"))
        self.assertIn("'bar' => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],",
                      _read("includes/header.php"))
        self.assertIn("seite('bar')", _read("includes/footer.php"))
        self.assertIn("'admin_bar'        =>", _read("includes/management_nav.php"))

    def test_rbac_map_and_matrix(self) -> None:
        self.assertIn("'admin_bar'           => 'bar.manage',", _read("includes/auth.php"))
        csv = (ROOT / "dev_and_test" / "tests" / "rbac_matrix.csv").read_text(encoding="utf-8")
        self.assertIn("service,Personal#26,admin_bar,200", csv)
        self.assertIn("kasse,Personal#26,admin_bar,403", csv)
        self.assertIn("admin@cinehaus.local,ADMIN_PASS,admin_bar,200", csv)

    def test_api_case(self) -> None:
        api = _read("api/index.php")
        self.assertIn("case 'bar':", api)
        self.assertIn("'getraenke' => $getraenke", api)

    def test_icon_wave(self) -> None:
        self.assertIn("'cocktail' =>", _read("tools/icon_generator.php"))
        self.assertIn('id="icon-cocktail"', _read("assets/img/icons/sprite.svg"))
        self.assertIn('"cocktail"', _read("assets/img/icons/icons.json"))
        self.assertTrue((APP / "assets/img/icons/cocktail.svg").exists())

    def test_mvc_files_and_csrf(self) -> None:
        for rel in (
            "pages/bar.php", "controllers/bar.php", "views/bar.php",
            "pages/admin_bar.php", "controllers/admin_bar.php", "views/admin_bar.php",
        ):
            self.assertTrue((APP / rel).exists(), rel)
        ctrl = _read("controllers/bar.php")
        self.assertIn("csrf_verify", ctrl)
        self.assertIn("bar_lounge_slots()", ctrl)
        self.assertIn("bar_vip_banner()", ctrl)
        admin_ctrl = _read("controllers/admin_bar.php")
        self.assertIn("csrf_verify", admin_ctrl)
        self.assertIn("in_array($status, ['prepared', 'delivered', 'cancelled'], true)", admin_ctrl)
        self.assertIn("empty($inAdminShell)", _read("views/admin_bar.php"))

    def test_line_cap_new_files(self) -> None:
        for rel in (
            "includes/bar.php", "controllers/bar.php", "views/bar.php",
            "controllers/admin_bar.php", "views/admin_bar.php",
        ):
            count = len(_read(rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 lines ({count})")


class PosBarQueueTest(unittest.TestCase):
    def test_pos_bar_queue_partial_and_controller(self) -> None:
        self.assertTrue((APP / "views/_pos_bar_queue.php").exists())
        ctrl = _read("controllers/admin_pos.php")
        self.assertIn("$posVorbestellungen", ctrl)
        self.assertIn("FROM BarPreorder p", ctrl)
        self.assertIn("WHERE p.status IN ('requested','prepared')", ctrl)
        view = _read("views/admin_pos.php")
        self.assertIn("_pos_bar_queue.php", view)
        pq = _read("views/_pos_bar_queue.php")
        self.assertIn("read-only", pq)
        self.assertIn("seite('admin_bar')", pq)

    def test_admin_pos_split_under_cap(self) -> None:
        for rel in ("views/admin_pos.php", "views/_pos_filmselect.php",
                    "views/_pos_snacks.php", "views/_pos_bar_queue.php",
                    "controllers/admin_pos.php"):
            count = len(_read(rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 ({count})")
        view = _read("views/admin_pos.php")
        self.assertIn("require __DIR__ . '/_pos_filmselect.php';", view)
        self.assertIn("require __DIR__ . '/_pos_snacks.php';", view)


if __name__ == "__main__":
    unittest.main()
