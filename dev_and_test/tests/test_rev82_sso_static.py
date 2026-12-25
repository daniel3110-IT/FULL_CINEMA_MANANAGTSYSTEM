#!/usr/bin/env python3
"""
Static wiring tests for the Rev. 82 Authentik SSO (OIDC) integration.

No PHP runtime / database / Docker required — asserts cross-file consistency:
  * SSO config + OIDC client modules exist and expose the expected symbols
  * login/logout/callback wiring (auto-redirect, PKCE state, single logout)
  * admin_sso route + sso.manage permission + nav + SQL seed (mgmt-only)
  * dev-stack: Authentik services, blueprints, provision script, .env keys
  * SSO disabled by default (integration flag false)

Run:  python3 -m unittest discover -s dev_and_test/tests \
          -p 'test_rev82_sso_static.py' -v
"""

from __future__ import annotations

import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"
DEV = ROOT / "dev_and_test" / "docker_containers"


def read_app(rel: str) -> str:
    return (KINO / rel).read_text(encoding="utf-8")


def read_dev(rel: str) -> str:
    return (DEV / rel).read_text(encoding="utf-8")


class Rev82SsoConfigTest(unittest.TestCase):
    """SSO config resolution + OIDC client modules."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.config = read_app("includes/sso_config.php")
        cls.client = read_app("includes/sso_client.php")

    def test_config_symbols(self) -> None:
        for sym in ("function authentik_konfig", "function authentik_ist_aktiv",
                    "function authentik_default_role_map", "function authentik_aktiv_quelle"):
            self.assertIn(sym, self.config)

    def test_config_uses_integration_flag(self) -> None:
        self.assertIn("integration_enabled('authentik')", self.config)
        self.assertIn("authentik_aktiv", self.config)
        self.assertIn("sso_manuell_aktiv", self.config)

    def test_default_role_map_covers_rbac_roles(self) -> None:
        for role in ("'mgmt'", "'mitarbeiter'", "'kunde'"):
            self.assertIn(role, self.config)
        # Rev. 92: cinema_management is the consolidated admin role (was admins).
        self.assertIn("'cinema_management'", self.config)
        self.assertIn("=> 'mgmt'", self.config)

    def test_client_class_and_methods(self) -> None:
        self.assertIn("final class AuthentikSsoClient", self.client)
        for m in ("function discover", "function authorizeUrl", "function exchangeCode",
                  "function userInfo", "function idTokenClaims", "function mapRole",
                  "function testConnection", "function pkce_challenge"):
            self.assertIn(m, self.client)

    def test_no_external_oidc_library(self) -> None:
        self.assertIn("curl_init", self.client)
        self.assertNotIn("vendor/", self.client)


class Rev82LoginFlowTest(unittest.TestCase):
    """login / logout / callback wiring + route registration."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.login = read_app("controllers/login.php")
        cls.logout = read_app("controllers/logout.php")
        cls.callback = read_app("controllers/sso_callback.php")
        cls.index = read_app("index.php")

    def test_login_auto_redirect_wiring(self) -> None:
        self.assertIn("authentik_ist_aktiv()", self.login)
        self.assertIn("$_SESSION['sso_state']", self.login)
        self.assertIn("$_SESSION['sso_verifier']", self.login)

    def test_logout_single_logout(self) -> None:
        self.assertIn("end_session_endpoint", self.logout)
        self.assertIn("authentik_ist_aktiv()", self.logout)

    def test_callback_guards_and_provisioning(self) -> None:
        self.assertIn("hash_equals", self.callback)
        self.assertIn("exchangeCode", self.callback)
        self.assertIn("benutzer_eingeloggt", self.callback)
        self.assertIn("auth_source", self.callback)
        self.assertIn("mapRole", self.callback)

    def test_routes_registered(self) -> None:
        self.assertIn("case SsoCallback", self.index)
        self.assertIn("case AdminSso", self.index)
        self.assertIn("$roh === 'sso_callback'", self.index)
        self.assertIn("'admin_sso'", self.index)


class Rev82AdminPanelTest(unittest.TestCase):
    """admin_sso page, permission gate, navigation, SQL seed."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.auth = read_app("includes/auth.php")
        cls.nav = read_app("includes/admin_nav.php")
        cls.ctrl = read_app("controllers/admin_sso.php")
        cls.view = read_app("views/admin_sso.php")
        cls.sql = read_app("sql/cinehausdb.sql")

    def test_permission_gate_is_mgmt_only(self) -> None:
        self.assertIn("'admin_sso'", self.auth)
        self.assertIn("sso.manage", self.auth)
        # mgmt-only by short-circuit: no RolleRecht INSERT seeds sso.manage.
        for line in self.sql.splitlines():
            if "sso.manage" in line and "INSERT" in line.upper():
                self.fail(f"sso.manage must not be seeded to a role: {line!r}")

    def test_admin_page_and_nav(self) -> None:
        self.assertIn("requireRolle('mgmt')", self.ctrl)
        self.assertIn("sso_toggle", self.ctrl)
        self.assertIn("sso_speichern", self.ctrl)
        self.assertIn("'admin_sso'", self.nav)
        self.assertIn("csrf_token", self.view)

    def test_sql_config_seed(self) -> None:
        self.assertIn("authentik_aktiv", self.sql)
        self.assertIn("Rev. 82", self.sql)


class Rev82DevStackTest(unittest.TestCase):
    """Authentik containers, blueprints, provision script, env keys."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.compose = read_dev("docker-compose.yml")
        cls.env = read_dev(".env.example")
        cls.integ = read_dev("integrations.example.json")

    def test_compose_services(self) -> None:
        for svc in ("authentik-server:", "authentik-worker:", "authentik-db:", "authentik-redis:"):
            self.assertIn(svc, self.compose)
        self.assertIn('profiles: ["sso"]', self.compose)
        self.assertIn("127.0.0.1:9000:9000", self.compose)
        self.assertIn("./authentik/blueprints:/blueprints:ro", self.compose)

    def test_blueprints_exist(self) -> None:
        for bp in ("00_ldap_source.yaml", "01_oidc_cinehaus.yaml", "02_oidc_nextcloud.yaml"):
            path = DEV / "authentik" / "blueprints" / bp
            self.assertTrue(path.is_file(), f"missing blueprint {bp}")

    def test_provision_script_exists(self) -> None:
        script = DEV / "bin" / "authentik-provision.sh"
        self.assertTrue(script.is_file())
        self.assertIn("--profile sso", script.read_text(encoding="utf-8"))

    def test_env_keys_present(self) -> None:
        for key in ("AUTHENTIK_SECRET_KEY", "CINEHAUS_SSO_CLIENT_SECRET",
                    "CINEHAUS_SSO_ISSUER", "NEXTCLOUD_OIDC_CLIENT_SECRET"):
            self.assertIn(key + "=", self.env)

    def test_sso_disabled_by_default(self) -> None:
        self.assertIn('"authentik": false', self.integ)


if __name__ == "__main__":
    unittest.main()

