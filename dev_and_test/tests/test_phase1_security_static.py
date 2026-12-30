"""Static regression guards for Rev. 46 Phase 1 (security & quick wins).

Covers — static, no PHP runtime needed:
  K-1  secure session cookie behind a reverse proxy (includes/auth.php)
  K-2  REST API brute-force lockout (api/index.php)
  K-3  central route guard from seiten_recht_map() (auth.php + index.php)
  H-5  unified API/chat error envelope {error:{code,message}}
  H-6  ki_chat() runtime error detail hardening (ai.php + chat controller)
  H-8  PHP version pin (Dockerfile, index.php comment, config_check.php)
  K-4  restore test script + cron/restore documentation
  G-6  retention durations documented in the privacy view
"""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class SecureCookieTest(unittest.TestCase):
    """K-1: cookie Secure flag works behind a TLS-terminating reverse proxy."""

    def setUp(self) -> None:
        self.auth = src("app/includes/auth.php")

    def test_proxy_aware_secure_helpers(self) -> None:
        self.assertIn("function request_is_https", self.auth)
        self.assertIn("function session_cookie_secure", self.auth)
        self.assertIn("HTTP_X_FORWARDED_PROTO", self.auth)
        self.assertIn("KINO_SECURE_COOKIES", self.auth)

    def test_session_uses_helper_not_raw_isset(self) -> None:
        self.assertIn("'secure'   => session_cookie_secure()", self.auth)
        self.assertNotIn("isset($_SERVER['HTTPS'])", self.auth)

    def test_env_example_documents_switch(self) -> None:
        self.assertIn("KINO_SECURE_COOKIES", src(".env.example"))


class ApiLockoutTest(unittest.TestCase):
    """K-2: token brute force triggers a temporary lockout."""

    def setUp(self) -> None:
        self.api = src("app/api/index.php")

    def test_lockout_constants_and_helpers(self) -> None:
        self.assertIn("API_LOCK_THRESHOLD = 10", self.api)
        self.assertIn("API_LOCK_WINDOW    = 15", self.api)
        self.assertIn("function api_locked", self.api)
        self.assertIn("function api_reset_failures", self.api)
        self.assertIn("function api_audit", self.api)

    def test_lock_check_precedes_token_comparison(self) -> None:
        lock_pos = self.api.index("if (api_locked($ip)) {")
        cmp_pos = self.api.index("hash_equals($erwartet, $token)")
        self.assertLess(lock_pos, cmp_pos)

    def test_failed_token_logged_success_resets_audit_on_lock(self) -> None:
        self.assertIn("api_loggen($ip, 'auth', false);", self.api)
        self.assertIn("api_reset_failures($ip);", self.api)
        self.assertIn("api_lockout", self.api)


class RouteGuardTest(unittest.TestCase):
    """K-3: central route guard — single source of truth, default-deny."""

    def setUp(self) -> None:
        self.auth = src("app/includes/auth.php")
        self.index = src("app/index.php")

    def test_guard_exists_and_router_calls_it(self) -> None:
        self.assertIn("function route_guard", self.auth)
        self.assertIn("route_guard($roh);", self.index)

    def test_default_deny_for_unmapped_admin_routes(self) -> None:
        self.assertRegex(self.auth, r"str_starts_with\(\$route,\s*'admin_'\)")
        self.assertIn("Diese Admin-Interface-Seite ist nicht registriert.", self.auth)

    def test_router_has_no_decentralized_shell_role_guard(self) -> None:
        self.assertNotIn("requireRolle('mgmt');", self.index)

    def test_every_admin_route_in_enum_is_registered(self) -> None:
        enum_routes = re.findall(r"case\s+\w+\s*=\s*'([a-z_]+)'", self.index)
        admin_routes = [r for r in enum_routes if r.startswith("admin_")]
        self.assertGreaterEqual(len(admin_routes), 20)
        map_match = re.search(r"function seiten_recht_map\(\): array\s*\{(.*?)\n\}", self.auth, re.S)
        self.assertIsNotNone(map_match)
        mapped = set(re.findall(r"'([a-z_]+)'\s*=>\s*'[^']+'", map_match.group(1)))
        missing = [r for r in admin_routes if r not in mapped]
        self.assertEqual(missing, [], f"admin routes missing in seiten_recht_map: {missing}")


class ErrorEnvelopeTest(unittest.TestCase):
    """H-5: REST API and chat use the unified error envelope."""

    def setUp(self) -> None:
        self.api = src("app/api/index.php")
        self.chat = src("app/controllers/chat_endpoint.php")

    def test_api_fehler_builds_envelope_and_keeps_legacy(self) -> None:
        self.assertIn(
            "'error'  => ['code' => $errorCode ?? api_error_code($code), 'message' => $meldung],",
            self.api,
        )
        self.assertIn("'fehler' => $meldung", self.api)

    def test_chat_uses_error_helper_for_all_errors(self) -> None:
        self.assertIn("function chat_fehler", self.chat)
        self.assertNotRegex(self.chat, r"chat_antwort\(\d{3},\s*\['fehler'")

    def test_openapi_documents_error_schema(self) -> None:
        self.assertIn("ErrorEnvelope", src("app/api/openapi.yaml"))


