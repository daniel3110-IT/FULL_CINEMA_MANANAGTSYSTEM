#!/usr/bin/env python3
"""
Static wiring tests for Rev. 81 — navigation cleanup + POS configuration persistence.

No PHP runtime / database required — asserts cross-file consistency:

  - NAV:   the Gruppenkino link is gone from the public main navigation; the
           public route ?seite=gruppenkino stays registered (reachable by URL).
  - CACHE: app/cache/ ships with the repo (.gitkeep) and the Docker image creates
           it, so the POS configuration save has a writable directory.

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev81_static.py' -v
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


class Rev81NavCleanupTest(unittest.TestCase):
    """Gruppenkino is no longer part of the public main navigation."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.header = read("includes/header.php")
        cls.index = read("index.php")

    def test_gruppenkino_link_removed_from_nav(self) -> None:
        self.assertNotIn("'gruppenkino'  =>", self.header)
        self.assertNotIn("__t('Gruppenkino', 'Group cinema')", self.header)

    def test_gruppenkino_route_still_registered(self) -> None:
        self.assertIn("case Gruppenkino          = 'gruppenkino';", self.index)
        self.assertIn("self::Gruppenkino        => 'Gruppenkino", self.index)


class Rev81PosConfigCacheTest(unittest.TestCase):
    """app/cache/ is shipped + created by the image so the save can succeed."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.ctrl = read("controllers/admin_pos_config.php")

    def test_cache_dir_ships_with_repo(self) -> None:
        self.assertTrue((KINO / "cache" / ".gitkeep").is_file())

    def test_dockerfile_creates_cache_dir(self) -> None:
        dockerfile = (ROOT / "Dockerfile").read_text(encoding="utf-8")
        self.assertIn("/var/www/html/app/cache", dockerfile)

    def test_controller_checks_writability_and_logs(self) -> None:
        self.assertIn("&& is_writable($dir)", self.ctrl)
        self.assertIn("error_log('[admin_pos_config]", self.ctrl)
        self.assertIn("app/cache", self.ctrl)


class Rev81CssCacheBustTest(unittest.TestCase):
    """The design-system chain is versioned per file — no pinned ?v import chain."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.header = read("includes/header.php")
        cls.assets = read("includes/assets.php")
        cls.entry_css = read("assets/css/cinehaus.css")
        cls.components = read("assets/css/components.css")
        cls.css_dir = KINO / "assets" / "css"

    def test_no_pinned_import_chain(self) -> None:
        # Rev. 81: app/.htaccess serves CSS with max-age=604800 — a pinned
        # `@import …?v=72` kept changed files stale in the browser.
        self.assertNotIn("@import url(", self.entry_css)
        self.assertNotIn("?v=72", self.entry_css)

    def test_every_stylesheet_is_versioned_by_filemtime(self) -> None:
        self.assertIn("require_once __DIR__ . '/assets.php';", self.header)
        self.assertGreaterEqual(self.header.count("<?= css_links() ?>"), 2)
        self.assertIn("filemtime", self.assets)

    def test_chain_is_complete_and_ordered(self) -> None:
        kette = self.assets[self.assets.index("function css_kette"):self.assets.index("function css_links")]
        erwartet = ["fonts.css", "tokens.css", "base.css", "layout.css", "components.css",
                    "chat.css", "utilities.css", "seating_chart.css", "luxury.css"]
        positionen = [kette.index(name) for name in erwartet]
        self.assertEqual(positionen, sorted(positionen))
        for name in erwartet + ["cinehaus.css"]:
            self.assertTrue((self.css_dir / name).is_file(), name)

    def test_tab_styles_exist_in_components_css(self) -> None:
        for selector in (".ch-tabs", ".ch-tab", ".ch-tab--active"):
            self.assertIn(selector, self.components)


