#!/usr/bin/env python3
"""Static wiring tests for the Rev. 86 Dev/Test SSO auto-login fallback.

No PHP runtime needed — asserts cross-file consistency:
  * login.php falls back to a server-side Dev/Test auto-login when the OIDC
    IdP (Authentik) is unreachable
  * the fallback is env-gated (CINEHAUS_SSO_DEV_LOGIN / _PASSWORD) and never
    hardcodes the dev password in app code
  * same auth chain as the form POST (LDAP first, local break-glass, F-19)
  * dev stack .env.example documents the keys with empty defaults
  * credentials JSON/MD list the default dev account
"""

from __future__ import annotations

import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
if ROOT.name == "dev_and_test":
    ROOT = ROOT.parent
KINO = ROOT / "app"
DEV = ROOT / "dev_and_test" / "docker_containers"
CREDS = ROOT / "dev_and_test" / "credentials"


class Rev86SsoDevAutoLoginTest(unittest.TestCase):
    """SSO button → auto-login with the fictional Dev/Test account."""

    @classmethod
    def setUpClass(cls) -> None:
        cls.login = (KINO / "controllers" / "login.php").read_text(encoding="utf-8")
        cls.env_example = (DEV / ".env.example").read_text(encoding="utf-8")
        cls.creds_json = json.loads(
            (CREDS / "credentials.json").read_text(encoding="utf-8"))
        cls.creds_md = (CREDS / "02_app_accounts.md").read_text(encoding="utf-8")

    def test_fallback_gated_by_env(self) -> None:
        self.assertIn("getenv('CINEHAUS_SSO_DEV_LOGIN')", self.login)
        self.assertIn("getenv('CINEHAUS_SSO_DEV_PASSWORD')", self.login)
        self.assertIn("sso_dev_auto_login", self.login)

    def test_fallback_runs_after_oidc_attempt(self) -> None:
        # The fallback only triggers when the OIDC authorize URL failed.
        self.assertIn("$authUrl['ok']", self.login)
        self.assertLess(self.login.find("$authUrl['ok']"),
                        self.login.find("sso_dev_auto_login($devLogin"))

    def test_auth_chain_matches_post_handler(self) -> None:
        self.assertIn("ldap_anmeldung($login, $password)", self.login)
        self.assertIn("password_verify($password", self.login)
        self.assertIn("benutzer_eingeloggt(", self.login)
        self.assertIn("SSO dev auto-login", self.login)
        # F-19/R-03: a definitive LDAP rejection never falls back to local.
        self.assertIn("no local fallback", self.login)

    def test_no_hardcoded_dev_password_in_app_code(self) -> None:
        self.assertNotIn("Admin#2026!", self.login)

    def test_env_example_documents_empty_defaults(self) -> None:
        self.assertIn("CINEHAUS_SSO_DEV_LOGIN=\n", self.env_example)
        self.assertIn("CINEHAUS_SSO_DEV_PASSWORD=\n", self.env_example)

    def test_credentials_list_sso_dev_account(self) -> None:
        block = self.creds_json.get("sso_dev_autologin", {})
        self.assertEqual(block.get("login"), "admin@cinehaus.local")
        self.assertTrue(block.get("password"))
        self.assertIn("CINEHAUS_SSO_DEV_LOGIN", self.creds_md)


if __name__ == "__main__":
    unittest.main()
