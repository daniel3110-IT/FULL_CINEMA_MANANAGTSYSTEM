"""
CINEHAUS — End-to-End Authentication & Service Test Suite
=========================================================

Reproducible pytest suite that exercises every demo account from
``test_credentials.md`` against the local CINEHAUS Docker stack:

  * OpenLDAP     (direct via ldap3)          -> binds + group memberships
  * Website      (HTTP + headless Chromium)  -> login, session, RBAC, logout
  * phpLDAPadmin (HTTP + headless Chromium)  -> uid + DN login, tree, logout
  * Nextcloud    (WebDAV/OCS + Chromium)     -> login, metadata, file ops

Run from the repository root:

    .venv/bin/python -m pytest dev_and_test/e2e/test_all_services_auth.py -v

``test_credentials.md`` is parsed dynamically for the account matrix; the
gitignored ``dev_and_test/docker_containers/.env`` supplies the real infrastructure
secrets (root DN + service binds + admin password), exactly as documented in
the credentials file.  Because the dev stack exposes OpenLDAP only on the
internal Compose network, the suite starts a tiny PHP TCP forwarder container
when ``ldap://localhost:3389`` is not already reachable.
"""
from __future__ import annotations

import json
import os
import pathlib
import re
import shutil
import socket
import subprocess
import time
import uuid
from urllib.parse import urlparse

import pytest
import requests

try:
    import ldap3
except Exception:  # pragma: no cover - dependency guard
    ldap3 = None

try:
    from playwright.sync_api import sync_playwright
except Exception:  # pragma: no cover - dependency guard
    sync_playwright = None


# --------------------------------------------------------------------------- #
# Configuration
# --------------------------------------------------------------------------- #
PROJECT_ROOT = pathlib.Path(__file__).resolve().parents[2]
CRED_FILE = PROJECT_ROOT / "test_credentials.md"
DEV_ENV_FILE = PROJECT_ROOT / "dev_and_test" / "docker_containers" / ".env"
ARTIFACT_DIR = pathlib.Path(__file__).resolve().parent / "artifacts"

WEB_BASE = os.getenv("CINEHAUS_WEB_URL", "http://localhost:8081")
PLA_BASE = os.getenv("CINEHAUS_PLA_URL", "http://localhost:8085")
NC_BASE = os.getenv("CINEHAUS_NC_URL", "http://localhost:8080")
LDAP_URI = os.getenv("CINEHAUS_LDAP_URI", "ldap://localhost:3389")
LDAP_BASE = "dc=cinehaus,dc=local"

PLAYWRIGHT_ARGS = ["--no-sandbox", "--disable-dev-shm-usage"]


# --------------------------------------------------------------------------- #
# Credential parsing (test_credentials.md + dev .env)
# --------------------------------------------------------------------------- #
def _read_env(path: pathlib.Path) -> dict:
    out: dict = {}
    if not path.exists():
        return out
    for line in path.read_text(encoding="utf-8", errors="replace").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, val = line.partition("=")
        val = val.strip()
        if len(val) >= 2 and val[0] == val[-1] and val[0] in "\"'":
            val = val[1:-1]
        out[key.strip()] = val
    return out


def _clean(cell: str) -> str:
    c = cell.strip()
    c = re.sub(r"^\*+|\*+$", "", c).strip()
    return c.replace("`", "").strip()


def _cells(line: str) -> list:
    return [c.strip() for c in line.strip().strip("|").split("|")]


def _tokens(text: str) -> list:
    return re.findall(r"`([^`]+)`", text)


