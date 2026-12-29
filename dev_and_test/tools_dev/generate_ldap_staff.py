#!/usr/bin/env python3
"""generate_ldap_staff.py - Rev. 92: deterministic LDIF generator (Dev/Test, fictional).

Generates two-tier DIT content (6 departments, 18 operational role groups
incl. Rev. 108 grounds_landscaping + warehouse_logistics,
super_admin + qa01/qa02, emp001..emp250 with 2-3 roles) into chunked LDIF files
(<550 lines each) under dev_and_test/docker_containers/ldap/generated/.
Deterministic (random.Random(85)); idempotent.
Usage: python3 dev_and_test/tools_dev/generate_ldap_staff.py
"""
import random
import pathlib

BASE = "dc=cinehaus,dc=local"
PASS = "Staff#2026x"
ADMIN_PASS = "Admin#2026!"

DEPARTMENTS = [
    (1, "dept_executive_admin_backoffice"),
    (2, "dept_marketing_events_b2b"),
    (3, "dept_front_of_house_service"),
    (4, "dept_gastronomy_hospitality"),
    (5, "dept_entertainment_leisure"),
    (6, "dept_tech_facility_safety"),
]

# Rev. 92: 60 granular roles consolidated into 16 operational roles (6 departments).
# super_admin is no longer a role key — uid=super_admin stays the root admin user
# and remains a uniqueMember of all 16 roles + all 6 departments.
ROLES_BY_DEPT = {
    1: ["cinema_management", "program_booking", "finance_controlling", "admin_it_compliance"],
    2: ["marketing_crm_pr", "events_b2b_vip", "customer_support"],
    3: ["boxoffice_sales", "usher_guest_service"],
    4: ["concessions_bar", "restaurant_catering", "kitchen_stewarding"],
    5: ["entertainment_host"],
    6: ["projection_media_tech", "facility_logistics", "safety_security_haccp",
        "grounds_landscaping", "warehouse_logistics"],
}
ALL_ROLES = [r for d in DEPARTMENTS for r in ROLES_BY_DEPT[d[0]]]

# Rev. 92: QA accounts are mapped onto the 16 consolidated role keys
# (qa01: dept-1 focus; qa02: cross-department boundary).
QA_ROLES = {
    "qa01": ["cinema_management", "finance_controlling", "admin_it_compliance"],
    "qa02": ["cinema_management", "boxoffice_sales", "restaurant_catering",
             "projection_media_tech"],
}
GIVEN = ["Anna", "Ben", "Clara", "David", "Elena", "Felix", "Greta", "Hannes", "Ida", "Jonas",
         "Klara", "Lukas", "Mia", "Noah", "Olga", "Paul", "Quirin", "Rosa", "Simon", "Tina",
         "Ulla", "Viktor", "Wanda", "Xaver", "Yara", "Zeno", "Amelie", "Bruno", "Carla", "Deniz"]
SURN = ["Albrecht", "Bauer", "Conrad", "Dorn", "Engel", "Faber", "Graf", "Hoff", "Ismail", "Jäger",
        "Keller", "Lange", "Maier", "Neumann", "Otto", "Pohl", "Quast", "Richter", "Seidel", "Timm",
        "Ulrich", "Vogel", "Wagner", "Xanthos", "Yilmaz", "Zander", "Adler", "Berg", "Costa", "Dietz"]


def role_dn(cn):
    return f"cn={cn},ou=roles,{BASE}"


def dept_dn(cn):
    return f"cn={cn},ou=departments,{BASE}"


def person_dn(uid):
    return f"uid={uid},ou=people,{BASE}"


def write_chunks(out_dir, prefix, lines, limit=520):
    out_dir.mkdir(parents=True, exist_ok=True)
    # Rev. 88: remove stale chunks of a previous run first (chunk count can
    # shrink once entries are packed whole – leftovers would duplicate DNs).
    for stale in out_dir.glob(f"{prefix}_*.ldif"):
        stale.unlink()
    # Rev. 88: pack WHOLE entries (blank-line separated) into chunks. The old
    # line-based split cut entries in half at the chunk boundary (21_emp_01
    # ended mid-entry: inetOrgPerson without sn -> slapd bootstrap aborted;
    # the 30_/31_ changetype blocks were torn apart the same way).
    entries, cur_e = [], []
    for ln in lines:
        cur_e.append(ln)
        if ln == "":
            entries.append(cur_e)
            cur_e = []
    if cur_e:
        entries.append(cur_e)
    chunks, cur = [], []
    for ent in entries:
        if cur and len(cur) + len(ent) > limit - 8:
            chunks.append(cur)
            cur = []
        cur.extend(ent)
    if cur:
        chunks.append(cur)
    names = []
    for i, c in enumerate(chunks, 1):
        name = f"{prefix}_{i:02d}.ldif"
        hdr = [f"# Rev. 85 S4 generated {prefix} chunk {i} (deterministic)", "version: 1"]
        (out_dir / name).write_text("\n".join(hdr + c) + "\n", encoding="utf-8")
        names.append(name)
    return names


