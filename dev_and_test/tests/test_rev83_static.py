"""Rev. 83 static gates: conflict-marker hygiene + Boutique Cinema tokens.

Run: python3 -m unittest discover -s dev_and_test/tests -p 'test_rev83_*.py'
"""
from __future__ import annotations

import re
import unittest
from pathlib import Path

REPO = Path(__file__).resolve().parents[2]
APP = REPO / "app"

SWEEP_ROOTS = (
    REPO / "app",
    REPO / "dev_and_test",
    REPO / "database",
    REPO / "scripts",
    REPO / "docs" / "01_project_topics" / "00_OPEN_TOPICS",
    REPO / "docs" / "guidelines",
    REPO / "docs" / "setup",
    REPO / "docs" / "operations",
)
SWEEP_FILES = (
    REPO / "AGENT.md",
    REPO / "AGENTS.md",
    REPO / ".env.example",
    REPO / "docker-compose.yml",
    REPO / "docker-compose.dev.yml",
)
# Rev. 86: "target" = Rust build artifacts (cinema_containercontrol) — binaries
# contain "=======" byte sequences that are not merge-conflict markers.
SKIP_DIRS = {"__pycache__", ".git", "node_modules", ".venv", "archive", "target"}


def _iter_files():
    seen = set()
    for root in SWEEP_ROOTS:
        if not root.is_dir():
            continue
        for p in root.rglob("*"):
            if p.is_file() and not any(part in SKIP_DIRS for part in p.parts):
                rp = p.resolve()
                if rp not in seen:
                    seen.add(rp)
                    yield p
    for f in SWEEP_FILES:
        if f.is_file():
            yield f


class ConflictMarkerHygieneTest(unittest.TestCase):
    def test_no_conflict_markers(self):
        findings = []
        for p in _iter_files():
            try:
                text = p.read_text(encoding="utf-8", errors="ignore")
            except OSError:
                continue
            for i, line in enumerate(text.splitlines(), 1):
                if (
                    line.startswith("<<<<<<< ")
                    or line.startswith(">>>>>>> ")
                    or line == "======="
                ):
                    findings.append(f"{p.relative_to(REPO)}:{i}")
        self.assertEqual(
            findings, [], "conflict markers found: " + ", ".join(findings[:20])
        )

    def test_tokens_css_no_markers(self):
        css = (APP / "assets" / "css" / "tokens.css").read_text(encoding="utf-8")
        self.assertNotIn("<<<<<<< ", css)
        self.assertNotIn(">>>>>>> ", css)
        self.assertNotIn("\n=======\n", css)


class BoutiqueTokensTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.css = (APP / "assets" / "css" / "tokens.css").read_text(encoding="utf-8")

    def test_dark_core_values(self):
        # Rev. 84 (D1, approved): base canvas moved to deep obsidian #090a0f +
        # rich anthracite #12141d (supersedes the Rev. 83 values).
        for needle in (
            "--ch-color-bg: #090a0f;",
            "--ch-color-surface: #12141d;",
            "--ch-color-accent: #d4af37;",
            "--ch-color-accent-soft: #e5c158;",
            "--ch-color-on-accent: #090a0f;",
        ):
            self.assertIn(needle, self.css)

    def test_light_core_values(self):
        for needle in (
            "--ch-color-bg: #faf7f0;",
            "--ch-color-surface: #fffdf8;",
            "--ch-color-text: #1f1b16;",
        ):
            self.assertIn(needle, self.css)

    def test_gold_accents(self):
        self.assertIn("--ch-lux-gold: #d4af37;", self.css)
        self.assertIn("--ch-lux-gold-bright: #e5c158;", self.css)

    def test_new_layer_tokens(self):
        for needle in (
            "--ch-glass-bg:",
            "--ch-glass-hairline:",
            "--ch-glass-blur:",
            "--ch-font-display:",
        ):
            self.assertIn(needle, self.css)

    def test_no_legacy_red_brand_token(self):
        self.assertNotIn("--ch-color-accent: #e50914;", self.css)


