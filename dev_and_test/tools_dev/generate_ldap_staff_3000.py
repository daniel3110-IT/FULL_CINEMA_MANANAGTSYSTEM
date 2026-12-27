#!/usr/bin/env python3
"""generate_ldap_staff_3000.py - Rev. 103: deterministic 3,000-employee LDIF.

Two-pass OpenLDAP provisioning (Dev/Test, fictional data, deterministic seed):
  Pass 1 → 41_staff3000_*.ldif        3,000 users (emp/stf uids) with complete
                                       identity, address, org, contract, vacation
                                       and time-tracking attributes.
  Pass 2 → 42_staff3000_managers_*.ldif manager DNs resolved against existing
                                       Shift Leads / Department Heads / Directors.
  Groups → 43_role_groups_*.ldif      new top-level role groups (ou=roles)
           44_role_group_members_*.ldif  memberships in the new role groups
           45_legacy_members_*.ldif      memberships in the 16 legacy roles +
                                         6 department groups (two-tier DIT).

Idempotent + deterministic (random.Random(103)). Chunks packed whole entries.
Usage: python3 dev_and_test/tools_dev/generate_ldap_staff_3000.py
"""
import random
import pathlib

BASE = "dc=cinehaus,dc=local"
PASS = "Staff#2026x"

GIVEN = ["Anna", "Ben", "Clara", "David", "Elena", "Felix", "Greta", "Hannes", "Ida", "Jonas",
         "Klara", "Lukas", "Mia", "Noah", "Olga", "Paul", "Quirin", "Rosa", "Simon", "Tina",
         "Ulla", "Viktor", "Wanda", "Xaver", "Yara", "Zeno", "Amelie", "Bruno", "Carla", "Deniz"]
SURN = ["Albrecht", "Bauer", "Conrad", "Dorn", "Engel", "Faber", "Graf", "Hoff", "Ismail", "Jäger",
        "Keller", "Lange", "Maier", "Neumann", "Otto", "Pohl", "Quast", "Richter", "Seidel", "Timm",
        "Ulrich", "Vogel", "Wagner", "Xanthos", "Yilmaz", "Zander", "Adler", "Berg", "Costa", "Dietz"]
STREETS = ["Kinoallee", "Filmstraße", "Lichtspielweg", "Projektorweg", "Leinwandplatz",
           "Atmos-Allee", "Vorhangstraße", "Popcorngasse"]
ZIPS = ["10115", "10117", "10119", "10243", "10245", "10247", "10315", "10317", "10318", "10405"]

# (group_cn, legacy_roles, dept_cn, count, title, contracts, hours, salary, zones, vacation_total)
ROLE_PLANS = [
    ("super_admin", ["admin_it_compliance"], "dept_executive_admin_backoffice", 8,
     "System & Cinema Super Admin", ("full-time",), (40,), "AT",
     ("server_room", "theatre_office", "projection"), 30),
    ("cinema_management", ["cinema_management"], "dept_executive_admin_backoffice", 30,
     "Theaterleitung / Cinema Director", ("full-time",), (40,), "AT",
     ("theatre_office", "foyer", "dispatch"), 30),
    ("shift_lead", ["usher_guest_service"], "dept_front_of_house_service", 120,
     "Schichtleitung / Floor Supervisor", ("shift-based",), (40,), "TV-L E6",
     ("foyer", "hall1", "concessions", "box_office"), 28),
    ("projection_tech", ["projection_media_tech"], "dept_tech_facility_safety", 50,
     "Filmvorführer & Kinotechnik", ("full-time",), (40,), "TV-L E7",
     ("projection", "hall1", "server_room"), 30),
    ("accounting_finance", ["finance_controlling"], "dept_executive_admin_backoffice", 160,
     "Buchhaltung & Controlling", ("full-time",), (40,), "TV-L E8",
     ("accounting_office", "cash_office"), 30),
    ("hr_scheduling", ["admin_it_compliance"], "dept_executive_admin_backoffice", 120,
     "Personalwesen & Dienstplanung", ("full-time",), (40,), "TV-L E8",
     ("dispatch", "staff_room"), 30),
    ("marketing_events", ["marketing_crm_pr", "events_b2b_vip"], "dept_marketing_events_b2b", 240,
     "Marketing, Events & Premieren", ("full-time", "part-time"), (38, 30), "TV-L E7",
     ("foyer", "vip_lounge", "kids_lounge"), 28),
    ("it_support", ["admin_it_compliance"], "dept_tech_facility_safety", 72,
     "IT & Infrastruktur", ("full-time",), (40,), "TV-L E9",
     ("server_room", "projection"), 30),
    ("security_patrol", ["safety_security_haccp"], "dept_tech_facility_safety", 180,
     "Sicherheitsdienst", ("shift-based",), (40,), "TV-L E4",
     ("entrance", "foyer", "stairwell_north"), 26),
    ("cleaning_maintenance", ["facility_logistics"], "dept_tech_facility_safety", 250,
     "Reinigung & Facility", ("part-time",), (20,), "TV-L E2",
     ("foyer", "wc_men", "wc_women", "staff_room"), 22),
    ("external_contractor", ["facility_logistics"], "dept_tech_facility_safety", 170,
     "Externer Dienstleister", ("mini-job",), (10,), "Contractor",
     ("loading_bay", "warehouse"), 0),
]
# ticketing_concessions (1,600) is handled by TICKET_PLAN below (sub-roles rotate).
TICKET_PLAN = ("ticketing_concessions", "dept_front_of_house_service", 1600,
               "Kasse, Einlass, Bar, Shop, Arcade & Gastronomie",
               ["boxoffice_sales", "usher_guest_service", "concessions_bar",
                "restaurant_catering", "entertainment_host"],
               ("mini-job", "part-time", "shift-based"), (10, 20, 30), "TV-L E3",
               ("box_office", "entrance", "concessions", "bar", "merch_shop",
                "arcade", "kids_lounge", "hall1", "foyer"), 24)

