"""Static regression guards for Phase P2 (2026-12-20).

Covers — static, no PHP runtime needed:
  B-09  DATETIME date-only $bis off-by-one (api/index.php)
  B-11  SMTP response code validation (includes/mail.php)
  B-12  rag_cosinus() dimension mismatch (includes/rag.php)
  B-13  receipt_preview.php RBAC receipts.preview
  B-17  transactional membership join + read-only mitglied_status()
  B-18  API 404 help vouchers (not gutscheine)
  S-04  login IP lockout, chat IP rate-limit, ai.php progressive lockout
  S-08  webhook_pruefen() + hash_equals
  S-09  AES-256-GCM secrets with legacy CBC fallback
  Q-3   no curl_close() in active PHP
  Q-5   PDO::ATTR_EMULATE_PREPARES => false
  Q-6   session_regenerate_id(true) on timeout
  Q-7/8 CURLOPT_CONNECTTIMEOUT in ki_post()/webhook_senden()
  N-02  nc-provision.sh DB role sync
  DV-4  LAMP vhost cinemagsys + PHP 8.5 + _SASS path
  DV-5  Nextcloud image tag comment aligned
  DV-11 backup directory env override (KINO_BACKUP_DIR)
  UI-2  breakpoint contract tokens
  UI-4  booking success alert payment/receipt fields
  UI-5  poster 2:3 aspect ratio
  UI-6  seat-map ARIA roles/labels
  UI-7  double-submit guard + PRG flash
  UI-8  chat dialog semantics + focus trap
  UI-9  footer address from Konfiguration
  UI-10 logo width, cookie flags, numeric seat sort
"""
import re
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent


def src(rel: str) -> str:
    return (ROOT / rel).read_text(encoding="utf-8")


class BackendP2Test(unittest.TestCase):
    def test_b09_datetime_bounds(self) -> None:
        api = src("app/api/index.php")
        self.assertGreaterEqual(api.count("$bis . ' 23:59:59'"), 3)
        self.assertGreaterEqual(api.count("$von . ' 00:00:00'"), 3)

    def test_b11_smtp_code_checks(self) -> None:
        mail = src("app/includes/mail.php")
        for code in ("'250'", "'334'", "'235'", "'354'"):
            self.assertIn(code, mail)
        self.assertIn("$smtp_ok", mail)

    def test_b12_vector_dimension_guard(self) -> None:
        rag = src("app/includes/rag.php")
        self.assertIn("$na !== $nb", rag)

    def test_b13_receipt_rbac(self) -> None:
        rp = src("app/receipt_preview.php")
        self.assertIn("hat_recht('receipts.preview')", rp)
        self.assertNotIn("requireRolle('mgmt')", rp)

    def test_b17_members_transaction_and_readonly(self) -> None:
        m = src("app/includes/members.php")
        self.assertIn("beginTransaction()", m)
        self.assertIn("rollBack()", m)
        self.assertNotIn("Mitgliedschaft = 'keine', MitgliedSeit = NULL", m)

    def test_b18_api_404_help(self) -> None:
        api = src("app/api/index.php")
        self.assertNotIn("specials, gutscheine,", api)
        self.assertIn("specials, vouchers,", api)


class SecurityP2Test(unittest.TestCase):
    def test_s04_ip_lockout_login(self) -> None:
        auth = src("app/includes/auth.php")
        self.assertIn("WHERE IP = ? AND Erfolg = 0", auth)

    def test_s04_chat_ip_rate_limit(self) -> None:
        chat = src("app/controllers/chat_endpoint.php")
        self.assertIn("Endpunkt = 'chat_send'", chat)

    def test_s04_ai_progressive_lockout(self) -> None:
        ai = src("app/api/ai.php")
        self.assertIn("ai_ip_lock", ai)

    def test_s08_webhook_pruefen(self) -> None:
        wh = src("app/includes/webhooks.php")
        self.assertIn("function webhook_pruefen", wh)
        self.assertIn("hash_equals($erwartet, $signatur)", wh)

    def test_s09_gcm_with_legacy_cbc_fallback(self) -> None:
        s = src("app/includes/secrets.php")
        self.assertIn("aes-256-gcm", s)
        self.assertIn("encgcm:", s)
        self.assertIn("aes-256-cbc", s)   # legacy fallback stays readable