class RouterInventoryTest(unittest.TestCase):
    def test_router_has_at_least_74_enum_cases(self):
        src = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("enum Seite", src)
        cases = re.findall(
            r"^\s+case [A-Za-z]+\s*=\s*'[a-z0-9_]+';", src, flags=re.M
        )
        self.assertGreaterEqual(len(cases), 74)


class WebAdminGuardTest(unittest.TestCase):
    """Rev. 83 S8: cinewebadmin guard + app-mode allowlist + POS dark flip."""

    def test_auth_webadmin_guard_present(self):
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        for needle in (
            "function ist_webadmin",
            "function webadmin_seiten",
            "function webadmin_kennung",
            "auth_source",
        ):
            self.assertIn(needle, auth)
        guard = auth[auth.index("function route_guard"):]
        # the webadmin rule must be evaluated before the mgmt short-circuit
        self.assertLess(
            guard.index("webadmin_seiten()"), guard.index("hat_rolle('mgmt')")
        )

    def test_app_mode_allowlist(self):
        mode = (APP / "includes" / "app_mode.php").read_text(encoding="utf-8")
        for needle in (
            "function app_modus",
            "function modus_erlaubt_route",
            "function kiosk_routen",
            "function login_domaene_ok",
            "CINEHAUS_APP_MODE",
        ):
            self.assertIn(needle, mode)
        idx = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("modus_erlaubt_route(", idx)
        self.assertIn("includes/app_mode.php", idx)

    def test_kiosk_lockdown_and_provisioning(self):
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        self.assertIn("$_SESSION['kiosk']", auth)
        cli = APP / "cli" / "ensure_webadmin.php"
        self.assertTrue(cli.is_file())
        self.assertIn("webadmin", cli.read_text(encoding="utf-8"))

    def test_pos_dark_default(self):
        header = (APP / "includes" / "header.php").read_text(encoding="utf-8")
        self.assertNotIn('data-theme="light"', header)


class DataGatewayFoundationTest(unittest.TestCase):
    """Rev. 83 S11: data gateway foundation + internal service API contract."""

    def test_gateway_module_contract(self):
        gw = (APP / "includes" / "data_gateway.php").read_text(encoding="utf-8")
        for needle in (
            "function gateway_modus",
            "function gateway_aktiv",
            "function gateway_request",
            "CINEHAUS_DATA_MODE",
            "X-Service-Token",
            "NEVER throws",
        ):
            self.assertIn(needle, gw)
        self.assertNotIn("throw new", gw)

    def test_internal_api_fail_closed(self):
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        for needle in (
            "X-Service-Token",
            "CINEHAUS_SERVICE_TOKENS",
            "hash_equals",
            "service_tokens_not_configured",
            "internal/v1/health",
            "'api', 'all'",
        ):
            self.assertIn(needle, api)

    def test_contract_frozen(self):
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        for needle in (
            "openapi: 3.1.0",
            "X-Service-Token",
            "/internal/v1/health",
            "CINEHAUS_DATA_MODE",
        ):
            self.assertIn(needle, spec)

    def test_core_api_compose_wiring(self):
        # Rev. 87: apps split merged into docker-compose.yml (apps compose deleted).
        apps = (
            REPO / "dev_and_test" / "docker_containers" / "docker-compose.yml"
        ).read_text(encoding="utf-8")
        for needle in (
            "CINEHAUS_SERVICE_TOKENS",
            "CINEHAUS_CORE_API_URL",
            "CINEHAUS_DATA_MODE",
        ):
            self.assertIn(needle, apps)