class Rev81GruppenkinoAccountTest(unittest.TestCase):
    """Gruppenkino moved into Mein Konto — tab, extended actions, all collapsible."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.ctrl = read("controllers/account.php")
        cls.helper = read("includes/account_gruppenkino.php")
        cls.shell = read("views/account.php")
        cls.tab_view = read("views/account/gruppenkino.php")
        cls.buchungen = read("views/account/buchungen.php")
        cls.public_ctrl = read("controllers/gruppenkino.php")

    def test_gruppenkino_tab_wired(self) -> None:
        self.assertIn("'gruppenkino'", self.ctrl)
        self.assertIn("tab=gruppenkino", self.shell)
        self.assertTrue((KINO / "views" / "account" / "gruppenkino.php").is_file())

    def test_all_account_group_actions_delegated(self) -> None:
        for aktion in ("gruppe_anlegen", "gruppe_beitreten", "gruppe_reservieren",
                       "gruppe_zahlen", "gruppe_verlassen", "gruppe_stornieren"):
            self.assertIn(aktion, self.helper)
        # controller whitelists the same set and delegates to the helper
        for aktion in ("gruppe_verlassen", "gruppe_stornieren"):
            self.assertIn(aktion, self.ctrl)
        self.assertIn("account_gruppenkino_aktion(", self.ctrl)
        self.assertIn("account_gruppenkino_daten(", self.ctrl)

    def test_extended_actions_exist(self) -> None:
        self.assertIn("function account_gruppe_verlassen(", self.helper)
        self.assertIn("function account_gruppe_stornieren(", self.helper)
        self.assertIn("DELETE FROM GruppenSitz", self.helper)
        self.assertIn("Offener Platz", self.helper)

    def test_group_tab_is_collapsible(self) -> None:
        self.assertGreaterEqual(self.tab_view.count("<details"), 4)
        self.assertGreaterEqual(self.tab_view.count("<summary class=\"ch-card__title\">"), 3)
        self.assertIn('id="gk-meine"', self.tab_view)
        self.assertIn('id="gk-erstellen"', self.tab_view)
        self.assertIn('id="gk-beitreten"', self.tab_view)

    def test_buchungen_all_collapsible_and_lists_groups(self) -> None:
        self.assertIn('id="bk-reservierungen"', self.buchungen)
        self.assertIn('id="bk-gruppen"', self.buchungen)
        self.assertGreaterEqual(self.buchungen.count("<details"), 4)
        self.assertIn("tab=gruppenkino", self.buchungen)

    def test_public_route_redirects_logged_in_to_account(self) -> None:
        self.assertIn("tab=gruppenkino", self.public_ctrl)
        self.assertIn("umleitung($gkZiel)", self.public_ctrl)


class Rev81LdapManualConfigTest(unittest.TestCase):
    """LDAP: container/env auto-config stays, manual config via admin UI added."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.cfg = read("includes/ldap_config.php")
        cls.client = read("includes/ldap_client.php")
        cls.ctrl = read("controllers/admin_nextcloud.php")
        cls.partial = read("views/_admin_nextcloud_ldap.php")
        cls.view = read("views/admin_nextcloud.php")
        cls.login = read("controllers/login.php")
        cls.auth = read("includes/auth_ldap.php")

    def test_resolver_manual_overrides_env(self) -> None:
        self.assertIn("function ldap_konfig(", self.cfg)
        self.assertIn("function ldap_env_standard(", self.cfg)
        self.assertIn("ldap_manuell_aktiv", self.cfg)
        self.assertIn("ldap_konfig()", self.client)
        self.assertIn("function ldap_manuell_werte(", self.cfg)

    def test_active_is_tri_state_and_gates_use_it(self) -> None:
        self.assertIn("function ldap_ist_aktiv(", self.cfg)
        self.assertIn("function ldap_aktiv_quelle(", self.cfg)
        self.assertIn("ldap_ist_aktiv()", self.auth)
        self.assertIn("ldap_ist_aktiv()", self.login)
        self.assertNotIn("integration_enabled('ldap')", self.auth)
        self.assertNotIn("integration_guard('ldap')", self.client)

    def test_bind_password_is_stored_encrypted(self) -> None:
        self.assertIn("secret_verschluesseln", self.ctrl)
        self.assertIn("secret_maskieren", self.ctrl)
        self.assertIn("ldap_bind_pass", self.ctrl)

    def test_admin_form_and_actions(self) -> None:
        self.assertIn("ldap_konfiguration_speichern", self.ctrl)
        self.assertIn("ldap_test", self.ctrl)
        for feld in ("ldap_host", "ldap_port", "ldap_base_dn", "ldap_bind_dn",
                     "ldap_bind_pass", "ldap_mail_domain", "ldap_manuell_aktiv",
                     "ldap_aktiv"):
            self.assertIn(feld, self.partial)
        self.assertIn("_admin_nextcloud_ldap.php", self.view)

    def test_dn_validation_helper(self) -> None:
        self.assertIn("function ldap_dn_gueltig(", self.cfg)
        self.assertIn("ldap_dn_gueltig($ldapBase)", self.ctrl)


class Rev81ScheduleSortAndLinksTest(unittest.TestCase):
    """Kinoplan sort control at the top + resolvable external-system links."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.sched_ctrl = read("controllers/admin_schedule.php")
        cls.sched_view = read("views/admin_schedule.php")
        cls.helper = read("includes/schedule_helpers.php")
        cls.links = read("includes/external_links.php")
        cls.links_ctrl = read("controllers/admin_saas_links.php")
        cls.links_view = read("views/admin_saas_links.php")

    def test_sort_whitelist_drives_order_by(self) -> None:
        self.assertIn("function schedule_sortierung(", self.helper)
        for col in ("'datum'", "'uhrzeit'", "'saal'", "'film'", "'special'"):
            self.assertIn(col, self.helper)
        self.assertIn("$orderSql = $sortierung['order'];", self.sched_ctrl)
        self.assertIn("' ORDER BY ' . $orderSql", self.sched_ctrl)

    def test_sort_is_part_of_cache_key(self) -> None:
        self.assertIn("$filterSaal, $filterFilm, date('Y-m-d'), $sortBy, $sortDir",
                      self.sched_ctrl)

    def test_sort_controls_in_top_filter_bar(self) -> None:
        self.assertIn('name="sort"', self.sched_view)
        self.assertIn('name="dir"', self.sched_view)
        self.assertIn("$sortOptionen", self.sched_view)

    def test_multi_hall_badges_sorted(self) -> None:
        self.assertIn("strcmp((string)$a['titel'], (string)$b['titel'])", self.helper)
        self.assertIn("schedule_mehrsaal_badges($plan)", self.sched_ctrl)

    def test_external_link_falls_back_to_konfiguration(self) -> None:
        self.assertIn("konfiguration(strtolower($m[1]), '')", self.links)
        self.assertIn("function externer_link_variablen(", self.links)

    def test_external_systems_cross_links(self) -> None:
        self.assertIn("darfExterneServices", self.links_ctrl)
        self.assertIn("ist_ldap_benutzer()", self.links_ctrl)
        self.assertIn("seite('admin_nextcloud')", self.links_view)
        self.assertIn("seite('admin_portale')", self.links_view)


if __name__ == "__main__":
    unittest.main()
