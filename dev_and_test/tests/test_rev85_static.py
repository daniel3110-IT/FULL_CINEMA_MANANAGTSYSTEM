"""Rev. 85 static wiring tests (schema, i18n, LDAP DIT, orchestrator, seeds)."""
import pathlib
import unittest

ROOT = pathlib.Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def read(rel):
    return (ROOT / rel).read_text(encoding="utf-8", errors="ignore")


class Rev85SchemaTest(unittest.TestCase):
    def test_new_tables_present(self):
        sql = read("app/sql/cinehausdb.sql")
        for t in ["departments", "department_permissions", "service_instances",
                  "service_endpoints", "service_sync_logs", "imdb_records", "showtime_editions",
                  "fanshop_items", "fanshop_orders", "fanshop_order_items", "document_templates", "organizations"]:
            self.assertIn(f"CREATE TABLE IF NOT EXISTS `{t}`", sql, t)

    def test_departments_and_roles_seeded(self):
        sql = read("app/sql/cinehausdb.sql")
        self.assertIn("dept_executive_admin_backoffice", sql)
        self.assertIn("dept_tech_facility_safety", sql)
        # Rev. 92: 60 granular roles consolidated into 16 operational roles.
        self.assertIn("(1,'cinema_management'", sql)
        self.assertIn("(16,'safety_security_haccp'", sql)
        self.assertIn("'facility_logistics'", sql)

    def test_showtime_editions_and_templates(self):
        sql = read("app/sql/cinehausdb.sql")
        for key in ["2d_de", "ov", "omu", "omeu", "hoerfilm", "cc", "3d", "4d", "imax", "atmos"]:
            self.assertIn(f"'{key}'", sql)
        self.assertIn("booking_confirmation", sql)
        self.assertIn("invoice_standard", sql)
        self.assertIn("voucher_standard", sql)


class Rev85I18nTest(unittest.TestCase):
    def test_dictionary_and_resolver(self):
        d = read("app/includes/i18n_dictionary.php")
        self.assertIn("function t_dict", d)
        self.assertIn("'dietary'", d)
        self.assertIn("'allergen'", d)
        i18n = read("app/includes/i18n.php")
        self.assertIn("function localized_field", i18n)
        self.assertTrue((ROOT / "app/views/_lang_switcher.php").is_file())


class Rev85IamTest(unittest.TestCase):
    def test_union_engine_and_routes(self):
        auth = read("app/includes/auth.php")
        self.assertIn("department_permissions", auth)
        self.assertIn("UNION", auth)
        for r in ["admin_iam", "admin_services", "admin_fanshop", "admin_templates",
                  "admin_halltech", "admin_imdb", "admin_organizations"]:
            self.assertIn(f"'{r}'", auth)

    def test_ldif_generated_counts(self):
        g = ROOT / "dev_and_test/docker_containers/ldap/generated"
        self.assertTrue((g / "15_departments_01.ldif").is_file())
        self.assertTrue((g / "16_roles_01.ldif").is_file())
        people = 0
        for f in list(g.glob("20_staff_fixed_*.ldif")) + list(g.glob("21_emp_*.ldif")):
            people += f.read_text(encoding="utf-8").count("dn: uid=")
        self.assertEqual(people, 253)
        roles_txt = (g / "16_roles_01.ldif").read_text(encoding="utf-8")
        # Rev. 92: 60 granular roles consolidated into 16 operational roles.
        self.assertEqual(roles_txt.count("dn: cn="), 16)


class Rev85LibsTest(unittest.TestCase):
    def test_core_libs(self):
        for f in ["app/includes/hall_tech.php", "app/includes/imdb_lookup.php",
                  "app/includes/integration_orchestrator.php", "app/includes/sync/sync_common.php",
                  "app/includes/sync/nextcloud_sync.php", "app/includes/sync/dolibarr_sync.php",
                  "app/includes/sync/invoiceninja_sync.php", "app/includes/sync/mail_group_sync.php",
                  "app/includes/sync/teamchat_sync.php"]:
            self.assertTrue((ROOT / f).is_file(), f)
        self.assertIn("validate_edition_for_hall", read("app/includes/hall_tech.php"))
        self.assertIn("movie_search_instant", read("app/includes/imdb_lookup.php"))
        self.assertIn("integration_orchestrator_run", read("app/includes/integration_orchestrator.php"))


class Rev85SeedSuiteTest(unittest.TestCase):
    def test_seed_modules(self):
        for f in ["dev_and_test/tes_seed/seed_rev85.php", "dev_and_test/tes_seed/seed_rev85/_common.php",
                  "dev_and_test/tes_seed/seed_rev85/ldap_staff.php", "dev_and_test/tes_seed/seed_rev85/customers_orgs.php",
                  "dev_and_test/tes_seed/seed_rev85/fnb_catalog.php", "dev_and_test/tes_seed/seed_rev85/fanshop.php",
                  "dev_and_test/tes_seed/seed_rev85/movies_imdb.php", "dev_and_test/tes_seed/seed_rev85/news_events.php",
                  "dev_and_test/tes_seed/seed_rev85/hall_tech.php"]:
            self.assertTrue((ROOT / f).is_file(), f)

    def test_file_cap(self):
        for f in list((APP / "cli").glob("seed_rev85/*.php")) + [APP / "cli/seed_rev85.php"]:
            n = len(f.read_text(encoding="utf-8").splitlines())
            self.assertLess(n, 550, str(f))


if __name__ == "__main__":
    unittest.main()