SHIFT_GROUPS = ("Frühschicht", "Spätschicht", "Nachtschicht", "Wechselschicht", "Tagdienst")


def e_dn(uid):
    return f"uid={uid},ou=people,{BASE}"


def g_dn(cn):
    return f"cn={cn},ou=roles,{BASE}"


def d_dn(cn):
    return f"cn={cn},ou=departments,{BASE}"


def write_chunks(out_dir, prefix, lines, limit=900):
    """Pack whole entries (blank-line separated) into deterministic LDIF chunks."""
    out_dir.mkdir(parents=True, exist_ok=True)
    for stale in out_dir.glob(f"{prefix}_*.ldif"):
        stale.unlink()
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
    for i, c in enumerate(chunks, 1):
        hdr = [f"# Rev. 103 generated {prefix} chunk {i} (deterministic)", "version: 1"]
        (out_dir / f"{prefix}_{i:02d}.ldif").write_text("\n".join(hdr + c) + "\n", encoding="utf-8")
    return len(chunks)


def user_entry(uid, plan, n, rng):
    """One complete inetOrgPerson + cineHausEmployee entry (Pass 1)."""
    given = GIVEN[rng.randrange(len(GIVEN))]
    sn = SURN[rng.randrange(len(SURN))]
    street = f"{STREETS[rng.randrange(len(STREETS))]} {1 + rng.randrange(140)}"
    zipc = ZIPS[rng.randrange(len(ZIPS))]
    contract = plan["contracts"][rng.randrange(len(plan["contracts"]))]
    hours = plan["hours"][rng.randrange(len(plan["hours"]))]
    zones = plan["zones"]
    zone = zones[rng.randrange(len(zones))]
    shift = SHIFT_GROUPS[rng.randrange(len(SHIFT_GROUPS))]
    total = int(plan["vacation"])
    used = int(rng.randrange(total + 1)) if total > 0 else 0
    balance = round(rng.uniform(-24.0, 32.0), 1)
    hire_year = 2015 + (n % 10)
    hire_month = 1 + (n % 12)
    hire_day = 1 + (n % 28)
    return [
        f"dn: {e_dn(uid)}", "objectClass: top", "objectClass: person",
        "objectClass: organizationalPerson", "objectClass: inetOrgPerson",
        "objectClass: cineHausEmployee",
        f"uid: {uid}", f"cn: {given} {sn}", f"givenName: {given}", f"sn: {sn}",
        f"mail: {uid}@cinehaus.local",
        f"telephoneNumber: +49 30 5550{n % 10000:04d}",
        f"mobile: +49 170 5550{n % 10000:04d}",
        f"employeeNumber: CH-EMP-2{n:05d}",
        f"title: {plan['title']}",
        f"street: {street}", f"postalCode: {zipc}", "l: Berlin", "st: Berlin", "c: DE",
        f"departmentNumber: {plan['dept']}",
        f"description: Employee {uid} - {plan['group']}",
        f"chContractType: {contract}",
        f"chHireDate: {hire_year:04d}-{hire_month:02d}-{hire_day:02d}",
        f"chWeeklyHours: {hours}",
        f"chSalaryTier: {plan['salary']}",
        f"chVacationTotal: {total}",
        f"chVacationUsed: {used}",
        f"chVacationRemaining: {total - used}",
        f"chTimeTrackingBalance: {balance:+.1f}",
        f"chWorkZone: {zone}",
        f"chShiftGroup: {shift}",
        f"userPassword: {PASS}", "",
    ]


LEGACY_ROLES = {
    "cinema_management", "program_booking", "finance_controlling", "admin_it_compliance",
    "marketing_crm_pr", "events_b2b_vip", "customer_support", "boxoffice_sales",
    "usher_guest_service", "concessions_bar", "restaurant_catering", "kitchen_stewarding",
    "entertainment_host", "projection_media_tech", "facility_logistics", "safety_security_haccp",
}