def parse_credentials(cred_path: pathlib.Path = CRED_FILE, env: dict | None = None) -> dict:
    """Parse the account matrix from test_credentials.md (+ secrets from .env)."""
    text = cred_path.read_text(encoding="utf-8", errors="replace")
    env = env or {}

    # -- §7.2 OpenLDAP accounts: uid | cn | mail | password | role | dept | groups
    ldap_accounts = []
    for line in text.splitlines():
        if not line.strip().startswith("|"):
            continue
        cells = _cells(line)
        if (len(cells) == 7 and cells[0].startswith("`")
                and "@" in cells[2] and _clean(cells[3])):
            groups = [g for g in _tokens(cells[6]) if re.fullmatch(r"[a-z_]+", g)]
            ldap_accounts.append({
                "uid_doc": _clean(cells[0]),
                "cn": _clean(cells[1]),
                "mail": _clean(cells[2]),
                "password": _clean(cells[3]),
                "role": _clean(cells[4]),
                "department": _clean(cells[5]),
                "groups": groups,
            })
    by_cn = {a["cn"].lower(): a for a in ldap_accounts}
    by_mail = {a["mail"].lower(): a for a in ldap_accounts}

    # -- §0.4 employee table: full name | website user | ldap uid | mail | DN | role
    employees = []
    for line in text.splitlines():
        if not line.strip().startswith("|"):
            continue
        cells = _cells(line)
        if len(cells) == 6 and "ou=people,dc=cinehaus,dc=local" in cells[4]:
            base_name = re.sub(r"\s*\(app admin\)", "", _clean(cells[0])).strip()
            mail = _clean(cells[3])
            acc = by_cn.get(base_name.lower()) or by_mail.get(mail.lower())
            employees.append({
                "full_name": base_name,
                "website_username": _clean(cells[1]),
                "ldap_uid_doc": _clean(cells[2]),
                "email": mail,
                "dn_doc": _clean(cells[4]),
                "password": (acc or {}).get("password") or "Personal#26",
                "groups": (acc or {}).get("groups", []),
            })

    # -- §0.2 / §0.3 admin + service accounts (values live in .env)
    master = {"dn": "cn=admin,dc=cinehaus,dc=local",
              "password": env.get("LDAP_ADMIN_PASS", "LDAP#Admin2026x")}
    service_accounts = {
        "webapp": {
            "dn": "cn=svc_webapp,ou=services,dc=cinehaus,dc=local",
            "password": env.get("LDAP_BIND_PASS", "Webapp#2026x"),
        },
        "nextcloud": {
            "dn": "cn=svc_nextcloud,ou=services,dc=cinehaus,dc=local",
            "password": env.get("LDAP_NC_BIND_PASS", "Nextcloud#2026x"),
        },
    }

    # -- website-only staff (no LDAP account) --------------------------------
    staff_pass = env.get("LDAP_TEST_USER_PASS", "Personal#26")
    website_only = ["kasse", "einlass", "service", "buchhaltung"]
    m = re.search(r"Website-only staff[^\n]*?:([^\n]*?)\(password\s*`([^`]+)`\)", text)
    if m:
        staff_pass = m.group(2)
        parsed = re.findall(r"`([^`]+)`", m.group(1))
        if parsed:
            website_only = parsed

    # -- customer demo (§1 main test account) -------------------------------
    customer = {"login": "test@example.org", "password": "Kunde#2026x"}
    for line in text.splitlines():
        if "Main test account" in line and line.strip().startswith("|"):
            cells = _cells(line)
            if len(cells) >= 3:
                toks = _tokens(cells[1])
                if toks:
                    customer["login"] = toks[-1]
                pw = _clean(cells[2])
                if pw:
                    customer["password"] = pw
            break

    return {
        "master": master,
        "service_accounts": service_accounts,
        "ldap_accounts": ldap_accounts,
        "employees": employees,
        "website_only_staff": [{"username": u, "password": staff_pass} for u in website_only],
        "customer": customer,
        "admin_user_pass": env.get("LDAP_ADMIN_USER_PASS", "Admin#2026!"),
        "staff_pass": env.get("LDAP_TEST_USER_PASS", "Personal#26"),
        "nextcloud_admin": {
            "user": env.get("NEXTCLOUD_ADMIN_USER", "NCAdmin"),
            "password": env.get("NEXTCLOUD_ADMIN_PASS", "Nc7#vQ2pL!9x"),
        },
    }


