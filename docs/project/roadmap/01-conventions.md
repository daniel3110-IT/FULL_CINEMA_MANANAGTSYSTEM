# Roadmap Conventions

Applies to every file below `docs/project/roadmap/`. Planning only: nothing here is implemented.

## 1. Scope rules

| Rule | Meaning |
|---|---|
| Single tenant | One cinema operator. No tenant table, column or switch. Business customers are `organizations` records. |
| Stack | PHP 8.5, MariaDB 11.4, Apache. No framework, Composer, npm, CDN or build step. |
| Language | Documentation and identifiers in English. UI text in German and English. |
| Code file length | No limit. The former 350-line rule for code files is withdrawn and is not a reason to split a file. |
| Markdown length | Under 350 lines, or a table of contents at the top. |
| Production | Deployed by people from a reviewed runbook. No AI access. |

## 2. Feature IDs

New features use AREA-number, for example `TIX-014`. Older `F-nnn` IDs stay as references only,
because the same numbers were used for different things: `F-103` is the promo code generator in
`PLAN.md` and the LDAP role sync in `app/core/auth/rbac_map.php`. Audit findings also use `F-nn`.

| Area | Topic |
|---|---|
| WEB | Public website and programme |
| TIX | Seat selection, booking, tickets, refunds |
| MEM | Membership, loyalty, customer account |
| POS | Box office, kiosk, cash handling, receipts |
| GAS | Restaurant, bar, snacks, kitchen |
| SHP | Fan shop and vouchers |
| PRG | Films, scheduling, halls, rights |
| CTL | Cinema control, projection, hall technology |
| SIG | Digital signage |
| MKT | Marketing, campaigns, advertising |
| STF | Staff, shifts, time tracking, leave |
| FIN | Accounting, tax, reporting |
| FAC | Facility, maintenance, parking, maps |
| IAM | Sign-in, roles, permissions |
| INT | External systems and APIs |
| AIX | Assistant, knowledge base, AI functions |
| OPS | Monitoring, backup, test and release |
| ACC | Accessibility |

## 3. Feature record

| Field | Content |
|---|---|
| ID | Area and number |
| Feature | Short name |
| Behaviour and acceptance | What the system does, written so that another person can check it |
| Builds on | Existing route, table or feature ID; `new` if none |
| Priority | P1 to P4 |
| State | `exists`, `partial`, `new` |

## 4. Priorities

| Priority | Meaning |
|---|---|
| P1 | Daily work or a legal duty fails without it |
| P2 | Clear benefit for guests or staff, needed for the redesign |
| P3 | Useful extension after P1 and P2 |
| P4 | Idea that needs a decision or a trial first |

## 5. Evidence labels

| Label | Meaning |
|---|---|
| Confirmed | Seen in the current code or in an audit record |
| Needs retest | Code changed after the audit of 2027-01-01; no new test run exists |
| Unverified | Plausible, but not checked |
| Decision needed | Requires the client, a tax adviser or a lawyer |