class CatalogGatewayTest(unittest.TestCase):
    """Rev. 83 S12: catalog/program module via the gateway + per-app cookies."""

    def test_catalog_gateway_provider(self):
        mod = (APP / "includes" / "catalog_gateway.php").read_text(encoding="utf-8")
        for needle in (
            "function catalog_filme",
            "function catalog_film",
            "function catalog_vorstellungen",
            "function catalog_programm_vorstellungen",
            "gateway_request(",
            "internal/v1/catalog/films",
        ):
            self.assertIn(needle, mod)

    def test_controllers_use_provider(self):
        prog = (APP / "controllers" / "program.php").read_text(encoding="utf-8")
        self.assertIn("catalog_gateway.php", prog)
        self.assertIn("catalog_filme(", prog)
        film = (APP / "controllers" / "film.php").read_text(encoding="utf-8")
        self.assertIn("catalog_gateway.php", film)
        self.assertIn("catalog_film(", film)

    def test_internal_catalog_endpoints(self):
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        for needle in (
            "internal/v1/catalog/films",
            "internal/v1/catalog/screenings",
            "internal/v1/catalog/programme",
        ):
            self.assertIn(needle, api)

    def test_per_app_session_cookies(self):
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        for needle in (
            "CINEHAUSSESS_PUBLIC",
            "CINEHAUSSESS_ADMIN",
            "CINEHAUSSESS_POS",
            "CINEHAUSSESS_CONTROL",
        ):
            self.assertIn(needle, auth)

    def test_contract_has_catalog_paths(self):
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        for needle in (
            "/internal/v1/catalog/films",
            "/internal/v1/catalog/screenings",
            "/internal/v1/catalog/programme",
        ):
            self.assertIn(needle, spec)


class BookingGatewayTest(unittest.TestCase):
    """Rev. 83 S13: booking read paths via the gateway."""

    def test_booking_gateway_provider(self):
        mod = (APP / "includes" / "booking_gateway.php").read_text(encoding="utf-8")
        for needle in (
            "function booking_vorstellung",
            "function booking_film_vorstellungen",
            "function booking_belegte_sitze",
            "gateway_request(",
            "internal/v1/booking/screening",
        ):
            self.assertIn(needle, mod)

    def test_screening_and_seats_wired(self):
        scr = (APP / "controllers" / "screening.php").read_text(encoding="utf-8")
        self.assertIn("booking_film_vorstellungen(", scr)
        self.assertIn("catalog_film(", scr)
        seats = (APP / "controllers" / "seats.php").read_text(encoding="utf-8")
        self.assertIn("booking_vorstellung(", seats)

    def test_internal_booking_endpoints(self):
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        for needle in (
            "internal/v1/booking/screening",
            "internal/v1/booking/screenings",
            "internal/v1/booking/occupied",
        ):
            self.assertIn(needle, api)

    def test_contract_has_booking_paths(self):
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        for needle in (
            "/internal/v1/booking/screening",
            "/internal/v1/booking/screenings",
            "/internal/v1/booking/occupied",
        ):
            self.assertIn(needle, spec)


class MemberGatewayTest(unittest.TestCase):
    """Rev. 83 S14: member/account read paths via the gateway."""

    def test_member_gateway_provider(self):
        mod = (APP / "includes" / "member_gateway.php").read_text(encoding="utf-8")
        for needle in (
            "function member_stammdaten",
            "function member_eigene_buchungen",
            "gateway_request(",
            "internal/v1/member/profile",
        ):
            self.assertIn(needle, mod)

    def test_member_controller_wired(self):
        src = (APP / "controllers" / "member.php").read_text(encoding="utf-8")
        self.assertIn("catalog_filme(", src)

    def test_internal_member_endpoints(self):
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        for needle in (
            "internal/v1/member/profile",
            "internal/v1/member/bookings",
        ):
            self.assertIn(needle, api)

    def test_contract_has_member_paths(self):
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        for needle in (
            "/internal/v1/member/profile",
            "/internal/v1/member/bookings",
        ):
            self.assertIn(needle, spec)


class PosGatewayTest(unittest.TestCase):
    """Rev. 83 S15: POS showtime datasource via the gateway."""

    def test_pos_gateway_provider(self):
        mod = (APP / "includes" / "admin_gateway.php").read_text(encoding="utf-8")
        for needle in (
            "function pos_showtimes_gateway",
            "pos_showtimes_filme(",
            "gateway_request(",
            "internal/v1/pos/showtimes",
        ):
            self.assertIn(needle, mod)

    def test_internal_pos_endpoint(self):
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        self.assertIn("internal/v1/pos/showtimes", api)
        self.assertIn("pos_showtimes_filme(", api)

    def test_contract_has_pos_path(self):
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        self.assertIn("/internal/v1/pos/showtimes", spec)