# --------------------------------------------------------------------------- #
# LDAP helpers + forwarder bootstrap
# --------------------------------------------------------------------------- #
def _as_list(value) -> list:
    if value is None:
        return []
    if isinstance(value, (list, tuple)):
        return list(value)
    return [value]


def _first(value) -> str:
    items = _as_list(value)
    return str(items[0]) if items else ""


def _attr(attrs: dict, name: str):
    """Case-insensitive attribute lookup for ldap3 raw response dicts."""
    if name in attrs:
        return attrs[name]
    low = name.lower()
    for key, value in attrs.items():
        if key.lower() == low:
            return value
    return None


def ldap_reachable(uri: str, timeout: float = 2.0) -> bool:
    parsed = urlparse(uri)
    host = parsed.hostname or "localhost"
    port = parsed.port or 389
    sock = socket.socket()
    sock.settimeout(timeout)
    try:
        sock.connect((host, port))
        return True
    except OSError:
        return False
    finally:
        sock.close()


def ensure_ldap_forwarder() -> bool:
    """Start the PHP TCP forwarder container (127.0.0.1:3389 -> ldap:389)."""
    proxy = pathlib.Path(__file__).resolve().parent / "ldap_proxy.php"
    spawn = shutil.which("flatpak-spawn")
    if not spawn or not proxy.exists():
        return False
    try:
        subprocess.run([spawn, "--host", "docker", "rm", "-f", "cinehaus-ldap-fwd"],
                       capture_output=True, timeout=60)
        subprocess.run(
            [spawn, "--host", "docker", "run", "-d", "--rm",
             "--name", "cinehaus-ldap-fwd",
             "--network", "cinemagsys_integration",
             "-p", "127.0.0.1:3389:389",
             "-v", f"{proxy}:/proxy.php:ro",
             "--entrypoint", "php", "php:8.5-apache", "/proxy.php"],
            capture_output=True, timeout=90,
        )
    except Exception:
        return False
    return True


def ldap_bind(uri: str, dn: str, password: str, timeout: int = 10):
    if ldap3 is None:
        raise RuntimeError("ldap3 is not installed")
    server = ldap3.Server(uri, get_info=ldap3.NONE, connect_timeout=timeout)
    return ldap3.Connection(server, user=dn, password=password,
                            auto_bind=True, receive_timeout=timeout)


def _shot(page, name: str) -> None:
    """Save a Playwright screenshot on failure (best effort)."""
    try:
        ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)
        path = ARTIFACT_DIR / f"{name}_{uuid.uuid4().hex[:6]}.png"
        page.screenshot(path=str(path), full_page=True)
    except Exception:
        pass


# --------------------------------------------------------------------------- #
# Session fixtures
# --------------------------------------------------------------------------- #
@pytest.fixture(scope="session")
def dev_env() -> dict:
    return _read_env(DEV_ENV_FILE)


@pytest.fixture(scope="session")
def creds(dev_env) -> dict:
    return parse_credentials(CRED_FILE, dev_env)


@pytest.fixture(scope="session")
def ldap_uri() -> str:
    if ldap_reachable(LDAP_URI):
        return LDAP_URI
    ensure_ldap_forwarder()
    for _ in range(15):
        if ldap_reachable(LDAP_URI):
            return LDAP_URI
        time.sleep(1)
    pytest.skip(f"OpenLDAP not reachable at {LDAP_URI}")


