"""Rev. 88 — Dolibarr gastronomy catalog + unified accordion UI (static gates)."""

import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class DolibarrClientTest(unittest.TestCase):
    def setUp(self) -> None:
        self.lib = _read("includes/dolibarr_gastro.php")

    def test_functions_defined(self) -> None:
        for fn in (
            "dolibarr_gastro_config", "dolibarr_gastro_available",
            "dolibarr_cache_dir", "dolibarr_cache_read", "dolibarr_cache_write",
            "dolibarr_cache_clear", "dolibarr_http", "dolibarr_parse_product_text",
        ):
            self.assertIn(f"function {fn}(", self.lib)

    def test_env_and_flag_contract(self) -> None:
        for token in ("DOLIBARR_URL", "DOLIBARR_API_KEY", "DOLIBARR_CACHE_TTL",
                      "CINEHAUS_INTEGRATION_DOLIBARR", "erp_dolibarr"):
            self.assertIn(token, self.lib)
        self.assertIn("DOLAPIKEY: ", self.lib)

    def test_cache_ttl_and_clear(self) -> None:
        self.assertIn("const DOLIBARR_DEFAULT_TTL = 300;", self.lib)
        self.assertIn("'ttl' => max(30,", self.lib)
        self.assertIn("glob(dolibarr_cache_dir() . '/*.json')", self.lib)
        self.assertIn("/../cache/dolibarr", self.lib)

    def test_no_curl_close_deprecated(self) -> None:
        self.assertNotIn("curl_close(", self.lib)

    def test_tag_parser(self) -> None:
        self.assertIn("stripos($trim, 'Tags:')", self.lib)
        self.assertIn("stripos($trim, 'Allergene:')", self.lib)
        self.assertIn("in_array('vegan', $dietary, true)", self.lib)


class CatalogAssemblyTest(unittest.TestCase):
    def setUp(self) -> None:
        self.lib = _read("includes/gastro_catalog.php")

    def test_functions_defined(self) -> None:
        for fn in (
            "gastro_catalog_scopes", "gastro_scope_pills", "gastro_catalog_load",
            "gastro_catalog_from_dolibarr", "gastro_catalog_fetch",
            "gastro_catalog_fetch_products", "gastro_catalog_normalize_product",
            "gastro_catalog_fallback", "gastro_catalog_fallback_restaurant",
            "gastro_catalog_fallback_bar", "gastro_catalog_fallback_snacks",
        ):
            self.assertIn(f"function {fn}(", self.lib)

    def test_scope_tree_complete(self) -> None:
        for label in ("CineHouse_Restaurant", "CineHouse_Bar", "CineHouse_Snacks",
                      "Vorspeisen", "Hauptgänge", "Vegan / Plant-Based",
                      "Signature Cocktails", "Weine & Champagner", "Bar-Snacks",
                      "Popcorn & Nachos", "Süßwaren & Eis", "Bier & Cider",
                      "Kino-Sparmenüs"):
            self.assertIn(label, self.lib)

    def test_cache_first_then_fallback(self) -> None:
        self.assertIn("dolibarr_cache_read($cacheKey)", self.lib)
        self.assertIn("dolibarr_cache_write($cacheKey", self.lib)
        self.assertIn("'source'     => 'db'", self.lib)
        self.assertIn("cache_clear", self.lib)
        self.assertIn("hat_rolle('mgmt')", self.lib)

    def test_db_fallback_uses_domain_libs(self) -> None:
        self.assertIn("gastro_menu_items()", self.lib)
        self.assertIn("bar_drinks()", self.lib)
        self.assertIn("snacks_aktive_gruppieren()", self.lib)

    def test_line_cap(self) -> None:
        count = len(self.lib.splitlines())
        self.assertLessEqual(count, 350, f"gastro_catalog.php exceeds 350 ({count})")


