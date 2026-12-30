"""Static guards for Rev. 46 M-5 (film catalog expansion) & M4 (ratings/reviews).

Static only — no PHP or database runtime needed.
"""
import re
import unittest
from datetime import date
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
TODAY = date(2026, 12, 17)  # planning date of the Rev. 46 wave


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class CastCrewMigrationTest(unittest.TestCase):
    def setUp(self) -> None:
        # Rev. 85 (parallel IAM/i18n wave): the standalone migration files were
        # archived — the tables are consolidated in app/sql/cinehausdb.sql.
        base = "docs/archive/superseded/rev85/legacy_sql/"
        self.up = src(base + "09_castcrew_migration.sql")
        self.down = src(base + "09_castcrew_migration_down.sql")

    def test_tables_and_fks_present(self) -> None:
        for table in ("cast_crew", "film_cast_crew", "special_cast_crew"):
            self.assertIn(f"CREATE TABLE IF NOT EXISTS `{table}`", self.up)
        self.assertIn("REFERENCES `Film` (`ID_Film`) ON DELETE CASCADE", self.up)
        self.assertIn("REFERENCES `Special` (`ID`) ON DELETE CASCADE", self.up)
        self.assertIn("REFERENCES `CastCrew` (`ID_Person`) ON DELETE CASCADE", self.up)

    def test_i18n_columns_present(self) -> None:
        for col in ("name_en", "role_en", "description_en"):
            self.assertIn(f"`{col}`", self.up)
        self.assertIn("09_castcrew_migration OK", self.up)

    def test_down_migration_drops_in_reverse_order(self) -> None:
        pos = [self.down.index(f"DROP TABLE IF EXISTS `{t}`")
               for t in ("special_cast_crew", "film_cast_crew", "cast_crew")]
        self.assertEqual(pos, sorted(pos), "join tables must be dropped first")


class FilmExpansionSeedTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls) -> None:
        cls.sql = src("database/seeds/dev_test/sql/10_seed_film_expansion.sql")
        cls.lines = cls.sql.splitlines()

    def _film_premieres(self) -> dict[int, str]:
        found: dict[int, str] = {}
        for line in self.lines:
            m = re.match(r"^ \((\d{2,3}),'", line)
            if not m:
                continue
            fid = int(m.group(1))
            if fid < 100:
                continue
            d = re.search(r"'((?:19|20)\d\d-\d\d-\d\d)'", line)
            if d:
                found[fid] = d.group(1)
        return found

    def test_sixteen_new_films_109_124(self) -> None:
        prem = self._film_premieres()
        for fid in range(109, 125):
            self.assertIn(fid, prem, f"film {fid} missing in seed")

    def test_running_vs_upcoming_premieres(self) -> None:
        prem = self._film_premieres()
        for fid in range(109, 118):
            self.assertLessEqual(prem[fid], TODAY.isoformat(), f"film {fid} should be running")
        for fid in range(118, 125):
            self.assertGreater(prem[fid], TODAY.isoformat(), f"film {fid} should be upcoming")

    def test_five_new_franchises(self) -> None:
        for name in ("Star Wars", "Pirates of the Caribbean", "Toy Story",
                     "The Hunger Games", "Spider-Man"):
            self.assertRegex(self.sql, rf"\(\d+,\s*'{re.escape(name)}'")

    def test_ten_archive_franchise_completions(self) -> None:
        prem = self._film_premieres()
        for fid in range(125, 135):
            self.assertIn(fid, prem, f"franchise completion {fid} missing")

    def test_five_personalities_1_to_5(self) -> None:
        names = re.findall(r"^ \(([1-5]),'([^']+)',NULL,'", self.sql, re.M)
        self.assertEqual(len(names), 5, "expected 5 CastCrew rows with NameEn NULL")
        self.assertEqual(sorted(n[1] for n in names),
                         ["George Lucas", "Harrison Ford", "Johnny Depp",
                          "Tom Hanks", "Tom Holland"])

    def test_screenings_300_317(self) -> None:
        rows = re.findall(
            r"\((\d{3}),\s*DATE_ADD\(CURDATE\(\), INTERVAL (\d+) DAY\),\s*'(\d\d:\d\d:\d\d)',"
            r"\s*(\d+),\s*(1[01]\d),",
            self.sql,
        )
        self.assertEqual(len(rows), 18)
        self.assertEqual(sorted(int(r[0]) for r in rows), list(range(300, 318)))
        per_film: dict[int, int] = {}
        for r in rows:
            per_film[int(r[4])] = per_film.get(int(r[4]), 0) + 1
        for fid in range(109, 118):
            self.assertGreaterEqual(per_film.get(fid, 0), 2)

    def test_idempotent_and_verification(self) -> None:
        for table in ("film_series", "films", "screenings", "cast_crew", "film_cast_crew"):
            self.assertIn(f"INSERT IGNORE INTO `{table}`", self.sql)
        self.assertIn("AND `series_id` IS NULL", self.sql)
        self.assertIn("10_seed_film_expansion OK", self.sql)
        self.assertGreaterEqual(self.sql.count("-- expect"), 5)
        links = re.search(r"INSERT IGNORE INTO `FilmCastCrew`.*?VALUES(.*?);", self.sql, re.S)
        self.assertIsNotNone(links)
        self.assertEqual(len(re.findall(r"\(\d+,\d+,\d+\)", links.group(1))), 15)