class ErpSyncTest(unittest.TestCase):
    """Rev. 83 S17: real Dolibarr client auth + sync CLI + ERP monitor route."""

    def test_client_provider_auth(self):
        src = (APP / "includes" / "erp_client.php").read_text(encoding="utf-8")
        for needle in (
            "function erp_provider_auth_headers",
            "DOLAPIKEY",
            "DOLIBARR_API_KEY",
            "X-API-",
            "INVOICE_NINJA_API_TOKEN",
        ):
            self.assertIn(needle, src)

    def test_sync_cli_real_endpoint(self):
        src = (APP / "cli" / "erp_sync.php").read_text(encoding="utf-8")
        self.assertIn("/api/index.php/products", src)
        self.assertIn("FILM-", src)
        self.assertIn("SNACK-", src)
        self.assertNotIn("cinehaus/sync", src)

    def test_erp_route_wired(self):
        idx = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("AdminErpSync", idx)
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        self.assertIn("'admin_erp_sync'      => 'erp.manage'", auth)
        nav = (APP / "includes" / "admin_nav.php").read_text(encoding="utf-8")
        self.assertIn("'admin_erp_sync'", nav)
        self.assertTrue((APP / "pages" / "admin_erp_sync.php").is_file())
        self.assertTrue((APP / "controllers" / "admin_erp_sync.php").is_file())
        self.assertTrue((APP / "views" / "admin_erp_sync.php").is_file())

    def test_erp_monitor_controller(self):
        src = (APP / "controllers" / "admin_erp_sync.php").read_text(encoding="utf-8")
        self.assertIn("audit_log", src)
        self.assertIn("erp_status_test", src)
        self.assertIn("erp_provider_auth_headers", src)


class FaqRouteTest(unittest.TestCase):
    """Rev. 83 S18: public FAQ / knowledge base route."""

    def test_faq_route_registered(self):
        idx = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("case Faq              = 'faq';", idx)
        self.assertIn("FAQ / Wissensbasis", idx)

    def test_faq_mvc_files(self):
        self.assertTrue((APP / "pages" / "faq.php").is_file())
        self.assertTrue((APP / "controllers" / "faq.php").is_file())
        self.assertTrue((APP / "views" / "faq.php").is_file())
        ctrl = (APP / "controllers" / "faq.php").read_text(encoding="utf-8")
        self.assertIn("wiki_articles", ctrl)
        self.assertIn("title_en", ctrl)

    def test_faq_in_public_allowlist_and_nav(self):
        mode = (APP / "includes" / "app_mode.php").read_text(encoding="utf-8")
        self.assertIn("'faq'", mode)
        head = (APP / "includes" / "header.php").read_text(encoding="utf-8")
        self.assertIn("'faq' => [__t('FAQ', 'FAQ')", head)


class WeatherAndShiftsTest(unittest.TestCase):
    """Rev. 83 S19 (weather sim-first) + S20 (shift scheduling re-add)."""

    def test_weather_provider_sim_first(self):
        mod = (APP / "includes" / "weather.php").read_text(encoding="utf-8")
        for needle in (
            "function wetter_simuliert",
            "function wetter_aktuell",
            "CINEHAUS_WEATHER_LIVE",
            "CINEHAUS_WEATHER_URL",
            "source'    => 'sim'",
        ):
            self.assertIn(needle, mod)
        api = (APP / "api" / "internal.php").read_text(encoding="utf-8")
        self.assertIn("internal/v1/weather/current", api)
        spec = (
            REPO / "docs" / "05_openapi" / "cinehaus-internal-api-v1.yaml"
        ).read_text(encoding="utf-8")
        self.assertIn("/internal/v1/weather/current", spec)

    def test_shifts_schema_block(self):
        sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        self.assertIn("CREATE TABLE IF NOT EXISTS `Schicht`", sql)
        self.assertIn("Rev. 83 (S20", sql)

    def test_shifts_route_wired(self):
        idx = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("case AdminShifts          = 'admin_shifts';", idx)
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        self.assertIn("'admin_shifts'        => 'employees.manage'", auth)
        nav = (APP / "includes" / "management_nav.php").read_text(encoding="utf-8")
        self.assertIn("'admin_shifts'", nav)
        self.assertTrue((APP / "pages" / "admin_shifts.php").is_file())
        self.assertTrue((APP / "controllers" / "admin_shifts.php").is_file())
        self.assertTrue((APP / "views" / "admin_shifts.php").is_file())
        ctrl = (APP / "controllers" / "admin_shifts.php").read_text(encoding="utf-8")
        for needle in ("schicht_anlegen", "schicht_abbrechen", "schicht_loeschen", "shifts"):
            self.assertIn(needle, ctrl)