def main():
    root = pathlib.Path(__file__).resolve().parents[2]
    gdir = root / "dev_and_test" / "docker_containers" / "ldap" / "generated"
    rng = random.Random(103)

    plans = []
    for gcn, legacy, dept, count, title, contracts, hours, salary, zones, vac in ROLE_PLANS:
        plans.append({"group": gcn, "legacy": list(legacy), "dept": dept, "count": count,
                      "title": title, "contracts": contracts, "hours": hours, "salary": salary,
                      "zones": zones, "vacation": vac})
    t_gcn, t_dept, t_count, t_title, t_roles, t_contracts, t_hours, t_sal, t_zones, t_vac = TICKET_PLAN
    plans.append({"group": t_gcn, "legacy": t_roles, "dept": t_dept, "count": t_count,
                  "title": t_title, "contracts": t_contracts, "hours": t_hours,
                  "salary": t_sal, "zones": t_zones, "vacation": t_vac})

    entries, group_members, legacy_mem, dept_mem = [], {}, {}, {}
    by_group = {}
    n = 0
    for plan in plans:
        uids = []
        for _ in range(int(plan["count"])):
            n += 1
            uid = f"stf{n:04d}"
            uids.append(uid)
            entries += user_entry(uid, plan, n, rng)
            group_members.setdefault(plan["group"], []).append(uid)
            if plan["group"] == "ticketing_concessions":
                lrole = plan["legacy"][n % len(plan["legacy"])]
            else:
                lrole = plan["legacy"][n % len(plan["legacy"])]
            legacy_mem.setdefault(lrole, []).append(uid)
            dept_mem.setdefault(plan["dept"], []).append(uid)
        by_group[plan["group"]] = uids

    chunks_users = write_chunks(gdir, "41_staff3000", entries)

    # --- Pass 2: manager DN resolution (all targets exist from Pass 1) --------
    super_admins = by_group["super_admin"]
    directors = by_group["cinema_management"]
    shiftleads = by_group["shift_lead"]
    mgr_lines = []

    def add_manager(uid, target_dn):
        mgr_lines.extend([f"dn: {e_dn(uid)}", "changetype: modify", "add: manager",
                          f"manager: {target_dn}", ""])

    for uid in super_admins:
        add_manager(uid, e_dn("super_admin"))
    for i, uid in enumerate(directors):
        add_manager(uid, e_dn(super_admins[i % len(super_admins)]))
    for i, uid in enumerate(shiftleads):
        add_manager(uid, e_dn(directors[i % len(directors)]))
    for plan in plans:
        if plan["group"] in ("super_admin", "cinema_management", "shift_lead"):
            continue
        for i, uid in enumerate(by_group[plan["group"]]):
            add_manager(uid, e_dn(shiftleads[i % len(shiftleads)]))
    chunks_mgr = write_chunks(gdir, "42_staff3000_managers", mgr_lines)

    # --- new top-level role groups (ou=roles) ---------------------------------
    new_groups = [g for g in group_members if g not in LEGACY_ROLES]
    grp_lines = []
    for gcn in new_groups:
        grp_lines += [
            f"dn: {g_dn(gcn)}", "objectClass: top", "objectClass: groupOfUniqueNames",
            f"cn: {gcn}", "description: Rev. 103 top-level role group",
            f"uniqueMember: {e_dn('super_admin')}", "",
        ]
    chunks_groups = write_chunks(gdir, "43_role_groups", grp_lines)

    gm_lines = []
    for gcn in new_groups:
        for uid in group_members[gcn]:
            gm_lines += [f"dn: {g_dn(gcn)}", "changetype: modify", "add: uniqueMember",
                         f"uniqueMember: {e_dn(uid)}", ""]
    # NOTE: cinema_management already exists in the legacy 16 role groups — its
    # memberships are emitted once via 45_legacy_members (no duplicate add).
    chunks_gm = write_chunks(gdir, "44_role_group_members", gm_lines)

    lg_lines = []
    for rcn, uids in legacy_mem.items():
        for uid in uids:
            lg_lines += [f"dn: {g_dn(rcn)}", "changetype: modify", "add: uniqueMember",
                         f"uniqueMember: {e_dn(uid)}", ""]
    for dcn, uids in dept_mem.items():
        for uid in uids:
            lg_lines += [f"dn: {d_dn(dcn)}", "changetype: modify", "add: uniqueMember",
                         f"uniqueMember: {e_dn(uid)}", ""]
    chunks_lg = write_chunks(gdir, "45_legacy_members", lg_lines)

    print(f"[generate_ldap_staff_3000] ok: users={n} chunks(users={chunks_users}, "
          f"managers={chunks_mgr}, groups={chunks_groups}, group_members={chunks_gm}, "
          f"legacy_members={chunks_lg})")


if __name__ == "__main__":
    main()
