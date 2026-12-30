# Rev. 85 — CineHaus IAM · Full Bilingual DE/EN i18n · Multi-Instance Integration Hub
# 00_EXECUTION_PLAN.md  (PLAN MODE · qwen/qwen3.6-plus · 2026-12-24)

> Wave: **Rev. 85** · Baseline: Rev. 84 (87 enum routes, 77 tables, 481 tests green,
> verify_rev83.sh PASS=11). Project: FULL_CINEMA_MANANAGTSYSTEM.
> Stack: PHP 8.5 + MariaDB 11.4 (cinemagsys) + Apache mod_php. NO framework/Composer/npm/CDN/build.
> Scope: Dev/Test only (AGENTS.md §2e). No Git writes (§11c). Secrets only .env.
> Persistence: staged in /tmp/cline_rev85_*.md (plan mode blocks project writes);
> ACT S0 copies this set into docs/project/topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/.

## 1. Activated governance & roles (Deliverable 1)
Loaded on demand from TEMPLATE LIBRARY (LOCAL) 00_AI_PROJECT_TEMPLATES via
TEMPLATE_INDEX.md + roles/_routing_matrix.md §1/§2/§4/§5 (T3 default set, domain 01_software_engineering).

| Persona (roles/) | Used for |
|---|---|
| architecture/senior-principal-software-architect | boundaries, schema diff, route/API, permission-union engine |
| architecture/senior-principal-system-architect | multi-instance hub, cross-service IAM propagation, NFRs, core-only gate |
| engineering/senior-software-engineer | PHP MVC slices, guarded schema blocks, CLIs, adapters |
| engineering/senior-infrastructure-engineer | LDAP DIT migration, LDIF render, compose service instances |
| engineering/senior-automation-architect-engineer | deterministic seed + SVG generators (seed_massive pattern) |
| engineering/system-scripting-specialist | bash/python ops scripts (capabilities.scripting) |
| engineering/local-ai-runtime-engineer | LM Studio endpoint only (capabilities.local_ai; PROJECT_PROFILE) |
| design-ux/lead-designer + design-ux/senior-ui-ux-designer | accordion sidebar, bilingual UI, layout regression |
| quality-docs/security-hardening-auditor | zero-local-credential purge, fail-closed RBAC, secret gate |
| quality-docs/senior-documentation-specialist | docs/ADR/open-topics sync |
| strategy-management/senior-coordinator | slice sequencing, PLAN→ACT handoff |

Skills: spec-writing, testing, localization-i18n (conditional, locale set requested),
cross-platform-scripting, local-inference-routing, finops.
Blueprints: architecture/rbac-auth, architecture/database-migrations (adapted: single guarded
cinehausdb.sql per AGENT.md §10), api/api-contract, frontend/frontend-architecture,
backend/backend-architecture, security/secrets-and-crypto, security/audit-trail,
testing/layout-regression, ai-local/local-llm-adapter, quality/quality-gate-sweep.
Workflows: 05-vertical-slice-protocol (8-gate loop), 01-discovery-specification,
03-testing-verification, 06-open-topics-tracker, 00-handoff-snapshot.
Tier rules: tiers/tier3-multi-service.md; FinOps 85/12/3, PLAN qwen3.6-plus / ACT deepseek-v4.1-flash-1214.