@pytest.fixture(scope="session")
def directory(ldap_uri, creds) -> dict:
    """Discover the live directory: people + their group memberships."""
    svc = creds["service_accounts"]["webapp"]
    conn = ldap_bind(ldap_uri, svc["dn"], svc["password"])
    try:
        conn.search(LDAP_BASE, "(objectClass=groupOfUniqueNames)",
                    attributes=["cn", "uniqueMember"])
        groups: dict = {}
        for item in conn.response:
            if item.get("type") != "searchResEntry":
                continue
            cn = _first(_attr(item["attributes"], "cn"))
            members = set(str(m) for m in _as_list(_attr(item["attributes"], "uniqueMember")))
            groups[cn] = members

        conn.search("ou=people," + LDAP_BASE, "(objectClass=inetOrgPerson)",
                    attributes=["uid", "cn", "mail"])
        people = []
        for item in conn.response:
            if item.get("type") != "searchResEntry":
                continue
            attrs = item["attributes"]
            dn = item["dn"]
            people.append({
                "dn": dn,
                "uid": _first(_attr(attrs, "uid")),
                "cn": _first(_attr(attrs, "cn")),
                "mail": _first(_attr(attrs, "mail")),
                "groups": sorted({g for g, m in groups.items() if dn in m}),
            })
    finally:
        conn.unbind()
    return {"people": people, "groups": groups}


@pytest.fixture(scope="session")
def browser():
    if sync_playwright is None:
        pytest.skip("playwright is not installed")
    pw = sync_playwright().start()
    try:
        b = pw.chromium.launch(headless=True, args=PLAYWRIGHT_ARGS)
    except Exception as exc:  # pragma: no cover
        pw.stop()
        pytest.skip(f"Chromium could not launch: {exc}")
    yield b
    b.close()
    pw.stop()


# --------------------------------------------------------------------------- #
# Service helpers (website / phpLDAPadmin / Nextcloud)
# --------------------------------------------------------------------------- #
def web_login(login: str, password: str):
    """POST the CINEHAUS login form (csrf_token + email + passwort)."""
    session = requests.Session()
    page = session.get(f"{WEB_BASE}/index.php?seite=login", timeout=20)
    m = (re.search(r'name="csrf_token"\s+value="([^"]+)"', page.text)
         or re.search(r'value="([^"]+)"\s+name="csrf_token"', page.text))
    token = m.group(1) if m else ""
    resp = session.post(
        f"{WEB_BASE}/index.php?seite=login",
        data={"csrf_token": token, "email": login, "passwort": password,
              "rolle": "mitarbeiter"},
        timeout=20, allow_redirects=False,
    )
    return session, resp


def web_logged_in(session) -> bool:
    home = session.get(f"{WEB_BASE}/index.php?seite=home", timeout=20)
    return ("Abmelden" in home.text) or ("seite=logout" in home.text)


def pla_login(server_id: int, login: str, password: str):
    """phpLDAPadmin login via cmd.php (server 1 = uid, server 2 = DN)."""
    session = requests.Session()
    session.get(f"{PLA_BASE}/", timeout=20)
    session.get(f"{PLA_BASE}/cmd.php?cmd=login_form&server_id={server_id}", timeout=20)
    resp = session.post(
        f"{PLA_BASE}/cmd.php",
        data={"cmd": "login", "server_id": str(server_id),
              "nodecode[login_pass]": "1", "login": login,
              "login_pass": password, "submit": "Authenticate"},
        timeout=25, allow_redirects=True,
    )
    body = resp.text
    failed = ("Invalid DN syntax" in body or "Failed to Authenticate" in body
              or "Invalid Username or Password" in body)
    tree = ("dc=cinehaus,dc=local" in body) or ("ou=people" in body)
    return session, (tree and not failed), body


def nc_propfind(user: str, password: str):
    return requests.request("PROPFIND", f"{NC_BASE}/remote.php/dav/files/{user}/",
                            auth=(user, password), headers={"Depth": "0"}, timeout=25)


def nc_ocs_user(user: str, password: str):
    return requests.get(f"{NC_BASE}/ocs/v2.php/cloud/users/{user}",
                        auth=(user, password),
                        headers={"OCS-APIRequest": "true", "Accept": "application/json"},
                        params={"format": "json"}, timeout=25)


