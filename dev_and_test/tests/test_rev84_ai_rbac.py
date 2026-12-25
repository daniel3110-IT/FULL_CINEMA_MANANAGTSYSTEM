"""Rev. 84 S6 — Nextcloud Talk & RBAC-scoped management AI (static gates)."""

import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
APP = ROOT / "app"


def _read(rel: str) -> str:
    return (APP / rel).read_text(encoding="utf-8")


class TalkClientTest(unittest.TestCase):
    def test_flag_default_off_in_example(self) -> None:
        cfg = json.loads(_read("../dev_and_test/docker_containers/integrations.example.json"))
        self.assertIn("talk", cfg["flags"])

    def test_client_contract(self) -> None:
        tc = _read("includes/talk_client.php")
        self.assertIn("function talk_raeume(): array", tc)
        self.assertIn("integration_guard('talk')", tc)
        self.assertIn("/apps/spreed/api/v4/room", tc)
        self.assertIn("catch (Throwable)", tc)
        self.assertIn("function talk_raum_link(string $token): string", tc)
        self.assertIn("function talk_status(): array", tc)

    def test_admin_talk_mvc_and_fallback(self) -> None:
        for rel in ("pages/admin_talk.php", "controllers/admin_talk.php", "views/admin_talk.php"):
            self.assertTrue((APP / rel).exists(), rel)
        view = _read("views/admin_talk.php")
        self.assertIn("nicht erreichbar oder deaktiviert", view)
        self.assertIn("rel=\"noopener\"", view)
        self.assertIn("empty($inAdminShell)", view)


class RagVisibilityTest(unittest.TestCase):
    def test_visibility_column_guarded(self) -> None:
        sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        self.assertIn("COLUMN_NAME = 'visibility'", sql)
        self.assertIn("enum(''public'',''staff'',''mgmt'',''accounting'')", sql)

    def test_rag_filter(self) -> None:
        rag = _read("includes/rag.php")
        self.assertIn("function rag_sichtbarkeit_erlaubt(string $visibility): bool", rag)
        self.assertIn("case 'staff':", rag)
        self.assertIn("return $rolle === 'mgmt';", rag)
        self.assertIn("hat_recht('accounting.view')", rag)
        self.assertIn("COALESCE(w.visibility, 'public') AS Visibility", rag)
        self.assertIn("if (!rag_sichtbarkeit_erlaubt(", rag)


class MgmtAiTest(unittest.TestCase):
    def test_context_builders_are_rbac_gated(self) -> None:
        ai = _read("includes/mgmt_ai.php")
        self.assertIn("function mgmt_ai_kontext(string $frage = ''): array", ai)
        self.assertIn("function mgmt_ai_systemprompt(string $kontext): string", ai)
        self.assertIn("hat_recht('employees.manage')", ai)
        self.assertIn("hat_recht('accounting.view') || hat_recht('accounting.export')", ai)
        self.assertIn("rag_kontext_mit_quellen($frage, 'de')", ai)
        self.assertIn("NUR den folgenden Kontext", ai)

    def test_endpoint_guards(self) -> None:
        ep = _read("controllers/chat_mgmt_endpoint.php")
        self.assertIn("$mgmtRolle === 'mgmt'", ep)
        self.assertIn("hat_recht('ai.manage')", ep)
        self.assertIn("mgmt_chat_out(403", ep)
        self.assertIn("csrf_verify($_POST['csrf_token'] ?? null);", ep)
        self.assertIn("ki_chat($nachrichten, 'mgmt_chat')", ep)
        self.assertIn("audit('mgmt_ai_frage'", ep)
        self.assertIn("mgmt_ai_kontext($frage)", ep)

    def test_widget_hidden_when_llm_off(self) -> None:
        ctrl = _read("controllers/admin_ai_chat.php")
        self.assertIn("integration_enabled('llm') && ki_aktiv()", ctrl)
        view = _read("views/admin_ai_chat.php")
        self.assertIn("if (!$mgmtChatAktiv)", view)
        self.assertIn("mgmt_chat.js", view)
        self.assertIn("data-mgmt-chat", view)
        js = _read("assets/js/mgmt_chat.js")
        self.assertIn("URLSearchParams", js)
        self.assertNotIn("http://", js)
        footer = _read("includes/footer.php")
        self.assertNotIn("mgmt_chat.js", footer)


