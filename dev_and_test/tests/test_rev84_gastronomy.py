"""Rev. 84 S2 — gastronomy & restaurant domain (static gates)."""

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class GastronomySchemaTest(unittest.TestCase):
    def setUp(self) -> None:
        self.sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")

    def test_tables_exist_guarded(self) -> None:
        for table in ("menu_items", "menu_plans", "dining_tables", "table_reservations"):
            self.assertIn(f"CREATE TABLE IF NOT EXISTS `{table}`", self.sql)

    def test_hall_enum_includes_club(self) -> None:
        self.assertIn("enum('gross','klein','imax','lounge','club')", self.sql)
        self.assertIn("''gross'',''klein'',''imax'',''lounge'',''club''", self.sql)

    def test_halls_10_to_15_seeded(self) -> None:
        self.assertIn("(15, 'Member Club',       'club',   '2D')", self.sql)
        self.assertIn("SELECT r.seat_row, sp.seat_column, 10,", self.sql)
        self.assertIn("SELECT 11 AS ID_Saal UNION ALL SELECT 12", self.sql)
        self.assertIn("UNION ALL SELECT 15)", self.sql)

    def test_record_mode_on_reservations(self) -> None:
        start = self.sql.index("CREATE TABLE IF NOT EXISTS `TableReservation`")
        block = self.sql[start:start + 2000]
        self.assertIn("record_mode", block)
        self.assertIn("enum('prod','dev','sim')", block)

    def test_config_keys(self) -> None:
        self.assertIn("'gastro_kitchen_open'", self.sql)
        self.assertIn("'gastro_lounge_upgrade_price'", self.sql)

    def test_seed_bands(self) -> None:
        self.assertIn("INSERT IGNORE INTO `MenuItem`", self.sql)
        self.assertIn("(1, 'starters', 'Rinder-Carpaccio'", self.sql)
        self.assertIn("(15, 'kids'", self.sql)
        self.assertIn("Cinema-Dinner Classic", self.sql)
        self.assertIn("INSERT IGNORE INTO `DiningTable`", self.sql)

    def test_permission_seed(self) -> None:
        # Rev. 92: consolidated union seeds (previously role-ID 1 + 5).
        self.assertIn("(1,'restaurant.manage')", self.sql)
        self.assertIn("(4,'restaurant.manage')", self.sql)


class GastronomyLibTest(unittest.TestCase):
    def setUp(self) -> None:
        self.lib = _read("includes/gastronomy.php")

    def test_functions_defined(self) -> None:
        for fn in (
            "gastro_kategorien", "gastro_menu_items", "gastro_menu_plans",
            "gastro_kitchen_status", "gastro_lounge_upgrade",
            "gastro_inservice_hall_allowed", "gastro_dinner_total",
            "gastro_screenings", "gastro_reservation_slots",
            "gastro_time_slots_for", "gastro_reservation_create",
        ):
            self.assertIn(f"function {fn}(", self.lib)

    def test_inseat_by_hall_type(self) -> None:
        self.assertIn("in_array($typ, ['lounge', 'club'], true)", self.lib)
        self.assertIn("SELECT Typ FROM Saal WHERE ID_Saal = ?", self.lib)

    def test_server_side_pricing(self) -> None:
        self.assertIn("gastro_lounge_upgrade()", self.lib)
        self.assertIn("round($gesamt, 2)", self.lib)

    def test_reservation_validation(self) -> None:
        self.assertIn("FILTER_VALIDATE_EMAIL", self.lib)
        self.assertIn("$party < 1 || $party > 12", self.lib)
        self.assertIn("in_array($area, ['restaurant', 'bar', 'lounge'], true)", self.lib)
        self.assertIn("function_exists('record_mode')", self.lib)
        self.assertIn("audit('tischreservierung_angelegt'", self.lib)

    def test_degrade_on_missing_tables(self) -> None:
        self.assertGreaterEqual(self.lib.count("catch (Throwable)"), 5)


class GastronomyRoutesTest(unittest.TestCase):
    def test_enum_and_alias(self) -> None:
        index = _read("index.php")
        self.assertIn("case Gastronomie      = 'gastronomie';", index)
        self.assertIn("self::Gastronomie", index)
        self.assertIn("'restaurant' => 'gastronomie',", index)
        self.assertIn("'admin_restaurant',", index)

    def test_app_mode_allowlist(self) -> None:
        self.assertIn("'gastronomie',", _read("includes/app_mode.php"))

    def test_nav_entries(self) -> None:
        # Rev. 88: gastronomy lives in the top-level "Gastronomie" dropdown;
        # the restaurant entry is labelled "Restaurant".
        self.assertIn("'gastronomie' => [__t('Restaurant', 'Restaurant'), 'drink'],",
                      _read("includes/header.php"))
        self.assertIn("seite('gastronomie')", _read("includes/footer.php"))
        self.assertIn("'admin_restaurant' =>", _read("includes/management_nav.php"))

    def test_rbac_map(self) -> None:
        self.assertIn("'admin_restaurant'    => 'restaurant.manage',",
                      _read("includes/auth.php"))

    def test_rbac_matrix_rows(self) -> None:
        csv = (ROOT / "dev_and_test" / "tests" / "rbac_matrix.csv").read_text(encoding="utf-8")
        self.assertIn("service,Personal#26,admin_restaurant,200", csv)
        self.assertIn("kasse,Personal#26,admin_restaurant,403", csv)
        self.assertIn("admin@cinehaus.local,ADMIN_PASS,admin_restaurant,200", csv)

    def test_api_endpoint(self) -> None:
        self.assertIn("case 'gastronomie':", _read("api/index.php"))
        self.assertIn("'speisekarte' => $speisen", _read("api/index.php"))

    def test_mvc_files_and_csrf(self) -> None:
        for rel in (
            "pages/gastronomie.php", "controllers/gastronomie.php", "views/gastronomie.php",
            "pages/admin_restaurant.php", "controllers/admin_restaurant.php",
            "views/admin_restaurant.php", "assets/js/gastronomie.js",
        ):
            self.assertTrue((APP / rel).exists(), rel)
        ctrl = _read("controllers/gastronomie.php")
        self.assertIn("csrf_verify", ctrl)
        self.assertIn("gastro_time_slots_for($schid)", ctrl)
        self.assertIn("'slot_start'   => $slot['start'],", ctrl)
        self.assertIn("csrf_verify", _read("controllers/admin_restaurant.php"))
        self.assertIn("ch-scope-lux", _read("views/gastronomie.php"))
        self.assertIn("empty($inAdminShell)", _read("views/admin_restaurant.php"))

    def test_line_cap_new_files(self) -> None:
        for rel in (
            "includes/gastronomy.php", "controllers/gastronomie.php",
            "views/gastronomie.php", "controllers/admin_restaurant.php",
            "views/admin_restaurant.php", "assets/js/gastronomie.js",
        ):
            count = len(_read(rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 lines ({count})")


if __name__ == "__main__":
    unittest.main()