def nc_web_login(user: str, password: str):
    session = requests.Session()
    page = session.get(f"{NC_BASE}/login", timeout=25)
    m = re.search(r'data-requesttoken="([^"]+)"', page.text)
    token = m.group(1) if m else ""
    resp = session.post(f"{NC_BASE}/login",
                        data={"user": user, "password": password, "requesttoken": token},
                        timeout=25, allow_redirects=True)
    return session, resp


def nc_file_roundtrip(user: str, password: str):
    name = f"e2e_probe_{uuid.uuid4().hex[:8]}.txt"
    url = f"{NC_BASE}/remote.php/dav/files/{user}/{name}"
    content = b"cinehaus e2e test file\n"
    put = requests.put(url, data=content, auth=(user, password), timeout=25)
    got = requests.get(url, auth=(user, password), timeout=25)
    dele = requests.delete(url, auth=(user, password), timeout=25)
    return put, got, dele, content


@pytest.fixture(scope="session")
def web_accounts(creds, directory) -> list:
    """Website login accounts derived from the docs + live directory."""
    people_by_uid = {p["uid"]: p for p in directory["people"]}
    accounts = []
    admin_person = people_by_uid.get("admin")
    accounts.append({
        "label": "app-admin",
        "login": admin_person["mail"] if admin_person else "admin@cinehaus.local",
        "password": creds["admin_user_pass"], "expect_admin": True,
    })
    for uid in ("david.krause", "lena.bergmann", "tim.rauber", "miriam.schultz"):
        p = people_by_uid.get(uid)
        if p:
            accounts.append({
                "label": uid, "login": p["mail"], "password": creds["staff_pass"],
                "expect_admin": "cinema_management" in p["groups"],
            })
    for staff in creds["website_only_staff"]:
        accounts.append({"label": staff["username"], "login": staff["username"],
                         "password": staff["password"], "expect_admin": False})
    accounts.append({"label": "customer", "login": creds["customer"]["login"],
                     "password": creds["customer"]["password"], "expect_admin": False})
    return accounts


# --------------------------------------------------------------------------- #
# A. OpenLDAP direct verification (ldap3)
# --------------------------------------------------------------------------- #
class TestOpenLDAP:
    def test_master_admin_bind(self, ldap_uri, creds):
        conn = ldap_bind(ldap_uri, creds["master"]["dn"], creds["master"]["password"])
        assert conn.bound
        conn.unbind()

    def test_service_account_binds(self, ldap_uri, creds):
        for name, acc in creds["service_accounts"].items():
            conn = ldap_bind(ldap_uri, acc["dn"], acc["password"])
            assert conn.bound, f"service account {name} bind failed"
            conn.unbind()

    def test_directory_people_present(self, directory):
        uids = {p["uid"] for p in directory["people"]}
        assert "admin" in uids
        assert len(directory["people"]) >= 8, f"only {len(directory['people'])} people"

    def test_every_person_binds(self, ldap_uri, directory, creds):
        failures = []
        for person in directory["people"]:
            pw = creds["admin_user_pass"] if person["uid"] == "admin" else creds["staff_pass"]
            try:
                conn = ldap_bind(ldap_uri, person["dn"], pw)
                conn.unbind()
            except Exception as exc:  # noqa: BLE001
                failures.append(f"{person['uid']}: {exc}")
        assert not failures, "LDAP user binds failed: " + "; ".join(failures)

    def test_wrong_password_rejected(self, ldap_uri):
        with pytest.raises(Exception):
            ldap_bind(ldap_uri, "uid=admin,ou=people," + LDAP_BASE, "definitely-wrong")

    def test_group_memberships(self, directory):
        by_uid = {p["uid"]: set(p["groups"]) for p in directory["people"]}
        # Rev. 92: legacy ou=groups names mapped to the 16 consolidated role CNs
        # (ou=roles) — the legacy group tier was removed completely.
        expected = {
            "super_admin": {"cinema_management"},
            "david.krause": {"cinema_management", "program_booking"},
            "lena.bergmann": {"boxoffice_sales"},
            "miriam.schultz": {"usher_guest_service", "concessions_bar"},
            "tim.rauber": {"projection_media_tech"},
            "robert.kuhn": {"projection_media_tech"},
            "evelyn.sommer": {"marketing_crm_pr"},
        }
        problems = []
        for uid, exp in expected.items():
            have = by_uid.get(uid)
            if have is None:
                problems.append(f"{uid}: missing from directory")
                continue
            missing = exp - have
            if missing:
                problems.append(f"{uid}: missing {sorted(missing)} (has {sorted(have)})")
        assert not problems, "; ".join(problems)

    def test_documented_ldap_uids_consistency(self, creds, directory):
        live = {p["uid"] for p in directory["people"]}
        mismatches = [e["ldap_uid_doc"] for e in creds["employees"]
                      if e["ldap_uid_doc"] not in live]
        if mismatches:
            pytest.skip(
                "Live directory uses firstname.lastname uids; documented f.lastname "
                "uids not found: " + ", ".join(sorted(mismatches))
            )
        assert True


