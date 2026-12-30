"""CINEHAUS – seeding module: OpenLDAP employee profiles (Rev. 106).

Generates ~60 realistic cinema staff accounts (all departments) and writes an
LDIF file (dev_and_test/tes_seed/generated/ldap_staff.ldif). Live mode pipes it
into the running OpenLDAP container via ldapadd (idempotent: existing entries
are skipped by the server). Checkpointed per uid.
"""
from __future__ import annotations

import subprocess
from pathlib import Path

import seed_common as C

NAME = "ldap_users"
TARGET = 60
GEN_DIR = Path(__file__).resolve().parent / "generated"


def build_ldif(staff: list[dict]) -> str:
    lines: list[str] = []
    for p in staff:
        lines += [
            f"dn: uid={p['uid']},ou=people,dc=cinehaus,dc=local",
            "objectClass: inetOrgPerson",
            "objectClass: posixAccount",
            f"uid: {p['uid']}",
            f"cn: {p['cn']}",
            f"sn: {p['sn']}",
            f"givenName: {p['givenName']}",
            f"mail: {p['mail']}",
            f"title: {p['title']}",
            f"departmentNumber: {p['departmentNumber']}",
            f"employeeNumber: {p['employeeNumber']}",
            "telephoneNumber: +49 69 555-0100",
            "postalAddress: Kinogasse 1, 60311 Frankfurt am Main",
            "userPassword: {SSHA}changeme-seed-placeholder",
            "loginShell: /bin/bash",
            f"homeDirectory: /home/{p['uid']}",
            "uidNumber: 3000",
            "gidNumber: 3000",
            "",
        ]
    return "\n".join(lines) + "\n"


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"done": []})
    staff = C.make_staff(seed=42, count=TARGET)
    GEN_DIR.mkdir(parents=True, exist_ok=True)
    ldif = GEN_DIR / "ldap_staff.ldif"
    ldif.write_text(build_ldif(staff), encoding="utf-8")

    created = skipped = 0
    for p in staff:
        if p["uid"] in mod["done"]:
            skipped += 1
            continue
        if dry_run:
            skipped += 1
            continue
        cmd = ["docker", "compose", "exec", "-T", "ldap",
               "ldapadd", "-x", "-D", "cn=admin,dc=cinehaus,dc=local",
               "-w", C.env_get("LDAP_ADMIN_PASS"), "-f", "/dev/stdin"]
        try:
            proc = subprocess.run(cmd, input=build_ldif([p]),
                                  cwd=C.DOCKER_DIR, capture_output=True,
                                  text=True, timeout=20)
            if proc.returncode == 0:
                created += 1
            else:
                skipped += 1
        except (OSError, subprocess.TimeoutExpired):
            skipped += 1
        mod["done"].append(p["uid"])
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