class SetupWizardAndGuiThemeTest(unittest.TestCase):
    """Rev. 83 S21 (setup wizard route) + S7 (Python GUI palette alignment)."""

    def test_setup_route_wired(self):
        idx = (APP / "index.php").read_text(encoding="utf-8")
        self.assertIn("case AdminSetup           = 'admin_setup';", idx)
        auth = (APP / "includes" / "auth.php").read_text(encoding="utf-8")
        self.assertIn("'admin_setup'         => 'system.manage'", auth)
        nav = (APP / "includes" / "admin_nav.php").read_text(encoding="utf-8")
        self.assertIn("'admin_setup'", nav)
        self.assertTrue((APP / "pages" / "admin_setup.php").is_file())
        ctrl = (APP / "controllers" / "admin_setup.php").read_text(encoding="utf-8")
        for needle in ("integration_enabled", "webadmin_kennung", "shifts"):
            self.assertIn(needle, ctrl)

    def test_setup_view_has_operator_commands(self):
        view = (APP / "views" / "admin_setup.php").read_text(encoding="utf-8")
        for needle in ("ensure_webadmin", "demo.sh", "install_clean", "backup_cinehaus.sh"):
            self.assertIn(needle, view)

    def test_gui_palette_boutique(self):
        # Rev. 85: palette in cinema_containercontrol; Rev. 86: Rust GUI.
        # Rev. 87: legacy Python removed — palette lives in src/theme.rs.
        gui = (
            REPO / "dev_and_test" / "cinema_containercontrol" / "src" / "theme.rs"
        ).read_text(encoding="utf-8")
        for needle in ("0xd4, 0xaf, 0x37", "0x0b, 0x0d, 0x12", "0x14, 0x18, 0x21"):
            self.assertIn(needle, gui)
        self.assertNotIn("0x3B, 0x8E, 0xD0", gui)


class AutomationScriptsTest(unittest.TestCase):
    """Rev. 83 automation: one-command verification sweep + setup script."""

    def test_verify_script_exists(self):
        p = REPO / "dev_and_test" / "tests" / "verify_rev83.sh"
        self.assertTrue(p.is_file())
        src = p.read_text(encoding="utf-8")
        for needle in (
            "test_rev83_*.py",
            "code_audit.py",
            "php_lint_fallback.py",
            "SKIP_DOCKER",
            "SKIP_HTTP",
            "SKIP_PHP",
            "docker-compose.yml",
            "summary: PASS=",
        ):
            self.assertIn(needle, src)

    def test_setup_script_exists(self):
        p = REPO / "dev_and_test" / "bin" / "rev83_setup.sh"
        self.assertTrue(p.is_file())
        src = p.read_text(encoding="utf-8")
        for needle in (
            "--yes",
            "--seed",
            "cinehaus-dev",
            "ensure_webadmin.php",
            "db-dml-grants.sh",
            "verify_rev83.sh",
            "cinehausdb.sql",
        ):
            self.assertIn(needle, src)