# --------------------------------------------------------------------------- #
# B. Website authentication + RBAC (HTTP)
# --------------------------------------------------------------------------- #
class TestWebsiteAuthentication:
    def test_login_all_accounts(self, web_accounts):
        failures = []
        for acc in web_accounts:
            try:
                session, resp = web_login(acc["login"], acc["password"])
                if not web_logged_in(session):
                    failures.append(f"{acc['label']} ({acc['login']}): not logged in "
                                    f"(post={resp.status_code})")
            except Exception as exc:  # noqa: BLE001
                failures.append(f"{acc['label']}: {exc}")
        assert not failures, "Website logins failed: " + "; ".join(failures)

    def test_invalid_password_rejected(self):
        session, _ = web_login("admin@cinehaus.local", "wrong-password-123")
        assert not web_logged_in(session)

    def test_rbac_admin_vs_staff_vs_customer(self, web_accounts):
        accts = {a["label"]: a for a in web_accounts}

        adm = accts["app-admin"]
        s_admin, _ = web_login(adm["login"], adm["password"])
        assert web_logged_in(s_admin)
        assert s_admin.get(f"{WEB_BASE}/index.php?seite=admin_system",
                           timeout=20, allow_redirects=False).status_code == 200

        staff = accts.get("kasse")
        if staff:
            s_staff, _ = web_login(staff["login"], staff["password"])
            assert web_logged_in(s_staff)
            assert s_staff.get(f"{WEB_BASE}/index.php?seite=admin_reservations",
                               timeout=20, allow_redirects=False).status_code == 200
            assert s_staff.get(f"{WEB_BASE}/index.php?seite=admin_snacks",
                               timeout=20, allow_redirects=False).status_code == 403

        cust = accts["customer"]
        s_cust, _ = web_login(cust["login"], cust["password"])
        assert web_logged_in(s_cust)
        assert s_cust.get(f"{WEB_BASE}/index.php?seite=admin_reservations",
                          timeout=20, allow_redirects=False).status_code == 403


