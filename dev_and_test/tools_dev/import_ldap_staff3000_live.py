#!/usr/bin/env python3
"""import_ldap_staff3000_live.py — Rev. 106k: import the generated 3,000-staff
LDIF files (41–45) into the RUNNING OpenLDAP container (Dev/Test only).

The LDIFs are baked into the ldap image at build time — on an existing volume
they were never applied. This tool applies them directly via ldap3 (needs the
LDAP container reachable, e.g. Docker bridge IP 172.18.0.31:389).

Order (idempotent, per-entry errors are counted and skipped):
  41_staff3000_*.ldif            add 3,000 stf* users (ou=people)
  43_role_groups_*.ldif          add the new top-level role groups
  42_staff3000_managers_*.ldif   modify: add manager DN
  44_role_group_members_*.ldif   modify: add uniqueMember (new groups)
  45_legacy_members_*.ldif       modify: add uniqueMember (16 roles + depts)

Run: python3 dev_and_test/tools_dev/import_ldap_staff3000_live.py
"""
from __future__ import annotations

import glob
import os
import sys
from pathlib import Path

import ldap3

ROOT = Path(__file__).resolve().parents[2]
GEN = ROOT / "dev_and_test/docker_containers/ldap/generated"
ENV = ROOT / "dev_and_test/docker_containers/.env"


def env_get(key: str, default: str = "") -> str:
    for line in ENV.read_text(encoding="utf-8").splitlines():
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip().strip('"').strip("'")
    return os.environ.get(key, default)


def parse_ldif(path: Path) -> list[dict]:
    blocks: list[list[str]] = []
    block: list[str] = []
    for raw in path.read_text(encoding="utf-8").splitlines():
        if raw.startswith("#") or raw.startswith("version:"):
            continue
        if raw.strip() == "":
            if block:
                blocks.append(block)
                block = []
            continue
        block.append(raw)
    if block:
        blocks.append(block)

    out: list[dict] = []
    for lines in blocks:
        entry: dict = {"dn": "", "attrs": {}, "mods": [], "modify": False}
        cur: list | None = None
        for ln in lines:
            if ln.startswith("dn: "):
                entry["dn"] = ln[4:].strip()
            elif ln == "changetype: modify":
                entry["modify"] = True
            elif ln.startswith(("add: ", "replace: ", "delete: ")):
                op, attr = ln.split(": ", 1)
                cur = [op.strip(), attr.strip(), []]
                entry["mods"].append(cur)
            elif ln == "-":
                cur = None
            elif ": " in ln:
                attr, val = ln.split(": ", 1)
                if cur is not None:
                    cur[2].append(val)
                else:
                    entry["attrs"].setdefault(attr, []).append(val)
        out.append(entry)
    return out


def main() -> int:
    base = env_get("LDAP_BASE_DN", "dc=cinehaus,dc=local")
    host = env_get("LDAP_LIVE_HOST", "172.18.0.31")
    port = int(env_get("LDAP_LIVE_PORT", "389"))
    srv = ldap3.Server(host, port=port, get_info=ldap3.NONE)
    conn = ldap3.Connection(srv, user="cn=admin," + base,
                            password=env_get("LDAP_ADMIN_PASS"), auto_bind=True,
                            receive_timeout=30)

    def add_entry(dn: str, attrs: dict) -> bool:
        """Add with graceful fallback: drop attributes the schema rejects
        (e.g. 'c' not allowed by inetOrgPerson/organizationalPerson)."""
        import re as _re
        work = {k: list(v) for k, v in attrs.items()}
        for _ in range(15):
            if conn.add(dn, attributes=work):
                return True
            msg = conn.result.get("message") or ""
            m = _re.search(r"attribute '([^']+)' not allowed", msg)
            if m and m.group(1) in work:
                work.pop(m.group(1), None)
                continue
            return False
        return False

    def files(prefix: str) -> list[Path]:
        return [Path(p) for p in sorted(glob.glob(str(GEN / f"{prefix}*.ldif")))]

    # --- 1) add the 3,000 staff users (41) -----------------------------------
    users_ok = users_skip = 0
    for path in files("41_staff3000"):
        for e in parse_ldif(path):
            if not e["dn"]:
                continue
            if add_entry(e["dn"], e["attrs"]):
                users_ok += 1
            else:
                users_skip += 1
        print(f"  {path.name}: add ok={users_ok} skip={users_skip}", flush=True)

    # --- 2) add the new top-level role groups (43) ----------------------------
    grp_ok = grp_skip = 0
    for path in files("43_role_groups"):
        for e in parse_ldif(path):
            if not e["dn"]:
                continue
            if add_entry(e["dn"], e["attrs"]):
                grp_ok += 1
            else:
                grp_skip += 1
    print(f"[43] groups added={grp_ok} skipped={grp_skip}", flush=True)

    # --- 3) aggregate modifies: 42 manager, 44+45 uniqueMember ---------------
    manager_mods: dict[str, list[str]] = {}
    for path in files("42_staff3000_managers"):
        for e in parse_ldif(path):
            for op, attr, vals in e.get("mods", []):
                manager_mods.setdefault(e["dn"], []).extend(vals)

    member_mods: dict[str, list[str]] = {}
    for prefix in ("44_role_group_members", "45_legacy_members"):
        for path in files(prefix):
            for e in parse_ldif(path):
                for op, attr, vals in e.get("mods", []):
                    member_mods.setdefault(e["dn"], []).extend(vals)

    mod_ok = mod_err = 0
    for dn, vals in manager_mods.items():
        if conn.modify(dn, {"manager": [(ldap3.MODIFY_ADD, vals)]}):
            mod_ok += 1
        else:
            mod_err += 1
    print(f"[42] manager modifies ok={mod_ok} err={mod_err}", flush=True)

    mem_ok = mem_err = 0
    for dn, vals in member_mods.items():
        if conn.modify(dn, {"uniqueMember": [(ldap3.MODIFY_ADD, vals)]}):
            mem_ok += 1
        else:
            mem_err += 1
    print(f"[44+45] membership modifies ok={mem_ok} err={mem_err}", flush=True)

    # --- 4) verify -----------------------------------------------------------
    conn.search("ou=people," + base, "(objectClass=inetOrgPerson)",
                attributes=["1.1"], search_scope=ldap3.SUBTREE, size_limit=0)
    people = len(conn.response)
    conn.search("ou=roles," + base, "(objectClass=groupOfUniqueNames)",
                attributes=["1.1"], search_scope=ldap3.LEVEL, size_limit=0)
    groups = len(conn.response)
    conn.unbind()
    print(f"DONE: people={people} role_groups={groups}", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