def person_entry(uid, given, sn, mail, empid, is_admin, desc):
    pw = ADMIN_PASS if is_admin else PASS
    return [
        f"dn: {person_dn(uid)}", "objectClass: top", "objectClass: person",
        "objectClass: organizationalPerson", "objectClass: inetOrgPerson",
        f"uid: {uid}", f"cn: {given} {sn}", f"givenName: {given}", f"sn: {sn}",
        # Rev. 88: `employeeID` is NOT in the stock OpenLDAP schema shipped by
        # osixia/openldap (bootstrap aborts with err 17 undefinedAttributeType).
        # RFC 2798 inetOrgPerson defines `employeeNumber` – use that instead.
        f"mail: {mail}", f"employeeNumber: {empid}", f"description: {desc}",
        f"userPassword: {pw}", "",
    ]


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    gdir = root / "dev_and_test" / "docker_containers" / "ldap" / "generated"
    rng = random.Random(85)

    dept_lines = []
    for did, cn in DEPARTMENTS:
        dept_lines += [
            f"dn: {dept_dn(cn)}", "objectClass: top", "objectClass: groupOfUniqueNames",
            f"cn: {cn}", f"description: Area/Department group {did} (parent tier)",
            f"uniqueMember: {person_dn('super_admin')}", "",
        ]
    write_chunks(gdir, "15_departments", dept_lines)

    role_lines = []
    for cn in ALL_ROLES:
        role_lines += [
            f"dn: {role_dn(cn)}", "objectClass: top", "objectClass: groupOfUniqueNames",
            f"cn: {cn}", "description: Operational role (Rev. 92 consolidated)",
            f"uniqueMember: {person_dn('super_admin')}", "",
        ]
    write_chunks(gdir, "16_roles", role_lines)

    staff = person_entry("super_admin", "Super", "Admin", "super_admin@cinehaus.local",
                         "CH-EMP-000000", True, "Super Admin - full root")
    staff += person_entry("qa01", "QA", "One", "qa01@cinehaus.local", "CH-EMP-900001", False,
                          "QA Primary One - multi-role boundary test")
    staff += person_entry("qa02", "QA", "Two", "qa02@cinehaus.local", "CH-EMP-900002", False,
                          "QA Primary Two - multi-role boundary test")
    write_chunks(gdir, "20_staff_fixed", staff)

    emp_entries, memberships, dept_members = [], [], []
    for n in range(1, 251):
        uid = f"emp{n:03d}"
        given = GIVEN[rng.randrange(len(GIVEN))]
        sn = SURN[rng.randrange(len(SURN))]
        mail = f"{uid}@cinehaus.local"
        empid = f"CH-EMP-1{n:05d}"
        k = 2 + (n % 3)
        pdept = (n % 6) + 1
        chosen = []
        pool = list(ROLES_BY_DEPT[pdept])
        rng.shuffle(pool)
        for cn in pool:
            if len(chosen) >= min(2, k):
                break
            chosen.append(cn)
        others = [r for r in ALL_ROLES if r not in chosen and r != "super_admin"]
        while len(chosen) < k:
            r = others[rng.randrange(len(others))]
            if r not in chosen:
                chosen.append(r)
        for cn in chosen:
            memberships.append((cn, uid))
        for d, _ in DEPARTMENTS:
            if any(cn in ROLES_BY_DEPT[d] for cn in chosen):
                dept_members.append((DEPARTMENTS[d - 1][1], uid))
        desc = f"Simulation employee {uid} - dept {pdept}"
        emp_entries += person_entry(uid, given, sn, mail, empid, False, desc)
    write_chunks(gdir, "21_emp", emp_entries)

    mem_lines = []
    for cn, uid in memberships:
        mem_lines += [f"dn: {role_dn(cn)}", "changetype: modify", "add: uniqueMember",
                      f"uniqueMember: {person_dn(uid)}", ""]
    # Rev. 92 (bug fix): QA memberships are split per account — qa01 and qa02
    # each get only their own role list (previously both lists went to qa01).
    for q_uid, q_roles in QA_ROLES.items():
        for cn in q_roles:
            mem_lines += [f"dn: {role_dn(cn)}", "changetype: modify", "add: uniqueMember",
                          f"uniqueMember: {person_dn(q_uid)}", ""]
    write_chunks(gdir, "30_role_members", mem_lines)

    dep_lines = []
    for dcn, uid in dept_members:
        dep_lines += [f"dn: {dept_dn(dcn)}", "changetype: modify", "add: uniqueMember",
                      f"uniqueMember: {person_dn(uid)}", ""]
    seen_q = set()
    for q, roles in QA_ROLES.items():
        for cn in roles:
            for did, dcn in DEPARTMENTS:
                if cn in ROLES_BY_DEPT[did] and (q, dcn) not in seen_q:
                    seen_q.add((q, dcn))
                    dep_lines += [f"dn: {dept_dn(dcn)}", "changetype: modify",
                                  "add: uniqueMember", f"uniqueMember: {person_dn(q)}", ""]
    write_chunks(gdir, "31_dept_members", dep_lines)

    print(f"[generate_ldap_staff] ok: roles={len(ALL_ROLES)} emp=250 "
          f"role_memberships={len(memberships)} dept_memberships={len(dept_members)}")


if __name__ == "__main__":
    main()