class SeederTest(unittest.TestCase):
    def setUp(self) -> None:
        self.seed = (ROOT / "scripts" / "seed_dolibarr_gastro.php").read_text(encoding="utf-8")
        self.data = (ROOT / "scripts" / "seed_dolibarr_gastro_data.php").read_text(encoding="utf-8")

    def test_pos_fields(self) -> None:
        for token in ("'type'            => 0", "'status'          => 1",
                      "'status_buy'      => 1", "'price_base_type' => 'TTC'", "'tva_tx'"):
            self.assertIn(token, self.seed)

    def test_idempotency_and_modes(self) -> None:
        self.assertIn("existing products scanned", self.seed)
        self.assertIn("--dry-run", self.seed)
        self.assertIn("--clear-cache", self.seed)
        self.assertIn("KINO_API_TOKEN", self.seed)
        self.assertIn("hash_equals", self.seed)

    def test_500_products_across_15_subcategories(self) -> None:
        counts = [int(x) for x in re.findall(r"'count' => (\d+)", self.data)]
        self.assertEqual(len(counts), 15)
        self.assertEqual(sum(counts), 500)
        self.assertEqual(len(re.findall(r"'names' =>", self.data)), 15)
        self.assertEqual(len(re.findall(r"'variants' =>", self.data)), 15)
        for prefix in ("RES-VOR", "RES-HAU", "RES-DES", "RES-VEG", "RES-KID",
                       "BAR-SIG", "BAR-KLA", "BAR-WEI", "BAR-ALK", "BAR-SNA",
                       "SNK-POP", "SNK-SUE", "SNK-SOF", "SNK-BIE", "SNK-SPA"):
            self.assertIn(f"'prefix' => '{prefix}'", self.data)

    def test_vat_rates_19_7(self) -> None:
        self.assertIn("'vat' => 7", self.data)
        self.assertIn("'vat' => 19", self.data)

    def test_line_cap(self) -> None:
        for name, src in (("seeder", self.seed), ("seeder data", self.data)):
            count = len(src.splitlines())
            self.assertLessEqual(count, 350, f"{name} exceeds 350 ({count})")


class CatalogViewTest(unittest.TestCase):
    def setUp(self) -> None:
        self.partial = _read("views/gastro_catalog.php")
        self.js = _read("assets/js/gastronomie.js")
        self.css = _read("assets/css/cinehouse.css")

    def test_accordion_markup_and_controls(self) -> None:
        for token in ("data-gastro-catalog", "data-gastro-filter", "data-gastro-search",
                      "data-gastro-sort", "data-gastro-acc", "data-gastro-acc-toggle",
                      "data-gastro-acc-body", "data-gastro-acc-count", "data-gastro-item",
                      "aria-expanded", "ch-acc__chevron"):
            self.assertIn(token, self.partial)
        for token in ("Preis aufsteigend", "Preis absteigend", "Name A–Z", "Empfehlung"):
            self.assertIn(token, self.partial)

    def test_js_collapsed_default_and_smart_filter(self) -> None:
        self.assertIn("Initial state: every category accordion is collapsed", self.js)
        self.assertIn("setOpen(acc, false)", self.js)
        self.assertIn("acc.hidden = visible === 0", self.js)    # hide empty categories
        self.assertIn("countTpl.replace('%d'", self.js)         # count badge update
        self.assertIn("setOpen(acc, visible > 0)", self.js)     # auto-expand matches
        self.assertIn("localeCompare", self.js)                 # name A-Z sort

    def test_views_use_catalog_partial_and_split_hero(self) -> None:
        for rel in ("views/gastronomie.php", "views/bar.php", "views/snacks.php"):
            src = _read(rel)
            self.assertIn("gastro_catalog.php", src, rel)
            self.assertIn("ch-hero--split", src, rel)
            self.assertIn("gastronomie.js", src, rel)
        self.assertNotIn("Für diese Woche", _read("views/snacks.php"))

    def test_controllers_load_catalog(self) -> None:
        for rel, scope in (("controllers/gastronomie.php", "restaurant"),
                           ("controllers/bar.php", "bar"),
                           ("controllers/snacks.php", "snacks")):
            src = _read(rel)
            self.assertIn(f"gastro_catalog_load('{scope}')", src, rel)
            self.assertIn(f"gastro_scope_pills('{scope}')", src, rel)

    def test_css_block(self) -> None:
        for token in (".ch-hero--split", ".ch-acc__head", ".ch-gastro-grid",
                      ".ch-gastro-price", "repeat(2, minmax(0, 1fr))"):
            self.assertIn(token, self.css)
        self.assertIn(".ch-footer a.is-active", self.css)