class BacklogCompletionTest(unittest.TestCase):
    """Rev. 83 backlog completion: S13/S15 wiring, S17 provision, S20 payroll, S22 tools, S23 schema."""

    def test_seats_occupied_via_gateway(self):
        src = (APP / "controllers" / "seats.php").read_text(encoding="utf-8")
        self.assertIn("booking_belegte_sitze(", src)

    def test_pos_api_uses_gateway(self):
        src = (APP / "controllers" / "admin_pos_api.php").read_text(encoding="utf-8")
        self.assertIn("pos_showtimes_gateway(", src)
        self.assertIn("admin_gateway.php", src)

    def test_erp_provision_targets_erp_db(self):
        src = (
            REPO / "dev_and_test" / "docker_containers" / "bin" / "erp-provision.sh"
        ).read_text(encoding="utf-8")
        self.assertIn("cinehaus-erp-db", src)
        self.assertIn("ERP_DB_ROOT_PASS", src)
        self.assertNotIn("KINO_DB_USER", src)

    def test_payroll_export_cli(self):
        p = APP / "cli" / "payroll_export.php"
        self.assertTrue(p.is_file())
        src = p.read_text(encoding="utf-8")
        # Rev. 84 (S4c): per-entry aggregation with surcharge split + cost
        # centers (replaces the Rev. 83 SQL aggregate columns).
        for needle in (
            "time_entries",
            "--monat=",
            "break_seconds",
            "payroll_surcharge_split",
            "NachtStunden;WochenendeStunden;FeiertagStunden;",
        ):
            self.assertIn(needle, src)

    def test_tools_env_editor_and_db_admin(self):
        for name in ("env_editor.py", "db_admin.py"):
            self.assertTrue((REPO / "dev_and_test" / "tools_dev" / name).is_file())
        envsrc = (
            REPO / "dev_and_test" / "tools_dev" / "env_editor.py"
        ).read_text(encoding="utf-8")
        for needle in ("--yes", "PASS", "SECRET", ".bak-"):
            self.assertIn(needle, envsrc)
        dbsrc = (REPO / "dev_and_test" / "tools_dev" / "db_admin.py").read_text(encoding="utf-8")
        for needle in ("backup_cinehaus.sh", "SHA256SUMS", "restore_cinehaus.sh"):
            self.assertIn(needle, dbsrc)

    def test_snack_nameen_schema(self):
        sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        self.assertIn("`NameEn` varchar(120) NULL AFTER `Name`", sql)
        self.assertIn("Rev. 83 (S23)", sql)


class ProdDeploymentTest(unittest.TestCase):
    """Rev. 83: production 5-container Docker deployment (VM, live/prod)."""

    def test_prod_compose_5_services(self):
        src = (REPO / "docker-compose.prod.apps.yml").read_text(encoding="utf-8")
        for needle in (
            "core-api",
            "public-web",
            "admin-suite",
            "pos-kiosk",
            "cinema-control",
            "CINEHAUS_APP_MODE: api",
            "CINEHAUS_APP_MODE: public",
            "CINEHAUS_APP_MODE: admin",
            "CINEHAUS_APP_MODE: pos",
            "CINEHAUS_APP_MODE: control",
            "CINEHAUS_SERVICE_TOKENS",
            "mariadb:11.4",
            "restart: unless-stopped",
            "internal: true",
        ):
            self.assertIn(needle, src)
        # the production DB must never publish a host port
        db_block = src[src.index("  db:"):src.index("  core-api:")]
        self.assertNotIn("ports:", db_block)

    def test_prod_runbook_and_preflight(self):
        self.assertTrue(
            (REPO / "docs" / "operations" / "prod_5container_deploy.md").is_file()
        )
        pre = REPO / "scripts" / "prod_5container_preflight.sh"
        self.assertTrue(pre.is_file())
        src = pre.read_text(encoding="utf-8")
        for needle in ("CINEHAUS_SERVICE_TOKENS", "KINO_WEBADMIN_PASSWORD", "FAIL="):
            self.assertIn(needle, src)

    def test_prod_compose_yaml_valid(self):
        try:
            import yaml
        except ImportError:
            self.skipTest("PyYAML not installed")
        doc = yaml.safe_load(
            (REPO / "docker-compose.prod.apps.yml").read_text(encoding="utf-8")
        )
        self.assertIn("services", doc)
        for svc in ("db", "core-api", "public-web", "admin-suite", "pos-kiosk", "cinema-control"):
            self.assertIn(svc, doc["services"])


if __name__ == "__main__":
    unittest.main()
