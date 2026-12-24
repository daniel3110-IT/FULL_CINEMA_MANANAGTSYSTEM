# ADR-Rev85 — Decisions D-85-01..10 (APPROVED 2026-12-24)

> Wave: Rev. 85 · Status: **ACCEPTED** · Approved by user (plan-mode gate) →
> D-85-01..10 recommended, A1-A6 approved. Plan set: `docs/01_project_topics/00_OPEN_TOPICS/Rev85_CineHaus_IAM_i18n_Integration/`.

| # | Decision | Resolution |
|---|---|---|
| D-85-01 | 550-line cap vs single-schema rule | Keep `app/sql/cinehausdb.sql` single (AGENT.md §10); exempt as mandated single guarded source. All NEW files < 550 lines; split the 6 existing >550-line code files. |
| D-85-02 | LDAP DIT migration | ADD `ou=departments` + `ou=roles` (authoritative). Keep `ou=groups` as deprecated alias for one revision; then remove. |
| D-85-03 | Zero local staff credentials | Purge staff `PassHash→'!ldap'`, `AuthQuelle='ldap'`. KEEP `cinewebadmin` break-glass (ADR-Rev83-02) + customer local accounts (`kunde`). |
| D-85-04 | Uniform test passwords (fictional) | QA + 250 emp share `Staff#2026x`; `super_admin` uses `Admin#2026!`. |
| D-85-05 | Permission union | roles ∪ inherited departments: `PersonalRolle.ID_Department` FK + `DepartmentRecht`; extend `rechte_laden()`; `mgmt` short-circuit unchanged. |
| D-85-06 | Multi-instance hub | `ServiceIntegrationInstance` + `ServiceEndpoint` + `ServiceSyncLog`; `IntegrationOrchestrator` + 5 sync services; local+cloud defaults; ENV-only secrets; per-instance active toggle. |
| D-85-07 | IMDb / live search | NO invented IMDb API. Seed local `ImdbRecord` dataset (400+); live search = DB query + optional existing `tmdb_client.php` bridge (flag OFF). External API = §2c cost gate. |
| D-85-08 | New modules | FanShop, DocumentTemplate(locale), ShowtimeEdition, HallTech (Atmos/4D/IMAX/DolbyVision), ImdbRecord. |
| D-85-09 | Seed ID bands | customers 51000-51499, LDAP staff DB 80000-80249, F&B catalog 90000-90399, movies 95000-95399. |
| D-85-10 | Cloud service instances | Default LOCAL instances active; cloud instances config-only, `IsActive=0` (no spend) until §2c-approved. |

## Assumptions A1-A6 (approved)
- A1: §2 reconstruction from Deliverables 5/6 (truncated answer) — CONFIRMED.
- A2: Team Chat = Nextcloud Talk (`talk_client.php`).
- A3: Mail Server = Stalwart; lists management@/accounting@/marketing@/service@/gastro@/entertainment@/tech-facility@.
- A4: 400+ movies = expansion band 95000+.
- A5: Fan-shop = NEW module.
- A6: customer ID band 51000-51499 (avoids synthetic 50000-79999 collision).