class NavigationTest(unittest.TestCase):
    def test_header_gastro_dropdown(self) -> None:
        header = _read("includes/header.php")
        self.assertIn("$gastroNav = [", header)
        self.assertIn("__t('Gastronomie', 'Gastronomy')", header)
        self.assertIn("'gastronomie' => [__t('Restaurant', 'Restaurant'), 'drink'],", header)
        self.assertIn("'bar' => [__t('Bar & Lounge', 'Bar & Lounge'), 'cocktail'],", header)
        self.assertIn("'snacks' => [__t('Snacks & Getränke', 'Snacks & Drinks'), 'popcorn'],", header)
        self.assertIn("$gastroAktiv ? 'open'", header)

    def test_footer_active_state(self) -> None:
        footer = _read("includes/footer.php")
        self.assertIn('aria-current="page"', footer)
        self.assertIn("$fa('gastronomie')", footer)
        self.assertIn("$fa('bar')", footer)
        self.assertIn("$fa('snacks')", footer)

    def test_routes_unchanged(self) -> None:
        index = _read("index.php")
        self.assertIn("case Gastronomie      = 'gastronomie';", index)
        self.assertIn("'restaurant' => 'gastronomie',", index)
        self.assertIn("case Bar              = 'bar';", index)
        self.assertIn("case Snacks               = 'snacks';", index)


class DocsAndEnvTest(unittest.TestCase):
    def test_env_example(self) -> None:
        env = (ROOT / ".env.example").read_text(encoding="utf-8")
        for key in ("DOLIBARR_URL", "DOLIBARR_CACHE_TTL", "CINEHAUS_INTEGRATION_DOLIBARR"):
            self.assertIn(key, env)

    def test_documentation_present(self) -> None:
        doc = (ROOT / "docs/01_project_topics/07_Cinema_Domain_and_Features"
               / "06_dolibarr_gastro_integration.md")
        self.assertTrue(doc.is_file())
        text = doc.read_text(encoding="utf-8")
        for token in ("DOLIBARR_URL", "TakePOS", "500", "cache", "Accordion",
                      "seed_dolibarr_gastro.php"):
            self.assertIn(token, text)
        wave = ROOT / "docs/01_project_topics/00_OPEN_TOPICS/Rev88_Gastronomy_Dolibarr"
        self.assertTrue((wave / "00_EXECUTION_PLAN.md").is_file())
        self.assertTrue((wave / "completion_report.md").is_file())
        gastro = (ROOT / "docs/01_project_topics/07_Cinema_Domain_and_Features"
                  / "05_gastronomy_bar_lounge.md").read_text(encoding="utf-8")
        self.assertIn("Rev. 88", gastro)


