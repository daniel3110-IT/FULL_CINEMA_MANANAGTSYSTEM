# Future Roadmap 05 — Architecture, Platform & Multi-Tenancy Reference (F-137 … F-166)

> Part of the Phase I future roadmap (6 files, 200 specs) · 2026-12-30 · English only
> Scope: code architecture, UI framework, API/DB governance, performance, a11y, platform policies
> **DESIGN-ONLY NOTICE:** the Multi-Tenancy items (F-162…F-166) are architecture/feasibility REFERENCE.
> Multi-Tenancy is **NOT** a runtime feature and must NOT be implemented (Rev. 57 single-tenant stands).

| ID | Feature | Scope (1-line spec) | Area | Perm | Prio | Effort |
|---|---|---|---|---|---|---|
| F-137 | core/modules/views tree | Target folder architecture: `core/` (router, auth, db, i18n, ui-kit) · `modules/<feature>/` · `views/` | Architecture | – | P1 | L |
| F-138 | 350-line debt burn-down | Split all ~35 production files >350 lines along responsibility seams | Architecture | – | P1 | L |
| F-139 | Module registry v2 | Validate `module.json` contract; runtime toggle with dependency checks | Platform | – | P2 | M |
| F-140 | Route metadata registry | Route → title/permission/breadcrumb/icon table generated from enum | Platform | – | P1 | M |
| F-141 | Shared UI kit | `ch-table`, `ch-form`, `ch-modal`, `ch-toast` components documented once | Frontend | – | P1 | M |
| F-142 | Token lint gate | CI lint: no hardcoded hex outside `tokens.css` | Frontend | – | P1 | S |
| F-143 | Unified error boundary | Friendly error page + correlation id for web and API | Platform | – | P1 | S |
| F-144 | API v2 + OpenAPI drift gate | Route changes must update openapi/v2_openapi (CI diff) | API | – | P1 | S |
| F-145 | Legacy envelope sunset | Retire `{fehler,code}` legacy API envelope with versioned deprecation | API | – | P2 | M |
| F-146 | Migration runner | Single guarded schema source + checksummed apply + rollback notes | Data | – | P2 | M |
| F-147 | Legacy German schema decommission | Reconcile `app/sql/cinehausdb.sql` (German tables) with live English schema; retire drift | Data | – | P1 | L |
| F-148 | i18n runtime v2 | String catalogue extraction, coverage gate per surface (DE primary/EN secondary) | Platform | – | P2 | M |
| F-149 | Accessibility baseline | WCAG AA pass: focus rings, contrast, labels, reduced motion per surface | Frontend | – | P1 | M |
| F-150 | Performance budgets | CI probe: TTFB < 500 ms cold, per-route < 100 ms, zero assets > 300 ms | Platform | – | P2 | S |
| F-151 | Public page cache | Redis-backed cache with explicit TTL + purge hooks | Platform | – | P2 | M |
| F-152 | Session hardening review | Cookie flags, rotation on privilege change, idle timeout policy | Security | – | P2 | S |
| F-153 | Secret scan CI gate | `.env` guard + secret scanner on every push (no real creds in git) | Security | – | P1 | S |
| F-154 | PHPStan ramp | Level 5 → 6 burn-down plan with per-module allowlist | Platform | – | P3 | M |
| F-155 | Dev/prod parity checklist | Per-service parity list in `DOCKER_AND_INFRASTRUCTURE.md` | Ops | – | P2 | S |
| F-156 | Backup/restore drills | Automated dump + volume snapshot drill with restore proof | Ops | – | P2 | M |
| F-157 | Structured logs + request ids | Request correlation id across web + API + webhooks | Platform | – | P2 | S |
| F-158 | Health endpoints standard | `/health` JSON per surface (web/API/surfaces) for probes | Platform | – | P1 | S |
| F-159 | Feature flags registry | `configurations`-backed flags with admin UI and audit | Platform | system.manage | P2 | M |
| F-160 | Rate-limit policy matrix | Documented limits per endpoint class (public/API/auth) | API | – | P2 | S |
| F-161 | GDPR toolkit | Member export + delete jobs with audit trail | Data | system.manage | P2 | M |
| F-162 | Multi-Tenancy feasibility | Design-only feasibility assessment (below) | Architecture | – | – | – |
| F-163 | Microsoft-stack comparison | Design-only platform comparison (below) | Architecture | – | – | – |
| F-164 | Isolation pattern catalog | Row-level / schema / DB-per-tenant patterns (below) | Architecture | – | – | – |
| F-165 | SaaS cost model sketch | Design-only cost sketch for an optional SaaS scenario | Architecture | – | – | – |
| F-166 | Single-tenant runtime guard | Policy check: zero multi-tenant code may enter `app/` (Rev. 57 stands) | Governance | – | P1 | S |

## Multi-Tenancy — Feasibility & Microsoft-Stack Reference (DESIGN ONLY)

> **REFERENCE ONLY — NOT a runtime feature.** Rev. 57 deliberately removed the former multi-tenant
> extension; single-tenant operation is binding. This section documents a feasibility view for
> product strategy talks and MUST NOT lead to code changes in this repository.

### Feasibility summary
| Dimension | Single-tenant today | Hypothetical multi-tenant |
|---|---|---|
| Data | one DB `cinemagsys`, 112 tables | tenant column (row-level) or schema-per-tenant; no engine RLS in MariaDB → lint-enforced WHERE guards |
| Identity | OpenLDAP DIT (`ou=roles` 16 groups) + local members | per-tenant IdP scoping; OpenLDAP base DN is single-root by design |
| Routing | 5 surfaces on one codebase (`app_mode.php`), 136 enum routes | tenant resolution layer in `index.php` touching every route/session |
| Media/config | shared `app/media/**`, `integrations.json`, `.env` | per-tenant isolation of media pools, flags and secrets |
| Ops | 34 containers, 10 sim bundles | per-tenant stacks would breach the ≤15 sim budget and FinOps caps |
| Verdict | **Stay single-tenant** | L–XL epic, recurring maintenance, no current business trigger |

### Microsoft-stack comparison (concept overview)
| Concern | This stack (PHP 8.5 · MariaDB 11.4 · Apache) | Microsoft stack (concept) |
|---|---|---|
| Row isolation | app-enforced tenant predicate | Azure SQL Row-Level Security via `SESSION_CONTEXT` policies |
| Identity | OpenLDAP + Authentik (OIDC) | Microsoft Entra ID (B2B / External ID), per-tenant app registrations |
| Tenancy middleware | router-level code | ASP.NET Core with `Finbuckle.MultiTenant`-style resolver |
| Scale-out | single MariaDB instance | Azure SQL elastic pools / DB-per-tenant |
| Secrets | `.env` (gitignored) | Azure Key Vault + App Configuration |
| Cost control | toolbox caps + FinOps ledger | per-tenant subscriptions/resource groups + cost management |

### Rules if the topic is ever revisited
1. Tenant resolution is an explicit router contract — never a global superglobal.
2. A tenant-scope lint gate must prove every SQL path is scoped before any tenant code merges.
3. Only an ADR superseding Rev. 57 may open implementation; until then F-166 enforces the guard.

## Delivery guardrails
- F-137/F-138 start Phase II: target tree `core/` (router, auth, db, i18n, ui-kit) · `modules/<feature>/` · `views/`.
- All architecture changes run the vertical-slice loop; touched files stay <350 lines.