class PersonalitiesSurfaceTest(unittest.TestCase):
    def test_include_helpers_and_fallback(self) -> None:
        php = src("app/includes/personalities.php")
        for fn in ("function person_anzeige", "function film_persoenlichkeiten",
                   "function special_persoenlichkeiten", "function alle_persoenlichkeiten"):
            self.assertIn(fn, php)
        self.assertIn("name_en", php)
        self.assertIn("description_en", php)
        self.assertIn("catch (Throwable)", php)

    def test_archive_person_filter(self) -> None:
        filt = src("app/includes/archive_filters.php")
        self.assertIn("'person'", filt)
        self.assertIn("FilmCastCrew fc", filt)

    def test_film_detail_and_special_surface(self) -> None:
        ctrl = src("app/controllers/film.php")
        self.assertIn("film_persoenlichkeiten($filmId, $istEnglisch)", ctrl)
        self.assertIn("Cast &amp; Crew", src("app/views/film.php"))
        self.assertIn("special_persoenlichkeiten", src("app/controllers/program.php"))
        self.assertIn("Mit dabei:", src("app/views/program.php"))

    def test_api_endpoint_and_openapi(self) -> None:
        api = src("app/api/index.php")
        self.assertIn("case 'persoenlichkeiten':", api)
        self.assertIn("$film['persoenlichkeiten'] = film_persoenlichkeiten(", api)
        self.assertIn("persoenlichkeiten", src("app/api/openapi.yaml"))


class M4RatingsSchemaTest(unittest.TestCase):
    """Rev. 46 (M4): guarded gaestebuch extension in the single schema file."""

    def setUp(self) -> None:
        self.db = src("app/sql/cinehausdb.sql")

    def test_status_column_guarded_and_one_time_approval(self) -> None:
        self.assertIn("`Status` enum(''pending'',''approved'',''rejected'')", self.db)
        self.assertIn("@had_status", self.db)
        self.assertIn("UPDATE `gaestebuch` SET `Status` = ''approved''", self.db)

    def test_unique_rating_key_and_aggregate_index(self) -> None:
        self.assertIn("UQ_Gaestebuch_UserFilm", self.db)
        self.assertIn("(`ID_Film`,`ID_Benutzer`)", self.db)
        self.assertIn("IDX_Gaestebuch_Film_Status", self.db)

    def test_demo_seeds_approved(self) -> None:
        self.assertIn("`Status`) VALUES", self.db)
        self.assertIn("'approved');", self.db)
        # Rev. 85 (parallel IAM/i18n wave): archived with the seed-SQL cleanup
        seed06 = src("docs/archive/superseded/rev85/archive_seed_sql/"
                     "06_archive_seed_reviews.sql")
        self.assertIn("`Status`) VALUES", seed06)
        self.assertEqual(seed06.count("'approved')"), 15)
        self.assertIn("`Status`=VALUES(`Status`)", seed06)


class M4RatingsFlowTest(unittest.TestCase):
    """Write flow, moderation, public surfaces, API, GDPR."""

    def setUp(self) -> None:
        self.write_ctrl = src("app/controllers/write_review.php")
        self.write_view = src("app/views/write_review.php")

    def test_rating_submit_guards(self) -> None:
        ctrl = self.write_ctrl
        self.assertIn("csrf_verify", ctrl)
        self.assertIn("benutzer_id()", ctrl)
        self.assertIn("'max_range' => 5", ctrl)
        self.assertIn("INTERVAL 10 MINUTE", ctrl)
        self.assertIn("'pending'", ctrl)
        self.assertIn("ON DUPLICATE KEY UPDATE", ctrl)
        self.assertIn("audit('film_bewertung'", ctrl)
        self.assertIn("UQ_Gaestebuch_UserFilm", ctrl)  # documented contract comment

    def test_rating_form_view(self) -> None:
        self.assertIn('name="bewertung"', self.write_view)
        self.assertIn("benutzer_id() === null", self.write_view)
        self.assertIn("melden Sie sich an", self.write_view)

    def test_public_reads_only_approved(self) -> None:
        film_ctrl = src("app/controllers/film.php")
        self.assertIn("Status = 'approved'", film_ctrl)
        self.assertIn("AVG(Bewertung)", film_ctrl)
        self.assertIn("Status = 'approved'", src("app/controllers/reviews.php"))
        self.assertIn("Status = 'approved'", src("app/controllers/program.php"))
        view = src("app/views/film.php")
        self.assertIn("/5", view)
        self.assertIn("seite('write_review', ['film' => $filmId])", view)

    def test_moderation_actions(self) -> None:
        ctrl = src("app/controllers/admin_guestbook.php")
        self.assertIn("bewertung_freigeben", ctrl)
        self.assertIn("bewertung_ablehnen", ctrl)
        self.assertIn("audit('bewertung_'", ctrl)
        view = src("app/views/admin_guestbook.php")
        self.assertIn("bewertung_freigeben", view)
        self.assertIn("Freigeben", view)

    def test_api_film_ratings_endpoint(self) -> None:
        api = src("app/api/index.php")
        self.assertIn("case 'film_ratings':", api)
        self.assertIn("Status = 'approved'", api)
        self.assertIn("film_ratings", src("app/api/openapi.yaml"))

    def test_gdpr_anonymizes_gaestebuch(self) -> None:
        gdpr = src("dev_and_test/tes_seed/gdpr_delete.php")
        self.assertIn("UPDATE gaestebuch SET name = 'Anonymisiert', mail = NULL, ID_Benutzer = NULL", gdpr)


if __name__ == "__main__":
    unittest.main()