class GastroDemoSeederTest(unittest.TestCase):
    """Rev. 88 demo catalog: 174 DB records (band 7601+) incl. popcorn, grill & eat."""

    def setUp(self) -> None:
        self.seed = (ROOT / "app" / "cli" / "seed_gastro_demo.php").read_text(encoding="utf-8")
        self.d1 = (ROOT / "app" / "cli" / "seed_gastro_demo_data.php").read_text(encoding="utf-8")
        self.d2 = (ROOT / "app" / "cli" / "seed_gastro_demo_data2.php").read_text(encoding="utf-8")
        self.data = self.d1 + "\n" + self.d2

    def _rows(self, key: str) -> int:
        total = 0
        for src in (self.d1, self.d2):
            m = re.search(r"'%s' => \[(.*?)\n    \]," % key, src, re.S)
            if m:
                total += len(re.findall(r"^        \[", m.group(1), re.M))
        return total

    def test_files_and_guard(self) -> None:
        self.assertIn("PHP_SAPI !== 'cli'", self.seed)
        self.assertIn("seed_gastro_demo_data.php", self.seed)
        self.assertIn("seed_gastro_demo_data2.php", self.seed)
        self.assertIn("array_merge", self.seed)
        self.assertIn("beginTransaction", self.seed)
        self.assertIn("rollBack", self.seed)

    def test_idempotent_band_7601(self) -> None:
        for token in ("DELETE FROM Snack WHERE ID BETWEEN 7601 AND 7666",
                      "DELETE FROM MenuItem WHERE ID_MenuItem BETWEEN 7601 AND 7655",
                      "DELETE FROM BarDrink WHERE ID_BarDrink BETWEEN 7601 AND 7644",
                      "DELETE FROM MenuPlan WHERE ID_MenuPlan BETWEEN 7601 AND 7609",
                      "7601 + $i"):
            self.assertIn(token, self.seed)

    def test_record_counts_over_60(self) -> None:
        counts = [self._rows(k) for k in ("menu", "bar", "snack", "plans")]
        self.assertEqual(counts, [55, 44, 66, 9])
        self.assertGreaterEqual(sum(counts), 60)
        self.assertEqual(sum(counts), 174)

    def test_snack_variety_popcorn_grill_eat(self) -> None:
        self.assertIn("Popcorn Trüffel", self.data)
        self.assertIn("Popcorn Sweet & Salty", self.data)
        self.assertIn("Grillwurst im Brötchen", self.data)
        self.assertIn("Cheeseburger", self.data)
        self.assertIn("Nachos Supreme", self.data)
        for cat in ("getraenk", "snack", "essen", "special", "suesse", "eis", "menue"):
            self.assertIn(f"['{cat}',", self.data)

    def test_wired_into_seed_all_and_dietary(self) -> None:
        all_src = (ROOT / "app" / "cli" / "seed_all.php").read_text(encoding="utf-8")
        self.assertIn("'seed_gastro_demo.php'", all_src)
        self.assertIn("dietary_json", _read("includes/snacks.php"))
        self.assertIn("dietary_json", _read("includes/gastro_catalog.php"))

    def test_line_cap(self) -> None:
        for name, src in (("seed_gastro_demo.php", self.seed),
                          ("seed_gastro_demo_data.php", self.d1),
                          ("seed_gastro_demo_data2.php", self.d2)):
            count = len(src.splitlines())
            self.assertLessEqual(count, 350, f"{name} exceeds 350 ({count})")


class OpeningHoursTest(unittest.TestCase):
    """Rev. 88: official opening hours synced to knowledge base + footer config."""

    HOURS = "Mo–Do: 11:00–23:30 Uhr · Fr–Sa: 11:00–03:00 Uhr · So: 11:00–23:30 Uhr"
    NOTE = "Bei Special Events auch länger geöffnet – Infos dazu folgen immer frühzeitig vorab."

    def test_sql_seeds_and_guarded_updates(self) -> None:
        sql = (ROOT / "app" / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        self.assertIn(self.HOURS, sql)                       # WikiArtikel seed + config seed
        self.assertIn(self.NOTE, sql)
        self.assertGreaterEqual(sql.count(self.HOURS), 3)    # seed + UPDATE (wiki + config)
        self.assertIn(
            "AND `Inhalt` LIKE 'Das CINEHAUS ist täglich geöffnet: montags bis donnerstags von 14:00%'",
            sql,
        )
        self.assertIn("AND `Wert` = 'Mo–Fr 14:00–23:00 Uhr · Sa/So 12:00–23:30 Uhr", sql)

    def test_seed_knowledge_article_updated(self) -> None:
        src = (ROOT / "app" / "cli" / "seed_knowledge.php").read_text(encoding="utf-8")
        self.assertIn(self.HOURS, src)
        self.assertIn(self.NOTE, src)
        self.assertNotIn("montags bis donnerstags von 14:00 bis 23:00 Uhr", src)
        self.assertIn("WHERE ID_Wiki = 1", src)   # guarded refresh for existing DBs

    def test_footer_reads_config_key(self) -> None:
        footer = _read("includes/footer.php")
        self.assertIn("konfiguration('oeffnung_zeit_text'", footer)
        self.assertIn("id=\"oeffnungszeiten\"", footer)


if __name__ == "__main__":
    unittest.main()
