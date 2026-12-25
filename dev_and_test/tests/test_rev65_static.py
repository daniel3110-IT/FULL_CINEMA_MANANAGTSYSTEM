#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 65 slices (OT-001, OT-002, OT-003).

No PHP runtime / database required — asserts cross-file consistency:

  OT-001  loyalty overview no longer selects Benutzer.LoyaltyTier;
          schema carries the guarded LoyaltyTier add + idempotent backfill
  OT-002  member center gate: kunde + mgmt only, staff blocked server-side
          (controller guard + API v2 403 + hidden nav link); POS stays
          reachable for mgmt (route_guard) and pos.use staff
  OT-003  classics & film collections live exclusively in the management
          Filmarchiv (admin_films_archive): no public nav links, no public
          routes; archive view offers filter/group/sort + assignment

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev65_static.py' -v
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


class Rev65LoyaltyTierFixTest(unittest.TestCase):
    """OT-001 — PDOException Unknown column 'loyalty_tier' in Mein CineCube."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.actions = read("includes/member_actions.php")
        cls.profile = read("includes/member_profile_lib.php")
        cls.sql = read("sql/cinehausdb.sql")

    def test_loyalty_overview_does_not_select_loyalty_tier(self) -> None:
        self.assertNotIn("TreuePunkteGuthaben, LoyaltyTier", self.actions)
        self.assertIn("SELECT TreuePunkteGuthaben, MitgliedBis FROM Benutzer", self.actions)

    def test_loyalty_overview_degrades_gracefully(self) -> None:
        start = self.actions.index("function member_loyalty_uebersicht(")
        chunk = self.actions[start:start + 3200]
        self.assertIn("catch (PDOException", chunk)
        for key in ("'tier'", "'punkte'", "'praemien'", "'vouchers'", "'historie'"):
            self.assertIn(key, chunk, f"loyalty overview must keep key {key}")

    def test_member_profile_reads_derived_tier(self) -> None:
        self.assertNotIn("SELECT TreuePunkteGuthaben, LoyaltyTier FROM Benutzer", self.profile)
        self.assertNotIn("SELECT Name, LoyaltyTier,", self.profile)
        self.assertIn("treue_stufe_fuer_punkte", self.profile)

    def test_schema_guards_loyalty_tier_and_backfills(self) -> None:
        self.assertIn("COLUMN_NAME = 'loyalty_tier'", self.sql)
        self.assertIn("ADD COLUMN `LoyaltyTier`", self.sql)
        self.assertIn("Rev. 65 (OT-001): backfill LoyaltyTier", self.sql)
        block = self.sql[self.sql.index("-- Rev. 63:"):]
        for forbidden in ("DROP TABLE", "TRUNCATE", "DELETE FROM"):
            self.assertNotIn(forbidden, block)


class Rev65MemberCenterRbacTest(unittest.TestCase):
    """OT-002 — Mein CineCube: admins + customers only, staff blocked."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.auth = read("includes/auth.php")
        cls.member_ctrl = read("controllers/member.php")
        cls.header = read("includes/header.php")
        cls.v2 = read("api/v2.php")

    def test_role_gate_whitelists_customer_and_admin(self) -> None:
        self.assertIn("function darf_mitgliederbereich(): bool", self.auth)
        m = re.search(r"function darf_mitgliederbereich\(\): bool\s*\{(.{0,400})",
                      self.auth, re.S)
        self.assertIsNotNone(m)
        self.assertIn("['kunde', 'mgmt']", m.group(1))
        self.assertNotIn("'mitarbeiter'", m.group(1))
        self.assertIn("function requireMitgliederbereich(): void", self.auth)

    def test_member_controller_uses_member_gate(self) -> None:
        # Rev. 84 (fixture sync): Rev. 80 replaced the old member gate with
        # the strict active-membership gate requireCineClub().
        self.assertIn("requireCineClub();", self.member_ctrl)
        self.assertNotIn("requireRolle('kunde');", self.member_ctrl)

    def test_header_hides_member_link_for_staff(self) -> None:
        start = self.header.index("seite('member')")
        fenster = self.header[max(0, start - 400):start]
        # Rev. 84 (fixture sync): active-membership gate (Rev. 80).
        self.assertIn("hat_aktive_mitgliedschaft(benutzer_id())", fenster)

    def test_api_v2_blocks_staff_server_side(self) -> None:
        # Rev. 84 (fixture sync): API v2 uses the active-membership gate (Rev. 80).
        self.assertIn("if (!hat_aktive_mitgliedschaft((int)$sessionId)) {", self.v2)
        self.assertIn("v2_fehler(403, 'forbidden'", self.v2)

    def test_admin_keeps_pos_access(self) -> None:
        # mgmt is admitted by route_guard (hat_rolle('mgmt')) and by the POS
        # controller fallback; pos.use stays with the Kasse role.
        self.assertIn("'admin_pos'          => 'pos.use'", self.auth)
        self.assertIn("hat_rolle('mgmt') || hat_recht($permission)", self.auth)
        pos = read("controllers/admin_pos.php")
        self.assertIn("requireRolle('mgmt')", pos)


class Rev65FilmArchiveCollectionsTest(unittest.TestCase):
    """OT-003 — classics & film collections only in the Filmarchiv."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.index = read("index.php")
        cls.header = read("includes/header.php")
        cls.ctrl = read("controllers/admin_films.php")
        # Rev. 70: the archive view lives in admin_films_archive.php (was a
        # stale pointer to admin_films.php, which no longer holds the filters).
        cls.view = read("views/admin_films_archive.php")

    def test_no_public_collections_or_classics_nav(self) -> None:
        self.assertNotIn("'kollektionen' =>", self.header)
        self.assertNotIn("'klassiker'", self.header)

    def test_public_routes_removed(self) -> None:
        for route in ("kollektionen", "kollektion", "klassiker"):
            self.assertNotIn(f"= '{route}';", self.index)
        self.assertNotIn("'classics' => 'klassiker'", self.index)
        self.assertNotIn("'filmkollektionen' =>", self.index)

    def test_archive_controller_has_filters_and_actions(self) -> None:
        for marker in ("archiv_klassiker_toggle", "archiv_koll_add", "archiv_koll_remove",
                       "$archivFilter", "is_classic = 1", "is_classic = 0"):
            self.assertIn(marker, self.ctrl, f"archive controller misses {marker}")
        self.assertIn("FROM KollektionFilm kf0", self.ctrl)
        self.assertIn("ON DUPLICATE KEY UPDATE Sortierung", self.ctrl)
        self.assertIn("audit('film_klassiker'", self.ctrl)
        self.assertIn("audit('archiv_kollektion_film'", self.ctrl)

    def test_archive_view_has_filter_panel(self) -> None:
        # Rev. 70: the Rev. 66 view rewrite labels the filter card "Suche & Filter"
        # (the old constant "Klassiker & Film-Kollektionen" no longer exists).
        for marker in ("Suche & Filter", 'name="klassiker"',
                       'name="kollektion"', 'name="sort"',
                       "admin_films_archive", "archiv_koll_add"):
            self.assertIn(marker, self.view, f"archive view misses {marker}")
        # every POST form carries the CSRF token
        self.assertEqual(self.view.count('method="post"'),
                         self.view.count('name="csrf_token"'))

    def test_archive_still_permission_gated(self) -> None:
        auth = read("includes/auth.php")
        self.assertRegex(auth, r"'admin_films_archive'\s*=>\s*'films\.manage'")


if __name__ == "__main__":
    unittest.main()
