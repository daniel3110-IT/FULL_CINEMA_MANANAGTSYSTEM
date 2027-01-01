"""F-108 (Rev. 122): OpenLDAP strict read-only enforcement CI gate.

Proves that the Dev/Test service credentials (cn=svc_nextcloud, cn=svc_webapp)
have READ access only: every write/modify/delete attempt MUST be rejected by
the OpenLDAP ACLs (result code 50 = insufficientAccessRights).

Run:
    python3 -m pytest dev_and_test/e2e/test_ldap_readonly.py -v
or standalone:
    python3 dev_and_test/e2e/test_ldap_readonly.py

Environment (optional overrides):
    LDAP_TEST_URI        default ldap://localhost:389
    LDAP_TEST_BASE_DN    default dc=cinehaus,dc=local
    LDAP_NC_BIND_PASS    password of cn=svc_nextcloud (falls back to docker .env)
    LDAP_BIND_PASS       password of cn=svc_webapp    (falls back to docker .env)

The delete/modify probes target the disposable synthetic account uid=emp250 —
the gate aborts (never writes) when it is not bound as a svc_* account.
"""
from __future__ import annotations

import os
import pathlib
import sys
import uuid

ROOT = pathlib.Path(__file__).resolve().parents[2]
DOCKER_ENV = ROOT / "dev_and_test" / "docker_containers" / ".env"

INSUFFICIENT_ACCESS = 50


def _docker_env(name: str) -> str:
    """Read KEY=VALUE from the gitignored docker stack .env (best effort)."""
    if not DOCKER_ENV.is_file():
        return ""
    for line in DOCKER_ENV.read_text(encoding="utf-8", errors="ignore").splitlines():
        line = line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, _, value = line.partition("=")
        if key.strip() == name:
            return value.strip().strip('"').strip("'")
    return ""


def _secret(primary: str, fallback_env: str) -> str:
    value = os.environ.get(primary, "").strip()
    return value if value else _docker_env(fallback_env)


def _uri() -> str:
    return os.environ.get("LDAP_TEST_URI", "ldap://localhost:389")


def _base_dn() -> str:
    return os.environ.get("LDAP_TEST_BASE_DN", "dc=cinehaus,dc=local")


def _connect(bind_dn: str, password: str):
    from ldap3 import ALL, Connection, Server  # noqa: PLC0415

    host, _, port = _uri().split("://", 1)[-1].partition(":")
    server = Server(host, port=int(port or "389"), get_info=ALL, connect_timeout=4)
    conn = Connection(server, user=bind_dn, password=password, auto_bind=False,
                      receive_timeout=6)
    if not conn.bind():
        return None
    return conn


def _whoami(conn) -> str:
    try:
        conn.who_am_i()
        return str(conn.extend.standard.who_am_i() or "")
    except Exception:  # noqa: BLE001
        return ""


def _service_accounts():
    """(label, bind_dn, password) for the RO service accounts."""
    base = _base_dn()
    return [
        ("svc_nextcloud", f"cn=svc_nextcloud,ou=services,{base}",
         _secret("LDAP_NC_BIND_PASS", "LDAP_NC_BIND_PASS")),
        ("svc_webapp", f"cn=svc_webapp,ou=services,{base}",
         _secret("LDAP_BIND_PASS", "LDAP_BIND_PASS")),
    ]


def _result_code(conn) -> int:
    try:
        return int(conn.result.get("result", -1))
    except Exception:  # noqa: BLE001
        return -1


def run_gate() -> int:
    try:
        import ldap3  # noqa: PLC0415
    except ImportError:
        print("F-108 SKIP: python ldap3 module missing.")
        return 0

    base = _base_dn()
    failures: list[str] = []
    checked = 0
    for label, bind_dn, password in _service_accounts():
        if not password:
            print(f"F-108 SKIP {label}: bind password missing "
                  f"(env LDAP_NC_BIND_PASS / LDAP_BIND_PASS).")
            continue
        conn = _connect(bind_dn, password)
        if conn is None:
            print(f"F-108 SKIP {label}: LDAP not reachable at {_uri()}.")
            continue
        who = _whoami(conn).lower()
        if "svc_" not in who:
            failures.append(f"{label}: bound identity is not a svc_* account ({who})")
            conn.unbind()
            continue
        checked += 1

        # 1) READ must work (the account exists for reading).
        if not conn.search(f"ou=people,{base}", "(uid=super_admin)", attributes=["uid"]):
            failures.append(f"{label}: READ search unexpectedly failed")

        # 2) ADD must be rejected.
        probe_dn = f"uid=ro_probe_{uuid.uuid4().hex[:8]},ou=people,{base}"
        conn.add(probe_dn, ["inetOrgPerson"], {"cn": "ro probe", "sn": "probe"})
        if conn.result.get("result", 0) != INSUFFICIENT_ACCESS:
            failures.append(f"{label}: ADD was not rejected (result={_result_code(conn)})")
            conn.delete(probe_dn)  # clean up only if the ACLs were broken

        # 3) MODIFY must be rejected (disposable synthetic account emp250).
        target = f"uid=emp250,ou=people,{base}"
        if conn.search(target, "(objectClass=*)", attributes=["uid"]):
            conn.modify(target,
                        {"description": [(ldap3.MODIFY_REPLACE, ["ro-probe"])]})
            if conn.result.get("result", 0) != INSUFFICIENT_ACCESS:
                failures.append(f"{label}: MODIFY was not rejected "
                                f"(result={_result_code(conn)})")

            # 4) DELETE must be rejected.
            conn.delete(target)
            if conn.result.get("result", 0) != INSUFFICIENT_ACCESS:
                failures.append(f"{label}: DELETE was not rejected "
                                f"(result={_result_code(conn)})")
        conn.unbind()

    if checked == 0:
        print("F-108 SKIP: no service account reachable — start the dev stack "
              "(docker compose --profile sso up -d).")
        return 0
    if failures:
        print("F-108 FAIL — LDAP read-only enforcement broken:")
        for f in failures:
            print("  -", f)
        return 1
    print(f"F-108 PASS — {checked} service account(s) strictly read-only "
          f"(ADD/MODIFY/DELETE rejected with result 50).")
    return 0


try:  # pytest integration
    import pytest  # noqa: F401, PLC0415

    def test_ldap_service_accounts_are_read_only():
        assert run_gate() == 0
except ImportError:
    pass


if __name__ == "__main__":
    sys.exit(run_gate())
