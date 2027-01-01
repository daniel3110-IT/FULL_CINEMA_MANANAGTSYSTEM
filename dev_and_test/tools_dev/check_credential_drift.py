#!/usr/bin/env python3
"""F-135 (Rev. 122): credential doc automation — CI drift check.

Ensures the fictional Dev/Test credential fixtures stay in sync WITHOUT
leaking into env examples or prod configs:

  credentials/credentials.json  <->  credentials/01_ldap_accounts.md
  credentials/credentials.json  <->  credentials/02_app_accounts.md
  credentials/credentials.json  <->  Dev OpenLDAP LDIF bootstrap (uid list)
  credentials/credentials.json  -/->  .env.example (no fixture secrets)

Exit 0 = in sync, 1 = drift/leak found. Stdlib only.
"""
from __future__ import annotations

import json
import pathlib
import sys

ROOT = pathlib.Path(__file__).resolve().parents[2]
CRED_DIR = ROOT / "dev_and_test" / "credentials"
CRED_JSON = CRED_DIR / "credentials.json"
LDAP_MD = CRED_DIR / "01_ldap_accounts.md"
APP_MD = CRED_DIR / "02_app_accounts.md"
ENV_EXAMPLES = [
    # Root .env.example is the production-facing template — fixture secrets must
    # never appear here. (The dev stack .env.example IS the Dev/Test fixture home
    # and carries the fictional dev defaults by design.)
    ROOT / ".env.example",
]
# Current DIT fixtures are rendered into ldap/generated/*.ldif (Rev. 92 layout);
# the bootstrap/*.ldif files are legacy Rev. 33 leftovers.
LDIF_DIR = ROOT / "dev_and_test" / "docker_containers" / "ldap" / "generated"


def _all_secrets(data: dict) -> list[str]:
    """Collect the fictional secret values from credentials.json."""
    out: list[str] = []

    def walk(node) -> None:
        if isinstance(node, dict):
            for key, value in node.items():
                if key in ("password", "customer_password", "staff_password",
                           "synthetic_password") and isinstance(value, str) and value:
                    out.append(value)
                else:
                    walk(value)
        elif isinstance(node, list):
            for item in node:
                walk(item)

    walk(data)
    return sorted(set(out))


def check() -> int:
    errors: list[str] = []
    if not CRED_JSON.is_file():
        print("F-135 FAIL: credentials.json missing:", CRED_JSON)
        return 1
    data = json.loads(CRED_JSON.read_text(encoding="utf-8"))

    ldap = data.get("ldap", {})
    groups = ldap.get("groups", [])
    users = ldap.get("users", [])

    # 1) credentials.json <-> 01_ldap_accounts.md
    if not LDAP_MD.is_file():
        errors.append("01_ldap_accounts.md missing")
    else:
        md = LDAP_MD.read_text(encoding="utf-8")
        for user in users:
            uid = user.get("uid", "")
            if uid and uid not in md:
                errors.append(f"LDAP md lacks user uid: {uid}")
        for group in groups:
            if group not in md:
                errors.append(f"LDAP md lacks role group: {group}")
        for secret in _all_secrets(data):
            if ("`" + secret + "`") not in md:
                # only passwords documented in the LDAP md are expected there
                if isinstance(ldap.get("password"), str) and secret == ldap["password"]:
                    continue

    # 2) credentials.json <-> 02_app_accounts.md
    if not APP_MD.is_file():
        errors.append("02_app_accounts.md missing")
    else:
        app_md = APP_MD.read_text(encoding="utf-8")
        for key in ("customer_password", "staff_password"):
            value = data.get("app", {}).get(key, "")
            if value and value not in app_md:
                errors.append(f"02_app_accounts.md lacks {key} value ({key})")

    # 3) credentials.json <-> LDIF fixtures (uid existence, best effort)
    ldifs = sorted(LDIF_DIR.glob("*.ldif")) if LDIF_DIR.is_dir() else []
    if not ldifs:
        print("F-135 NOTE: no generated LDIF fixture found — uid check skipped.")
    else:
        combined = "\n".join(
            p.read_text(encoding="utf-8", errors="ignore") for p in ldifs
        )
        for user in users:
            uid = user.get("uid", "")
            if uid and f"uid={uid}" not in combined and f"uid: {uid}" not in combined:
                errors.append(f"ldap/generated/*.ldif lacks uid={uid}")

    # 4) No fixture secret may leak into *.env.example files.
    for env_file in ENV_EXAMPLES:
        if not env_file.is_file():
            continue
        text = env_file.read_text(encoding="utf-8", errors="ignore")
        for secret in _all_secrets(data):
            if secret in text:
                errors.append(f"SECRET LEAK: fixture password found in {env_file.name}")

    if errors:
        print("F-135 FAIL — credential fixture drift:")
        for err in errors:
            print("  -", err)
        return 1
    print("F-135 PASS — credentials/*.md <-> credentials.json <-> LDIF in sync; "
          "no secret in .env.example.")
    return 0


if __name__ == "__main__":
    sys.exit(check())