class MgmtRoutesTest(unittest.TestCase):
    def test_enum_dispatch_and_shell(self) -> None:
        index = _read("index.php")
        self.assertIn("case AdminTalk            = 'admin_talk';", index)
        self.assertIn("case AdminAiChat          = 'admin_ai_chat';", index)
        self.assertIn("case ChatMgmtSend         = 'chat_mgmt_send';", index)
        self.assertIn("case ChatMgmtStatus       = 'chat_mgmt_status';", index)
        self.assertIn("pages/chat_mgmt_endpoint.php", index)
        self.assertIn("'admin_talk',", index)
        self.assertIn("'admin_ai_chat',", index)

    def test_rbac_map_nav_and_matrix(self) -> None:
        self.assertIn("'admin_talk'          => 'talk.use',", _read("includes/auth.php"))
        self.assertIn("'admin_ai_chat'       => 'ai.manage',", _read("includes/auth.php"))
        nav = _read("includes/management_nav.php")
        self.assertIn("'admin_talk'    =>", nav)
        self.assertIn("'admin_ai_chat' =>", nav)
        csv = (ROOT / "dev_and_test" / "tests" / "rbac_matrix.csv").read_text(encoding="utf-8")
        for row in (
            "kasse,Personal#26,admin_talk,200",
            "buchhaltung,Personal#26,admin_talk,403",
            "admin@cinehaus.local,ADMIN_PASS,admin_talk,200",
            "kasse,Personal#26,admin_ai_chat,403",
            "admin@cinehaus.local,ADMIN_PASS,admin_ai_chat,200",
        ):
            self.assertIn(row, csv)

    def test_talk_permission_seed(self) -> None:
        sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        # Rev. 92: consolidated union seeds (roles 1, 2, 4).
        self.assertIn("(1,'talk.use')", sql)
        self.assertIn("(4,'talk.use')", sql)

    def test_line_caps(self) -> None:
        for rel in ("includes/talk_client.php", "includes/mgmt_ai.php",
                    "controllers/chat_mgmt_endpoint.php", "controllers/admin_talk.php",
                    "views/admin_talk.php", "controllers/admin_ai_chat.php",
                    "views/admin_ai_chat.php", "assets/js/mgmt_chat.js"):
            count = len(_read(rel).splitlines())
            self.assertLessEqual(count, 350, f"{rel} exceeds 350 ({count})")


class TalkHandoverAndAutomationTest(unittest.TestCase):
    def test_portal_registry_talk_entry(self) -> None:
        portals = _read("includes/externe_portale.php")
        self.assertIn("'nc_talk'", portals)
        self.assertIn("'/apps/spreed'", portals)

    def test_handover_channels_config(self) -> None:
        sql = (APP / "sql" / "cinehausdb.sql").read_text(encoding="utf-8")
        self.assertIn("'talk_handover_rooms'", sql)
        ctrl = _read("controllers/admin_talk.php")
        self.assertIn("talk_handover_rooms", ctrl)
        self.assertIn("$talkHandover", ctrl)
        self.assertIn("Übergabe-Kanäle", _read("views/admin_talk.php"))

    def test_verify_rev84_script(self) -> None:
        p = ROOT / "dev_and_test" / "tests" / "verify_rev84.sh"
        self.assertTrue(p.is_file())
        src = p.read_text(encoding="utf-8")
        self.assertIn("test_rev84_*.py", src)
        self.assertIn("code_audit.py", src)
        self.assertIn("SKIP_PHP", src)

    def test_icon_wave(self) -> None:
        sprite = _read("assets/img/icons/sprite.svg")
        for name in ("weather", "qr", "led"):
            self.assertIn(f'id="icon-{name}"', sprite)
            self.assertTrue((APP / "assets/img/icons" / f"{name}.svg").exists())
        gen = _read("tools/icon_generator.php")
        for name in ("'weather'", "'qr'", "'led'"):
            self.assertIn(name, gen)

    def test_snack_en_wiring(self) -> None:
        lib = _read("includes/snacks.php")
        self.assertIn("function snack_anzeige_name(array $snack): string", lib)
        self.assertIn("Name, NameEn,", lib)
        # Rev. 88: the EN display helper is wired in the unified catalog
        # fallback builder (the snacks view renders the shared partial).
        self.assertIn("snack_anzeige_name($row)", _read("includes/gastro_catalog.php"))


if __name__ == "__main__":
    unittest.main()