#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 63 member area + collections wave (S6–S13).
No PHP runtime / database required — asserts cross-file consistency:

  route enum <-> titles <-> shell routes <-> permission map <-> nav <-> title map
  API v2 route patterns <-> service helpers
  SQL Rev. 63 schema block (12 tables, 10 columns, toggle key)
  seeders + seed_all chain order
  member controller tabs <-> view partials
  group seat blocks wired into public + POS seat maps
  public nav links; OpenAPI v2 spec present

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev63_member_expansion_static.py' -v
"""

from __future__ import annotations

import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"


def read(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


class Rev63RoutingWiringTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.index = read("index.php")
        cls.auth = read("includes/auth.php")
        cls.mgmt_nav = read("includes/management_nav.php")
        cls.shell = read("includes/admin_panel_shell.php")
        cls.header = read("includes/header.php")

    def test_new_route_enums_and_titles(self) -> None:
        for case in ("'member'",
                     "'admin_loyalty_tiers'", "'admin_collections'"):
            self.assertIn(case, self.index, f"enum case missing: {case}")
        for title in ("Mein CineClub", "Treue-Stufen & Prämien"):
            self.assertIn(title, self.index, f"title entry missing: {title}")
        # Rev. 65 (OT-003): public collection/classics routes are removed —
        # the feature lives exclusively in the Filmarchiv (admin_films_archive).
        self.assertNotIn("= 'kollektionen';", self.index)
        self.assertNotIn("= 'klassiker';", self.index)

    def test_page_controller_view_files_exist(self) -> None:
        self.assertTrue((KINO / "pages/member.php").is_file())
        self.assertTrue((KINO / "controllers/member.php").is_file())
        self.assertTrue((KINO / "views/member.php").is_file())
        for route in ("admin_loyalty_tiers", "admin_collections"):
            for kind in ("pages", "controllers", "views"):
                self.assertTrue(
                    (KINO / kind / f"{route}.php").is_file(),
                    f"missing {kind}/{route}.php",
                )
        # Rev. 65 (OT-004): dead public collection MVC files were removed
        for route in ("kollektionen", "kollektion"):
            for kind in ("pages", "controllers", "views"):
                self.assertFalse(
                    (KINO / kind / f"{route}.php").exists(),
                    f"stale {kind}/{route}.php must be gone",
                )

    def test_admin_routes_fully_wired(self) -> None:
        expected = {"admin_loyalty_tiers": "loyalty.manage",
                    "admin_collections": "films.manage"}
        for route, recht in expected.items():
            # enum value + $adminShellRoutes entry => at least two occurrences
            self.assertGreaterEqual(self.index.count(f"'{route}'"), 2,
                                    f"{route} not in enum + $adminShellRoutes")
            self.assertRegex(self.auth, rf"'{route}'\s*=>\s*'{re.escape(recht)}'",
                             f"{route} must map to {recht} in seiten_recht_map()")
            # Rev. 65 (OT-004): the admin_collections nav entry was removed on
            # purpose (route stays for compatibility — see management_nav.php).
            if route != "admin_collections":
                self.assertIn(f"'{route}'", self.mgmt_nav, f"{route} missing in management_nav")
            self.assertRegex(self.shell, rf"'{route}'\s*=>",
                             f"{route} missing in titel_für_panel")

    def test_header_nav_links(self) -> None:
        # Rev. 65 (OT-003): no public collections/classics links in the main nav.
        self.assertNotIn("'kollektionen' =>", self.header)
        self.assertNotIn("'klassiker'", self.header)
        self.assertIn("seite('member')", self.header)
        # Rev. 65 (OT-002): the member link is gated by the role whitelist.
        # Rev. 84 (fixture sync): Rev. 80 replaced darf_mitgliederbereich()
        # with the strict active-membership check in the header.
        self.assertIn("hat_aktive_mitgliedschaft(benutzer_id())", self.header)


class Rev63ApiV2Test(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.v2 = read("api/v2.php")
        cls.actions = read("includes/member_actions.php") + read("includes/member_profile_lib.php")
        cls.group = read("includes/group_booking.php")
        cls.center = read("includes/member_center.php")

    def test_api_route_patterns_present(self) -> None:
        for pattern in ("members/(\\d+)/loyalty$", "loyalty/redeem", "members/(\\d+)/tier",
                        "digital-pass", "watchlist", "seat-preferences", "journal",
                        "/stats", "recommendations", "release-alerts",
                        "profile$", "group-bookings", "/join", "/reserve-seats",
                        "/pay-share", "/status"):
            self.assertIn(pattern, self.v2, f"API v2 route pattern missing: {pattern}")

    def test_service_helpers_defined(self) -> None:
        for fn in ("member_loyalty_uebersicht", "member_praemie_einloesen",
                   "member_merkliste_hinzufuegen", "member_merkliste_entfernen",
                   "member_sitzpraeferenz_speichern", "member_journal_speichern",
                   "member_journal_diagramme", "member_empfehlungen",
                   "member_release_alerts", "member_digital_pass",
                   "member_praeferenzen_speichern", "member_statistik"):
            self.assertIn(f"function {fn}(", self.actions, f"missing helper {fn}")
        for fn in ("gruppe_erstellen", "gruppe_details", "gruppe_beitreten",
                   "gruppe_sitze_reservieren", "gruppe_anteil_zahlen",
                   "gruppen_blockierte_sitze"):
            self.assertIn(f"function {fn}(", self.group, f"missing helper {fn}")
        for fn in ("treue_stufen", "treue_stufe_fuer_punkte", "mitgliedsnummer",
                   "mitglied_qr_berechnen", "mitglied_identitaet_sichern",
                   "merkliste_filme", "journal_statistik", "treue_rabatt_betrag"):
            self.assertIn(f"function {fn}(", self.center, f"missing helper {fn}")

    def test_group_seat_blocks_wired_into_seat_maps(self) -> None:
        # Rev. 68: the POS seat map builder moved to includes/pos_showtimes.php
        # (the standalone workspace no longer renders seats in admin_pos.php).
        for rel in ("controllers/seats.php", "includes/pos_showtimes.php"):
            self.assertIn("gruppen_blockierte_sitze(", read(rel),
                          f"{rel} must merge group seat blocks")
        self.assertIn("sitz_entsperren($voId, $frei)", self.group)

    def test_split_pay_ledger_row(self) -> None:
        self.assertIn("INSERT INTO Zahlung", self.group,
                      "split-pay share must write a Zahlung ledger row")


class Rev63SchemaAndSeedsTest(unittest.TestCase):
    TABLES = ("member_preferences", "loyalty_tiers", "loyalty_rewards", "member_rewards",
              "watchlist", "seat_preferences", "film_journal", "group_bookings",
              "group_participants", "group_seats", "film_collections", "collection_films")

    @classmethod
    def setUpClass(cls) -> None:
        cls.sql = (KINO / "sql/cinehausdb.sql").read_text(encoding="utf-8")
        cls.chain = read("cli/seed_all.php")

    def test_rev63_status_and_tables(self) -> None:
        self.assertIn("Rev. 63", self.sql)
        for table in self.TABLES:
            self.assertIn(f"CREATE TABLE IF NOT EXISTS `{table}`", self.sql,
                          f"missing table {table}")

    def test_rev63_columns_and_keys(self) -> None:
        for col in ("country", "preferred_hall_id", "favorite_genres", "language_preference",
                    "accessibility", "newsletter_opt_in", "push_opt_in",
                    "membership_id", "qr_membership_code"):
            self.assertIn(f"ADD COLUMN IF NOT EXISTS `{col}`", self.sql,
                          f"missing column {col}")
        # Rev. 65 (OT-001): LoyaltyTier uses the portable information_schema guard
        self.assertIn("COLUMN_NAME = 'loyalty_tier'", self.sql)
        self.assertIn("ADD COLUMN `LoyaltyTier`", self.sql)
        self.assertIn("UQ_Benutzer_MitgliederID", self.sql)
        self.assertIn("loyalty_tier_rabatt_aktiv", self.sql)

    def test_seeders_exist_and_chained_in_order(self) -> None:
        for seed in ("seed_movies_2026.php", "seed_archive_collections.php",
                     "seed_members_expanded.php"):
            self.assertTrue((KINO / "cli" / seed).is_file(), f"missing cli/{seed}")
            self.assertIn(seed, self.chain, f"{seed} not wired into seed_all.php")
        self.assertLess(self.chain.index("seed_movies_2026.php"),
                        self.chain.index("seed_archive_collections.php"))
        self.assertLess(self.chain.index("seed_archive_collections.php"),
                        self.chain.index("seed_members_expanded.php"))


class Rev63MemberTabsTest(unittest.TestCase):
    def test_tabs_match_view_partials(self) -> None:
        controller = read("controllers/member.php")
        m = re.search(r"\$tabs\s*=\s*\[([^\]]+)\]", controller)
        self.assertIsNotNone(m, "$tabs list not found in controllers/member.php")
        tabs = re.findall(r"'([a-z]+)'", m.group(1))
        self.assertEqual(
            tabs,
            # Rev. 67 (WP1): seat preferences merged into the profile tab.
            # Rev. 69 (Slice 3): member invoice PDFs — tab renamed "receipts" (Rev. 70);
            # Rev. 70: remaining German tab keys renamed to English.
            # Rev. 84 (fixture sync): Rev. 80 (D2) removed the Gruppenkino tab.
            ["club", "pass", "watchlist", "journal", "profile", "receipts"],
        )
        for tab in tabs:
            self.assertTrue((KINO / "views/member" / f"{tab}.php").is_file(),
                            f"missing partial views/member/{tab}.php")
        shell = read("views/member.php")
        for tab in tabs:
            self.assertIn(f"'{tab}'", shell, f"tab label missing for {tab}")


class Rev63OpenApiTest(unittest.TestCase):
    def test_openapi_v2_spec_present(self) -> None:
        spec = KINO / "api/v2_openapi.yaml"
        self.assertTrue(spec.is_file(), "missing app/api/v2_openapi.yaml")
        text = spec.read_text(encoding="utf-8")
        self.assertIn("openapi: 3.", text)
        for needle in ("/health", "/members/{id}/loyalty", "/members/{id}/watchlist",
                       "/group-bookings", "cookieAuth", "X-CSRF-Token"):
            self.assertIn(needle, text, f"OpenAPI v2 spec misses: {needle}")


class Rev63OpenApiApiV2ConsistencyTest(unittest.TestCase):
    def test_every_openapi_path_maps_to_an_api_v2_route(self) -> None:
        text = (KINO / "api/v2_openapi.yaml").read_text(encoding="utf-8")
        try:
            import yaml  # type: ignore
            paths = list((yaml.safe_load(text) or {}).get("paths", {}).keys())
        except Exception:
            paths = re.findall(r"^  (/\S+):\s*$", text, flags=re.M)
        self.assertGreaterEqual(len(paths), 20, f"expected >= 20 paths, got {paths}")
        v2 = read("api/v2.php")
        for path in paths:
            if path == "/health":
                self.assertIn("$pfad === 'health'", v2)
                continue
            frag = (path.strip("/")
                    .replace("{id}", r"(\d+)")
                    .replace("{filmId}", r"(\d+)")
                    .replace("{prefId}", r"(\d+)")
                    .replace("{code}", "([A-Za-z0-9-]{4,20})"))
            self.assertIn(frag, v2, f"OpenAPI path {path} not implemented in api/v2.php")


class Rev63RouteHardeningTest(unittest.TestCase):
    def test_ownership_check_and_csrf_verify_present(self) -> None:
        v2 = read("api/v2.php")
        self.assertGreaterEqual(
            v2.count("$selbst((int)$m[1])"), 14,
            "ownership check must guard every member route")
        self.assertIn("hash_equals((string)csrf_token()", v2)
        self.assertIn("$methode === 'POST' || $methode === 'DELETE'", v2,
                      "CSRF must also cover DELETE requests")
        spec = (KINO / "api/v2_openapi.yaml").read_text(encoding="utf-8")
        self.assertRegex(spec, r"delete:[\s\S]{0,400}CsrfToken",
                         "OpenAPI DELETE operations must document the CSRF token")
        for rel in ("controllers/member.php", "controllers/admin_loyalty_tiers.php",
                    "controllers/admin_collections.php"):
            self.assertIn("csrf_verify(", read(rel), f"{rel} must verify CSRF on POST")

    def test_post_forms_carry_csrf_token(self) -> None:
        views = ("views/admin_loyalty_tiers.php", "views/admin_collections.php",
                 "views/member/club.php", "views/member/watchlist.php",
                 # Rev. 67 (WP1): seat preferences moved into the profile tab.
                 # Rev. 70: view partials renamed to English (merkliste/gruppe/profil).
                 "views/member/profile.php", "views/member/journal.php",
                 "views/member/group.php")
        for rel in views:
            src = read(rel)
            forms = src.count('method="post"')
            tokens = src.count('name="csrf_token"')
            self.assertGreater(forms, 0, f"{rel}: expected POST forms")
            self.assertEqual(forms, tokens,
                             f"{rel}: every POST form needs a csrf_token field")


class Rev63SqlGuardTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        sql = (KINO / "sql/cinehausdb.sql").read_text(encoding="utf-8")
        cls.block = sql[sql.index("-- Rev. 63:"):]

    def test_block_is_additive_only(self) -> None:
        for forbidden in ("DROP TABLE", "TRUNCATE", "DELETE FROM"):
            self.assertNotIn(forbidden, self.block,
                             f"Rev. 63 block must not contain {forbidden}")

    def test_tables_are_if_not_exists_guarded(self) -> None:
        guarded = self.block.count("CREATE TABLE IF NOT EXISTS")
        bare = len(re.findall(r"CREATE TABLE(?! IF NOT EXISTS)", self.block))
        self.assertGreaterEqual(guarded, 12)
        self.assertEqual(bare, 0, "every CREATE TABLE in the block needs IF NOT EXISTS")
        self.assertIn("INSERT IGNORE", self.block)

    def test_columns_guarded_and_primary_keys_present(self) -> None:
        # Rev. 65 (OT-001): LoyaltyTier moved to the portable information_schema
        # guard → 9 remaining ADD COLUMN IF NOT EXISTS lines + 1 guarded block.
        self.assertGreaterEqual(self.block.count("ADD COLUMN IF NOT EXISTS"), 9)
        self.assertIn("COLUMN_NAME = 'loyalty_tier'", self.block)
        for table in Rev63SchemaAndSeedsTest.TABLES:
            start = self.block.index(f"CREATE TABLE IF NOT EXISTS `{table}`")
            chunk = self.block[start:start + 1200]
            self.assertIn("PRIMARY KEY", chunk, f"{table} missing PRIMARY KEY")


class Rev63SeedContentTest(unittest.TestCase):
    """Static acceptance mapping: 150 members / 22 films / 30 archive / 8 collections."""

    def test_members_seed_covers_150_records(self) -> None:
        src = read("cli/seed_members_expanded.php")
        for mid in range(2001, 2007):
            self.assertIn(f"[{mid},", src, f"special member {mid} missing")
        self.assertIn("$n <= 144", src, "generic loop must cover 144 members")
        self.assertIn("2006 + $n", src, "generic IDs must run 2007–2150")

    def test_movies_seed_has_22_films(self) -> None:
        src = read("cli/seed_movies_2026.php")
        ids = re.findall(r"^\s{4}\[(4\d\d), '", src, flags=re.M)
        self.assertEqual(len(ids), 22, "seed_movies_2026 must contain 22 films")
        self.assertEqual(sorted(set(ids)), [str(x) for x in range(401, 423)])
        self.assertGreaterEqual(src.count("'2026-1"), 12, "12 Now Showing premieres")
        self.assertGreaterEqual(src.count("'2027-"), 10, "10 Upcoming premieres")

    def test_archive_seed_has_30_films_and_8_collections(self) -> None:
        src = read("cli/seed_archive_collections.php")
        film_ids = re.findall(r"^\s{4}\[(5\d\d), ['\"]", src, flags=re.M)
        self.assertEqual(len(film_ids), 30, "archive seed must contain 30 films")
        self.assertEqual(sorted(set(film_ids)), [str(x) for x in range(501, 531)])
        coll_ids = re.findall(r"^\s{4}\[(\d), '", src, flags=re.M)
        self.assertEqual(coll_ids, [str(i) for i in range(1, 9)],
                         "archive seed must define 8 collections (IDs 1–8)")


if __name__ == "__main__":
    unittest.main()