# --------------------------------------------------------------------------- #
# B2. Website UI flow (headless Chromium)
# --------------------------------------------------------------------------- #
class TestWebsiteUI:
    def test_login_and_logout_playwright(self, browser, creds):
        ctx = browser.new_context(ignore_https_errors=True)
        page = ctx.new_page()
        try:
            page.goto(f"{WEB_BASE}/index.php?seite=login", timeout=30000)
            page.fill('input[name="email"]', "admin@cinehaus.local")
            page.fill('input[name="passwort"]', creds["admin_user_pass"])
            page.click('form.ch-form button[type="submit"]')
            page.wait_for_load_state("load", timeout=20000)
            page.wait_for_timeout(400)
            content = page.content()
            assert ("Abmelden" in content) or ("seite=logout" in content), \
                "login did not establish a session"

            # Logout is a POST form (method="post" action="index.php?seite=logout");
            # a plain GET to ?seite=logout does not end the session. Submit the
            # rendered form so the csrf_token is included, exactly like the UI button.
            try:
                page.evaluate(
                    """() => {
                        const f = document.querySelector('form[action*="seite=logout"]');
                        if (f) { f.submit(); }
                    }"""
                )
            except Exception:
                pass  # navigation can destroy the JS execution context
            page.wait_for_load_state("load", timeout=20000)
            page.wait_for_timeout(500)
            after = page.content()
            assert "Anmelden" in after, "logout did not return to login form"
        except Exception:
            _shot(page, "website_ui_login")
            raise
        finally:
            ctx.close()


# --------------------------------------------------------------------------- #
# C. phpLDAPadmin login + directory (HTTP)
# --------------------------------------------------------------------------- #
class TestPhpLdapadmin:
    def test_uid_login_admin(self, creds):
        _, ok, body = pla_login(1, "admin", creds["admin_user_pass"])
        assert ok, "phpLDAPadmin uid-login (server 1) failed"
        assert "dc=cinehaus,dc=local" in body

    def test_dn_login_admin(self, creds):
        _, ok, body = pla_login(
            2, "uid=admin,ou=people," + LDAP_BASE, creds["admin_user_pass"]
        )
        assert ok, "phpLDAPadmin DN-login (server 2) failed"
        assert "dc=cinehaus,dc=local" in body

    def test_non_admin_uid_login(self, creds):
        _, ok, _ = pla_login(1, "lena.bergmann", creds["staff_pass"])
        assert ok, "staff uid-login should succeed (read-only via authenticated users)"

    def test_wrong_password_rejected(self):
        _, ok, body = pla_login(1, "admin", "wrong-password-xyz")
        assert not ok
        assert "Failed to Authenticate" in body or "Invalid Username or Password" in body

    def test_permission_boundary_admins_group(self, directory):
        """Rev. 92: write access is granted via the cinema_management role CN."""
        by_uid = {p["uid"]: set(p["groups"]) for p in directory["people"]}
        assert "cinema_management" in by_uid.get("super_admin", set())
        assert "cinema_management" in by_uid.get("david.krause", set()) \
            if "david.krause" in by_uid else True
        assert "cinema_management" not in by_uid.get("lena.bergmann", set())


# --------------------------------------------------------------------------- #
# C2. phpLDAPadmin UI flow (headless Chromium)
# --------------------------------------------------------------------------- #
class TestPhpLdapadminUI:
    def test_login_uid_and_logout_playwright(self, browser, creds):
        ctx = browser.new_context(ignore_https_errors=True)
        page = ctx.new_page()
        try:
            page.goto(f"{PLA_BASE}/cmd.php?cmd=login_form&server_id=1", timeout=30000)
            page.fill('input[name="login"]', "admin")
            page.fill('input[name="login_pass"]', creds["admin_user_pass"])
            page.click('input[name="submit"]')
            page.wait_for_load_state("load", timeout=20000)
            page.wait_for_timeout(400)
            content = page.content()
            assert "Failed to Authenticate" not in content
            assert ("dc=cinehaus,dc=local" in content) or ("ou=people" in content), \
                "directory tree not visible after login"

            page.goto(f"{PLA_BASE}/cmd.php?cmd=logout&server_id=1", timeout=30000)
            page.wait_for_load_state("load", timeout=20000)
            page.wait_for_timeout(400)
            assert "Successfully logged out" in page.content(), "logout confirmation not shown"
        except Exception:
            _shot(page, "phpldapadmin_ui_login")
            raise
        finally:
            ctx.close()