class KiChatHardeningTest(unittest.TestCase):
    """H-6: ki_chat() extracts and reports the runtime error detail."""

    def test_ki_chat_extracts_runtime_detail(self) -> None:
        ai = src("app/includes/ai.php")
        block = ai[ai.index("function ki_chat("):ai.index("function ki_embedding(")]
        self.assertIn("$fehlerInfo = $daten['error'] ?? null;", block)
        self.assertIn("Die Runtime meldet", block)
        self.assertIn("error_log('Chat fehlgeschlagen", block)
        self.assertNotIn("Die KI hat keine verwertbare Antwort geliefert.", block)

    def test_chat_endpoint_reveals_detail_to_staff_only(self) -> None:
        chat = src("app/controllers/chat_endpoint.php")
        self.assertIn("if (ist_personal()) {", chat)
        self.assertIn("[Admin-Diagnose: ", chat)


class PhpVersionPinTest(unittest.TestCase):
    """H-8: PHP 8.5 is pinned and documented consistently."""

    def test_dockerfile_pins_php85(self) -> None:
        self.assertIn("FROM php:8.5-apache", src("Dockerfile"))

    def test_index_comment_no_86(self) -> None:
        self.assertNotIn("PHP-8.6", src("app/index.php"))

    def test_config_check_verifies_version(self) -> None:
        self.assertIn("PHP_VERSION_ID >= 80500", src("dev_and_test/tes_seed/config_check.php"))


class BackupRestoreAndRetentionTest(unittest.TestCase):
    """K-4 restore test + cron docs; G-6 retention policy documented."""

    def test_restore_test_script_present(self) -> None:
        script = src("dev_and_test/tests/restore_test.sh")
        self.assertIn("set -euo pipefail", script)
        self.assertIn("cinehaus_restore_test", script)
        self.assertIn("Dump nicht verlustfrei", script)

    def test_restore_and_cron_documented_in_production_guide(self) -> None:
        guide = src("docs/03_guides/GUIDE_Production.md")
        self.assertIn("restore_test.sh", guide)
        self.assertIn("backup.php --behalten=14", guide)
        self.assertIn("0 3 * * *", guide)

    def test_privacy_view_lists_retention_durations(self) -> None:
        privacy = src("app/views/privacy.php")
        # Rev. 71 / e9d087d i18n reflow: the day unit comes from __t(), so the German
        # output still reads "90 Tage" / "30 Tage" / "1 Tag". The assertions pin the
        # i18n keys plus the unchanged durations — not the exact PHP/HTML markup, which
        # would break on any reformat with identical user-visible output.
        # Rev. 84 (fixture sync): the Rev. 71 __t() reflow was later reverted to
        # plain markup — assert the unchanged durations in the current form.
        self.assertIn("<code>KiLog</code>): 90 Tage", privacy)
        self.assertIn("<code>ApiZugriff</code>): 30 Tage", privacy)
        self.assertIn("<code>LoginVersuch</code>): 30 Tage", privacy)
        self.assertIn("<code>ChatNachricht</code>): 30 Tage", privacy)
        self.assertIn("(<code>KiLog</code>): 90 ", privacy)
        self.assertIn("(<code>ApiZugriff</code>): 30 ", privacy)
        self.assertIn("(<code>LoginVersuch</code>): 30 ", privacy)
        self.assertIn("(<code>ChatNachricht</code>): 30 ", privacy)
        self.assertIn("(<code>ApiIdempotenz</code>): 1 ", privacy)
        self.assertIn("prune.php", privacy)


class ArchiveReferenceFixTest(unittest.TestCase):
    """K-5 / M-11: stale docs/00_future_project references are corrected."""

    def test_no_stale_future_project_refs_in_status_docs(self) -> None:
        current = src("docs/04_status_and_history/current_state.md")
        self.assertIn("archive/2026-12_system-blueprints-rev42/", current)
        self.assertNotIn("`docs/00_future_project/AUDIT_FIX_PLAN.md`", current)
        self.assertNotIn("`docs/00_future_project/rcode_capture-code-implementer/doku/`", current)

    def test_master_plan_points_to_archive_blueprints(self) -> None:
        # Cleanup 2026-12: the obsolete root MASTER_PROJECT_PLAN.md was removed;
        # the archive reference lives in docs/04_status_and_history/current_state.md.
        self.assertFalse((ROOT / "MASTER_PROJECT_PLAN.md").exists())
        current = src("docs/04_status_and_history/current_state.md")
        self.assertIn("archive/2026-12_system-blueprints-rev42/", current)


if __name__ == "__main__":
    unittest.main()

