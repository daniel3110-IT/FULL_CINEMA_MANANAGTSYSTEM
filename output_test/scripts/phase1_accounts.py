#!/usr/bin/env python3
"""Phase 1 account inventory — every documented account from 01_ldap_accounts.md / 02_app_accounts.md."""
from __future__ import annotations

# LDAP staff (01_ldap_accounts.md, Rev. 92): 253 accounts
LDAP_ACCOUNTS: list[tuple[str, str, str]] = (
    [("super_admin", "Admin#2026!", "mgmt (all 16 roles)")]
    + [("qa01", "Staff#2026x", "cinema_management, finance_controlling, admin_it_compliance"),
       ("qa02", "Staff#2026x", "cinema_management, boxoffice_sales, restaurant_catering, projection_media_tech")]
    + [(f"emp{i:03d}", "Staff#2026x", "mitarbeiter (2-4 roles)") for i in range(1, 251)]
)

# App accounts (02_app_accounts.md) — identifier is the login value (e-mail preferred)
APP_ACCOUNTS: list[tuple[str, str, str]] = (
    [("test@example.org", "Kunde#2026x", "Test (kunde + Platinum)")]
    + [(f"test{i}@example.org", "Kunde#2026x", "test customer") for i in range(1, 9)]
    + [("anna.beispiel@example.org", "Kunde#2026x", "seed 100"),
       ("bernd.mueller@example.org", "Kunde#2026x", "seed 101"),
       ("carla.schmidt@example.org", "Kunde#2026x", "seed 102"),
       ("david.hoffmann@example.org", "Kunde#2026x", "seed 103"),
       ("eva.testadmin@example.org", "Kunde#2026x", "seed 105 (mgmt flag)")]
    + [("mitglied@example.org", "Kunde#2026x", "member demo"),
       ("mitglied.monat@example.org", "Kunde#2026x", "member demo (monthly)")]
    + [(f"mitglied{i:02d}@example.org", "Kunde#2026x", "member bulk") for i in range(1, 21)]
    + [("standard.mitglied@example.org", "Kunde#2026x", "CineClub 2001"),
       ("vip.mitglied@example.org", "Kunde#2026x", "CineClub 2002"),
       ("platinum.mitglied@example.org", "Kunde#2026x", "CineClub 2003"),
       ("minor.mitglied@example.org", "Kunde#2026x", "CineClub 2004"),
       ("expired.mitglied@example.org", "Kunde#2026x", "CineClub 2005"),
       ("inactive.mitglied@example.org", "Kunde#2026x", "CineClub 2006 (inactive)")]
)

# demo.* usernames from seed_demo_data.php: vornamen[0..19]
_DEMO_FIRST = ["laura", "jonas", "mira", "felix", "sofia", "paul", "elena", "tim", "clara",
               "david", "nele", "erik", "ida", "lukas", "marie", "ben", "anna", "tom",
               "julia", "max"]
APP_ACCOUNTS += [(f"demo.{n}.{i + 1}@example.org", "Kunde#2026x", "demo customer 201-220")
                 for i, n in enumerate(_DEMO_FIRST)]

# Archive accounts (Rev. 44, IDs 501-506) + media seed admin (Rev. 46)
APP_ACCOUNTS += [
    ("peter.parkplatz@cinehaus.local", "Personal#26", "archive 501"),
    ("sabine.service@cinehaus.local", "Personal#26", "archive 502"),
    ("max.mitglied@example.org", "Kunde#2026x", "archive 503 (expired)"),
    ("lisa.langzeit@example.org", "Kunde#2026x", "archive 504 (expired)"),
    ("karl.kostenlos@example.org", "Kunde#2026x", "archive 505 (no membership)"),
    ("admin.archive@cinehaus.local", "Admin#2026!", "archive 506 (mgmt)"),
    ("admin@ki-cinehaus.local", "Admin!Test2026", "media seed master admin (Rev. 46)"),
]

# Documented-only (not resolvable / not applicable): CineClub expanded 2007-2150 emails are
# generated at seed time as <first>.<last><id>@example.org (seed_members_expanded.php) —
# not listed individually in 02_app_accounts.md; synthetic band syn.* (50000-79999) not seeded;
# cinewebadmin optional break-glass not provisioned.
NOT_ENUMERABLE = [
    "mitglied2007 … mitglied2150 (CineClub expanded, 144 accounts): e-mail generated at seed "
    "time as <firstname>.<lastname><id>@example.org (seed_members_expanded.php) — no fixed list",
    "syn.<name> synthetic band 50000-79999 (Synthetic#2026!): not seeded in the current env",
    "cinewebadmin (optional break-glass, KINO_WEBADMIN_PASSWORD in .env): optional, not provisioned",
]

# Cinema surfaces (login targets)
SURFACES = {
    "public_8081": ("http://localhost:8081", "kunde"),
    "mgmt_8098": ("http://localhost:8098", "mitarbeiter"),
    "pos_8099": ("http://localhost:8099", "mitarbeiter"),
    "control_8100": ("http://localhost:8100", "mitarbeiter"),
}
