"""Schema completeness guard (Rev. 52 · B-02).

cinehausdb.sql is the ONE-SQL source for every install path (README quickstart,
dev_and_test/docker_containers/initdb/05_cinehausdb.sh, prod docker-compose.yml). It
was missing FilmReihe, CastCrew, FilmCastCrew, SpecialCastCrew and the Film
archive columns, which only existed in the numbered migrations 03/09.
archive_filters.php and personalities.php swallow Throwable, so a fresh install
silently showed an EMPTY archive instead of failing loudly.
"""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


# SQL keywords that follow FROM/JOIN/INTO/UPDATE but are not table names.
IGNORE = {"SELECT", "IF", "DUAL", "VALUES", "SET", "TABLE", "INFORMATION_SCHEMA"}


def declared_tables(sql: str) -> set[str]:
    return set(re.findall(r"CREATE TABLE(?: IF NOT EXISTS)? `([A-Za-z0-9_]+)`", sql))


def used_tables() -> set[str]:
    used: set[str] = set()
    for path in (ROOT / "app").rglob("*.php"):
        if "backups" in path.parts:
            continue
        text = path.read_text(encoding="utf-8", errors="replace")
        # "ON DUPLICATE KEY UPDATE <spalte>" ist eine Spalten-, keine Tabellennennung.
        text = text.replace("KEY UPDATE", "KEY_UPDATE")
        used |= set(re.findall(r"\b(?:FROM|JOIN|INTO|UPDATE)\s+`?([A-Z][A-Za-z0-9_]+)`?", text))
    return used - IGNORE


class SchemaCompletenessTest(unittest.TestCase):
    def test_every_table_used_in_code_is_declared(self) -> None:
        sql = src("app/sql/cinehausdb.sql")
        missing = sorted(used_tables() - declared_tables(sql))
        self.assertEqual(missing, [], f"tables missing from cinehausdb.sql: {missing}")

    def test_archive_and_castcrew_tables_present(self) -> None:
        sql = src("app/sql/cinehausdb.sql")
        for table in ("film_series", "cast_crew", "film_cast_crew", "special_cast_crew"):
            self.assertIn(f"`{table}`", sql, f"{table} missing from consolidated schema")

    def test_archive_columns_present(self) -> None:
        sql = src("app/sql/cinehausdb.sql")
        for column in ("is_classic", "series_id", "series_order",
                       "release_year", "director"):
            self.assertIn(f"`{column}`", sql, f"Film.{column} missing from consolidated schema")

    def test_schema_file_stays_idempotent(self) -> None:
        sql = src("app/sql/cinehausdb.sql")
        total = len(re.findall(r"CREATE TABLE", sql))
        guarded = len(re.findall(r"CREATE TABLE IF NOT EXISTS", sql))
        self.assertEqual(total, guarded, "every CREATE TABLE must be IF NOT EXISTS")


if __name__ == "__main__":
    unittest.main()