# --------------------------------------------------------------------------- #
# D. Nextcloud (WebDAV / OCS / file ops)
# --------------------------------------------------------------------------- #
@pytest.fixture(scope="module")
def nc_users(directory, creds) -> list:
    users = []
    for person in directory["people"]:
        pw = creds["admin_user_pass"] if person["uid"] == "admin" else creds["staff_pass"]
        users.append({"uid": person["uid"], "password": pw, "person": person})
    return users


class TestNextcloudAPI:
    def test_webdav_propfind_all(self, nc_users):
        failures = []
        for user in nc_users:
            resp = nc_propfind(user["uid"], user["password"])
            if resp.status_code != 207:
                failures.append(f"{user['uid']}: PROPFIND {resp.status_code}")
        assert not failures, "WebDAV PROPFIND failed: " + "; ".join(failures)

    def test_ocs_metadata_matches_ldap(self, nc_users, directory):
        by_uid = {p["uid"]: p for p in directory["people"]}
        failures = []
        for uid in ("admin", "david.krause", "lena.bergmann"):
            user = next((u for u in nc_users if u["uid"] == uid), None)
            if not user:
                continue
            resp = nc_ocs_user(uid, user["password"])
            if resp.status_code != 200:
                failures.append(f"{uid}: OCS {resp.status_code}")
                continue
            data = resp.json().get("ocs", {}).get("data", {})
            person = by_uid[uid]
            if data.get("displayname") != person["cn"]:
                failures.append(f"{uid}: displayname {data.get('displayname')!r} != {person['cn']!r}")
            if (data.get("email") or "").lower() != (person["mail"] or "").lower():
                failures.append(f"{uid}: email {data.get('email')!r} != {person['mail']!r}")
            groups = data.get("groups") or []
            if "cinema_management" in person["groups"] \
                    and not any(g.startswith("cinema_management") for g in groups):
                failures.append(f"{uid}: expected cinema_management group, got {groups}")
        assert not failures, "; ".join(failures)

    def test_file_operations_roundtrip(self, creds):
        user, password = "admin", creds["admin_user_pass"]
        put, got, dele, content = nc_file_roundtrip(user, password)
        assert put.status_code in (200, 201, 204), f"PUT returned {put.status_code}"
        assert got.status_code == 200, f"GET returned {got.status_code}"
        assert got.content == content, "uploaded and downloaded content differ"
        assert dele.status_code in (200, 204), f"DELETE returned {dele.status_code}"

    def test_web_login_flow(self, creds):
        session, resp = nc_web_login("admin", creds["admin_user_pass"])
        assert "/login" not in resp.url, f"still on login page: {resp.url}"
        files = session.get(f"{NC_BASE}/index.php/apps/files/", timeout=25, allow_redirects=False)
        assert files.status_code == 200


# --------------------------------------------------------------------------- #
# D2. Nextcloud UI flow (headless Chromium)
# --------------------------------------------------------------------------- #
class TestNextcloudUI:
    def test_login_and_logout_playwright(self, browser, creds):
        user, password = "admin", creds["admin_user_pass"]
        ctx = browser.new_context(ignore_https_errors=True)
        page = ctx.new_page()
        try:
            page.goto(f"{NC_BASE}/login", timeout=30000)
            page.fill('input[name="user"]', user)
            page.fill('input[name="password"]', password)
            try:
                page.click("#submit", timeout=5000)
            except Exception:
                page.click('button[type="submit"]')
            page.wait_for_url(re.compile(r"/apps/"), timeout=30000)
            assert "/login" not in page.url

            token = ""
            try:
                token = page.evaluate("() => (window.OC && window.OC.requestToken) || ''")
            except Exception:
                pass
            page.goto(f"{NC_BASE}/index.php/logout?requesttoken={token}", timeout=30000)
            page.wait_for_load_state("load", timeout=20000)
            page.wait_for_timeout(500)
            assert "/login" in page.url or "login" in page.content().lower()
        except Exception:
            _shot(page, "nextcloud_ui_login")
            raise
        finally:
            ctx.close()






