"""Static guards for Rev. 46 Phase 6 features (M-2, M-4, H-9, M-7, M-1, M-3)."""
import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class WebhookRetryTest(unittest.TestCase):
    """M-2: retry queue + backoff + new events."""

    def setUp(self) -> None:
        self.php = src("app/includes/webhooks.php")
        self.cron = src("dev_and_test/tes_seed/webhook_cron.php")
        self.db = src("app/sql/cinehausdb.sql")

    def test_queue_helpers(self) -> None:
        for fn in ("function webhook_backoff_minuten", "function webhook_einreihen",
                   "function webhook_zustellen", "function webhook_ereignis",
                   "function webhook_queue_abarbeiten"):
            self.assertIn(fn, self.php)
        self.assertIn("[5, 15, 45, 120]", self.php)
        self.assertIn("webhook_queue", self.php)

    def test_schema_table(self) -> None:
        self.assertIn("CREATE TABLE IF NOT EXISTS `WebhookQueue`", self.db)
        self.assertIn("REFERENCES `Webhook` (`ID`) ON DELETE CASCADE", self.db)
        self.assertIn("IDX_WebhookQueue_faellig", self.db)

    def test_cron_new_events_and_queue_processing(self) -> None:
        self.assertIn("reservierung_storniert", self.cron)
        self.assertIn("webhook_zustellen(", self.cron)
        self.assertIn("webhook_queue_abarbeiten()", self.cron)

    def test_film_changed_event_hook(self) -> None:
        ctrl = src("app/controllers/admin_films.php")
        self.assertIn("webhook_ereignis('film_geaendert'", ctrl)


class UploadHardeningTest(unittest.TestCase):
    """M-4: MIME whitelist (existing) + GD resize + EXIF strip (new)."""

    def test_gd_normalisation_helper(self) -> None:
        php = src("app/includes/poster.php")
        self.assertIn("function poster_upload_verarbeiten", php)
        for needle in ("imagescale", "imagejpeg", "imagepng", "imagewebp",
                       "1200", "['jpg', 'jpeg', 'png', 'webp']"):
            self.assertIn(needle, php)

    def test_upload_hook_and_whitelist(self) -> None:
        ctrl = src("app/controllers/admin_films.php")
        self.assertEqual(ctrl.count("poster_upload_verarbeiten("), 2)
        self.assertIn("FILEINFO_MIME_TYPE", ctrl)
        self.assertIn("5 * 1024 * 1024", ctrl)


class ChatIntentTest(unittest.TestCase):
    """H-9: whitelisted aktion object + chat.js chip rendering."""

    def test_backend_aktion_object(self) -> None:
        ctrl = src("app/controllers/chat_endpoint.php")
        self.assertIn("'kombi_vorschlag'", ctrl)
        self.assertIn("'reservierung_start'", ctrl)
        self.assertIn("$antwortDaten['aktion']", ctrl)
        self.assertIn("seite('combo')", ctrl)

    def test_frontend_chip_rendering(self) -> None:
        js = src("app/assets/js/chat.js")
        self.assertIn("ch-chat-aktion", js)
        self.assertIn("['kombi_vorschlag', 'reservierung_start']", js)
        self.assertIn("blase('bot', daten.antwort, daten.quellen, daten.aktion)", js)


class TmdbClientTest(unittest.TestCase):
    """M-7: cached, rate-limited, never-throw TMDB client with stale fallback."""

    def test_contract_and_guards(self) -> None:
        php = src("app/includes/tmdb_client.php")
        for fn in ("function tmdb_anfrage", "function tmdb_film_suche",
                   "function tmdb_rate_limit"):
            self.assertIn(fn, php)
        self.assertIn("'ok' => false, 'data' => null, 'error'", php)
        self.assertIn("TMDB_API_KEY", php)
        self.assertIn("TMDB_CACHE_TTL", php)
        self.assertIn("TMDB_MIN_INTERVALL_MS", php)
        self.assertIn("Cache-Fallback", php)
        self.assertNotIn("throw ", php)


class LiteAndHallTest(unittest.TestCase):
    """M-1: Lite module subset; M-3: hall colour chip verified present."""

    def test_stack_registry_lite_block(self) -> None:
        reg = json.loads(src("dev_and_test/tools_dev/stack_registry.json"))
        lite = reg.get("lite", {})
        self.assertIn("home", lite.get("modules_core", []))
        self.assertIn("combo", lite.get("modules_optional", []))
        self.assertEqual(lite.get("tenant_flag"), "CINEHAUS_INTEGRATION_LITE")

    def test_lite_doc_section(self) -> None:
        self.assertIn("CINEHAUS Lite", src("docs/04_status_and_history/future_saas_cinema_website.md"))

    def test_hall_colour_chip_in_use(self) -> None:
        self.assertIn("saal_farbchip((string)$saal['name'])",
                      src("app/views/seating_chart.php"))
        self.assertIn("function saal_farbchip", src("app/db.php"))


if __name__ == "__main__":
    unittest.main()