## 2. Binding constraints
- English canonical identifiers for ALL new code/tables/columns/enums/LDAP CNs/API/comments/docs.
  Existing German DB columns stay (AGENT.md §9.1/§10 backward compat); bilingual via additive *En/*De.
- Full DE/EN i18n: 100% static UI (__t) AND dynamic DB content (localized_field resolver).
- EVERY new/planned file < 550 lines (user override of the 350 rule). Bulk data via deterministic
  generators + chunked modules, never one giant file.
- Schema: single guarded app/sql/cinehausdb.sql (root import; app user DML-only). See decision D-85-01.
- FE↔BE: versioned API only; server-side truth (prices/permissions/state recomputed in PHP).
- Core runs with ALL integrations OFF (integration_enabled file→env→OFF; integration_guard).
- External clients return ['ok','data','error'], never throw; secrets ENV-only.

## 3. Decision gates (§2c — require human approval before ACT)
| # | Decision | Recommendation |
|---|---|---|
| D-85-01 | 550-line cap vs single-schema rule | Keep cinehausdb.sql single (AGENT.md §10 overrides split); exempt as mandated single source; all NEW files <550. Split the 6 existing >550 code files. |
| D-85-02 | LDAP DIT migration | ADD ou=departments + ou=roles (authoritative); keep ou=groups as deprecated alias 1 revision for NC sync, then remove. |
| D-85-03 | Zero local staff credentials | Purge staff PassHash->'!ldap', AuthQuelle='ldap'. KEEP cinewebadmin break-glass (ADR-Rev83-02) + customer local accounts. |
| D-85-04 | Uniform test passwords (fictional) | QA+250 emp share Staff#2026x; super_admin Admin#2026!. Confirm exact values for credentials doc. |
| D-85-05 | Permission union | roles ∪ inherited departments: PersonalRolle.ID_Department FK + DepartmentRecht; extend rechte_laden(); mgmt short-circuit unchanged. |
| D-85-06 | Multi-instance hub | ServiceIntegrationInstance + ServiceEndpoint models; IntegrationOrchestrator + 5 sync services; local+cloud defaults; ENV secrets; per-instance active toggle. |
| D-85-07 | IMDb/live movie search | NO invented IMDb API. Seed local ImdbRecord dataset (400+); live search = DB FTS + optional existing tmdb_client.php bridge (flag). External API = §2c cost gate. |
| D-85-08 | New modules | FanShop, DocumentTemplate(locale), ShowtimeEdition, HallTech(Atmos/4D/IMAX/DolbyVision), ImdbRecord. |
| D-85-09 | Seed ID bands | reuse seed_massive bands: customers 50000-50599, LDAP staff 80000-80249, F&B catalog 90000-90399, movies 95000-95400. Verify vs seed_manifest.json. |
| D-85-10 | Cloud service instances | Default LOCAL instances seeded; cloud instances = config-only templates, OFF until §2c-approved (no spend). |

## 4. Ordered vertical slices (index — detail in 08_SLICES_VERIFICATION_MATRIX.md)
S0 persist plan + purge freeze · S1 §0 legacy purge + clean-slate reset/seed ·
S2 §0.5 English-canonical + i18n foundation · S3 two-tier LDAP DIT + 60-role registry schema ·
S4 account inventory (1 super-admin + 2 QA + 250 emp) · S5 zero-local-staff-credentials + union engine ·
S6 cross-service SSO entitlements + multi-instance hub schema · S7 IntegrationOrchestrator + 5 sync services ·
S8 embedded Nextcloud workspace + accordion management UI · S9 bilingual roles/departments UI ·
S10 bilingual movies/news/events/showtime editions + IMDb + live search ·
S11 bilingual gastronomy + fan-shop (350-400) · S12 bilingual hall tech (Atmos/4D) + compatibility guards ·
S13 bilingual document templates (booking/invoice/voucher) + CRUD · S14 600 customers/orgs + B2B/school ·
S15 docs/ADR/open-topics sync + full regression.
Each slice = full 8-gate loop. No next slice while a gate is red. 3 failures -> STOP + BUG_FIX_LOG.md (§2d).

## 5. Assumptions / reconstructions (flag for ACT confirmation)
- A1: user spec answer had a ~6953-char mid-§2 truncation; §2 sub-bullets reconstructed from
  Deliverables 5/6 (ImdbLookupService, instant live search, 400+ movies/IMDb, 4D/Atmos halls,
  multi-instance adapters, embedded Nextcloud workspace). Confirm in ACT S0.
- A2: Team Chat = Nextcloud Talk (talk_client.php exists) — no separate chat server assumed.
- A3: Mail Server = Stalwart (cinehaus-stalwart-mail); lists management@/accounting@/marketing@/
  service@/gastro@/entertainment@/tech-facility@ mapped from the 6 departments.
- A4: 400+ movies = expansion band 95000+ (existing films 1-10/401-422/501-530 untouched).
- A5: Fan-shop = NEW module (no merch table exists today).

## 6. FinOps & session rules
PLAN qwen/qwen3.6-plus (escalation qwen4-max <5% only with approval) · ACT deepseek-v4.1-flash-1214.
No mode switch inside a chat; ACT runs in a fresh chat from 09_HANDOFF_CHECKLIST.md.
No frontier auto-escalation. Ledger note in docs/reference/finops/ledger.md (ACT S0).

## 7. APPROVAL RECORD (binding for ACT)
- **Approved:** 2026-12-24 by user (plan-mode ask_question): "Approve all decisions and assumptions as
  recommended — proceed to ACT." => **D-85-01..10 APPROVED as recommended; A1-A6 APPROVED as stated.**
- User directive: "implement and execute everything completely ... exact order doesn't matter ... every
  single requirement, the entire plan, and the full implementation completely built, finalized, finished."
  => ACT must complete ALL slices S0-S15 and ALL spec sections (0, 0.5, 1, 2 + Deliverables 1-10);
  slice order is fixed by dependencies (08) but the user accepts any order that finishes everything.
- Execution model: ACT MODE deepseek/deepseek-v4.1-flash-1214 (fresh chat per AGENT.md / routing matrix §4).
  This PLAN chat (qwen/qwen3.6-plus) writes NO application code; it only produced this approved plan set.
- Cost gates honored: D-85-07 external IMDb/TMDB API stays OFF unless separately §2c-approved;
  D-85-10 cloud instances config-only OFF (no spend). Local defaults only.