class Php85HygieneTest(unittest.TestCase):
    def test_q3_no_curl_close(self) -> None:
        offenders = []
        for p in (ROOT / "app").rglob("*.php"):
            text = p.read_text(encoding="utf-8", errors="replace")
            for i, line in enumerate(text.splitlines(), 1):
                stripped = line.lstrip()
                if stripped.startswith(("//", "*", "/*", "#")):
                    continue
                if re.search(r"\bcurl_close\s*\(", line):
                    offenders.append(f"{p}:{i}")
        self.assertEqual(offenders, [])

    def test_q5_emulate_prepares_false(self) -> None:
        self.assertIn("PDO::ATTR_EMULATE_PREPARES   => false,", src("app/db.php"))

    def test_q6_session_regenerate_on_timeout(self) -> None:
        auth = src("app/includes/auth.php")
        self.assertIn("session_regenerate_id(true)", auth)

    def test_q7_q8_connect_timeouts(self) -> None:
        self.assertIn("CURLOPT_CONNECTTIMEOUT", src("app/includes/ai.php"))
        self.assertIn("CURLOPT_CONNECTTIMEOUT", src("app/includes/webhooks.php"))


class DevopsP2Test(unittest.TestCase):
    def test_n02_db_role_sync(self) -> None:
        sh = src("dev_and_test/docker_containers/bin/nc-provision.sh")
        self.assertIn("pg_isready", sh)
        self.assertIn("ALTER ROLE", sh)

    def test_n02_stale_config_repair(self) -> None:
        sh = src("dev_and_test/docker_containers/bin/nc-provision.sh")
        self.assertIn("config.php.stale-", sh)
        self.assertIn("occ maintenance:install", sh)
        self.assertIn("dbtype", sh)

    def test_dv4_lamp_vhost(self) -> None:
        conf = src("docker/local-apache/cinehaus.local.conf")
        self.assertIn("SetEnv KINO_DB_NAME cinemagsys", conf)
        self.assertIn("PHP 8.5", conf)
        self.assertIn("FULL_CINEMA_MANANAGTSYSTEM/app", conf)

    def test_dv5_nextcloud_comment_matches_image(self) -> None:
        dc = src("dev_and_test/docker_containers/docker-compose.yml")
        self.assertIn("image: nextcloud:35-apache", dc)
        self.assertNotIn("Nextcloud 30-apache", dc)

    def test_dv11_backup_dir_override(self) -> None:
        self.assertIn("KINO_BACKUP_DIR", src("dev_and_test/tes_seed/backup.php"))


class UiP2Test(unittest.TestCase):
    def test_ui2_breakpoint_contract(self) -> None:
        t = src("app/assets/css/tokens.css")
        self.assertIn("--ch-doc-bp-sm: 600px;", t)
        self.assertNotIn("--ch-bp-sm", t)

    def test_ui4_success_alert_fields(self) -> None:
        view = src("app/views/seats.php")
        self.assertIn("$belegFehler", view)
        self.assertIn("$zahlungsStatus", view)
        self.assertIn("$buchungsnummerNeu", view)

    def test_ui5_poster_aspect(self) -> None:
        css = src("app/assets/css/components.css")
        self.assertGreaterEqual(css.count("aspect-ratio: 2 / 3"), 2)

    def test_ui6_seatmap_aria(self) -> None:
        view = src("app/views/seats.php")
        self.assertIn('role="grid"', view)
        self.assertIn('role="row"', view)
        self.assertIn('role="gridcell"', view)

    def test_ui7_double_submit_and_prg(self) -> None:
        self.assertIn("Double-Submit", src("app/assets/js/seats.js"))
        ctrl = src("app/controllers/seats.php")
        self.assertIn("seats_erfolg", ctrl)
        self.assertIn("umleitung(seite('seats'", ctrl)

    def test_ui8_chat_focus_trap(self) -> None:
        js = src("app/assets/js/chat.js")
        self.assertIn("aria-modal", js)
        self.assertIn("Fokus-Falle", js)

    def test_ui9_footer_from_config(self) -> None:
        self.assertIn("konfiguration('firma_strasse'", src("app/includes/footer.php"))

    def test_ui10_logo_cookie_sort(self) -> None:
        # Rev. 84 (D1, approved): the CineHouse brand mark (icon + wordmark)
        # replaced the legacy 440x88 logo image in the header.
        header = src("app/includes/header.php")
        self.assertIn('class="ch-brand"', header)
        self.assertIn("icon('cinehouse')", header)
        self.assertIn('ch-wordmark', header)
        self.assertIn("'secure'", src("app/includes/i18n.php"))
        self.assertIn("reiheDiff", src("app/assets/js/seats.js"))


class CodeAuditP2Test(unittest.TestCase):
    def test_p2_patterns_and_baseline_present(self) -> None:
        tool = src("dev_and_test/tools_dev/code_audit.py")
        for rule in ("cbc-encrypt", "curl-close", "emulate-prepares", "curl-timeout"):
            self.assertIn(rule, tool)
        baseline = src("dev_and_test/tools_dev/code_audit_baseline.txt")
        for rule in ("cbc-encrypt", "curl-close", "emulate-prepares", "curl-timeout"):
            self.assertNotIn(rule, baseline)


if __name__ == "__main__":
    unittest.main()

