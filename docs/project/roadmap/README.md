# Roadmap

Plan for the next stage of the CineHouse cinema system. Planning only: nothing in this folder is
implemented by being listed here. Written on 2027-01-01 from the audit in `output_test/`, a review of
the main code paths and the existing documents.

## 1. Where to start

| Question | File |
|---|---|
| Which rules, IDs and priorities apply? | [01-conventions.md](01-conventions.md) |
| Which finding is solved by which measure? | [02-traceability.md](02-traceability.md) |
| Which documents move, merge or end? | [03-docs-migration.md](03-docs-migration.md) · detailed plan: [03-docs-migration-package-c-plan.md](03-docs-migration-package-c-plan.md) |
| What is broken? | [bugfixes/01-audit-reconciliation.md](bugfixes/01-audit-reconciliation.md), [bugfixes/02-additional-findings.md](bugfixes/02-additional-findings.md) |
| How will the pages look and work? | [redesign/01-redesign-plan.md](redesign/01-redesign-plan.md) |
| How should daily work run? | [workflows/01-core-workflows.md](workflows/01-core-workflows.md) |
| What changes inside the code? | [code-improvements/01-code-improvements.md](code-improvements/01-code-improvements.md) |
| Which test data and tests are needed? | [data-and-tests/01-test-data-and-tests.md](data-and-tests/01-test-data-and-tests.md) |
| Which pictures and templates are needed? | [assets-and-templates/01-assets-and-templates.md](assets-and-templates/01-assets-and-templates.md) |
| Which ideas are realistic? | [future-enhancements/01-feasibility.md](future-enhancements/01-feasibility.md) |
| How are pictures created? | [ai-media-guides/01-comfyui-and-ai-studio.md](ai-media-guides/01-comfyui-and-ai-studio.md) |

## 2. Feature catalogue: 1,080 features

| File | Area | Features |
|---|---|---|
| [01-web-website.md](features/01-web-website.md) | Website and programme | 60 |
| [02-tix-booking.md](features/02-tix-booking.md) | Booking, tickets, refunds | 60 |
| [03-mem-membership.md](features/03-mem-membership.md) | Membership and account | 60 |
| [04-pos-box-office.md](features/04-pos-box-office.md) | Box office and kiosk | 60 |
| [05-gas-gastronomy.md](features/05-gas-gastronomy.md) | Restaurant, bar, snacks | 60 |
| [06-shp-shop.md](features/06-shp-shop.md) | Fan shop and vouchers | 60 |
| [07-prg-programme.md](features/07-prg-programme.md) | Films, schedule, halls | 60 |
| [08-ctl-cinema-control.md](features/08-ctl-cinema-control.md) | Cinema control | 60 |
| [09-sig-signage.md](features/09-sig-signage.md) | Digital signage | 60 |
| [10-mkt-marketing.md](features/10-mkt-marketing.md) | Marketing | 60 |
| [11-stf-staff.md](features/11-stf-staff.md) | Staff and shifts | 60 |
| [12-fin-finance.md](features/12-fin-finance.md) | Accounting and reports | 60 |
| [13-fac-facility.md](features/13-fac-facility.md) | Facility and maps | 60 |
| [14-iam-access.md](features/14-iam-access.md) | Sign-in and permissions | 60 |
| [15-int-integrations.md](features/15-int-integrations.md) | External systems | 60 |
| [16-aix-assistant.md](features/16-aix-assistant.md) | Assistant and AI | 60 |
| [17-ops-operations.md](features/17-ops-operations.md) | Operation and tests | 60 |
| [18-acc-accessibility.md](features/18-acc-accessibility.md) | Accessibility | 60 |

The catalogue also lists functions that already exist, so that each area is complete. The column
`State` shows this.

## 3. Order of work

| Stage | Content | Done when |
|---|---|---|
| 0 | Decisions in section 4; retest of F-04, F-05, F-06, F-19, F-20 | Each has a result with date |
| 1 | N-22, N-19, N-20, N-25; column check, error logging, no code line limit | Tests 4, 9 and 10 in the test plan pass |
| 2 | Booking and payment core: CI-01 to CI-06, N-01 to N-03 | Tests 1, 2, 3 and 6 pass |
| 3 | Real ticket codes, refunds, cancelled screenings | Workflows 3, 4 and 5 pass |
| 4 | One schema source, new test data | All checks after seeding pass twice |
| 5 | Redesign steps 1 to 4: base, staff frame, booking, till | Workflows 1 and 2 pass |
| 6 | Redesign steps 5 to 12 | Goals in the redesign plan are met |
| 7 | Remaining P2 features per area | Accepted per feature |
| 8 | P3 and P4 after the feasibility check | Decision recorded |

Real sales need more than this list: certified security module, tax decision, legal check and a
security review by people outside the project.

## 4. Open decisions

| No. | Decision | Who | Blocks |
|---|---|---|---|
| 1 | VAT rates for tickets, food, drinks and combos | Tax adviser | FIN-001 to FIN-005, TD-06 |
| 2 | Mascot: lynx or owl | Client | MKT-055 |
| 3 | One sign-in form or two tabs | Client | IAM-003 |
| 4 | Leading system for invoices | Client, tax adviser | FIN-055 |
| 5 | Payment and terminal provider | Client | INT-013, POS-038 |
| 6 | Legal scope of accessibility duties | Lawyer | ACC-052, ACC-058 |
| 7 | Rights to film posters | Client | PRG-007 |
| 8 | Expiry of vouchers, points and levels | Lawyer, client | SHP-043, MEM-036, MEM-041 |
| 9 | Colour set: `tokens.css` (proposed) or `ch-theme.css` | Client | Redesign step 1, CI-27 |

## 5. Working with this folder

1. Choose one feature or finding and check its state in the code.
2. Write a requirement in `docs/project/requirements/` with the template from `docs/templates/`.
3. Build, test and accept it.
4. Change the state here and move the requirement to `docs/completed/`.
