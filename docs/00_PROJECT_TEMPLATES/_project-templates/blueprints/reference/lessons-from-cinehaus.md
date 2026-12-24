# Lessons from AI_CINEHAUS_Cinemasystem (English record)

> Distilled from the source project's `docs/`, `AGENT.md`, and Rev. 39/41/42/44
> after-action reports. These are the evidence base for this whole template.

## A. Ten design principles

| # | Principle | Evidence / origin |
|---|---|---|
| L-1 | **Core first, integrations optional** — app+DB run alone; rest behind a flag, default OFF | core/integration split was retrofitted (Rev. 39); before, missing services broke dev |
| L-2 | **No build step, no CDN** — SSR + CSS vars + native modules | 40+ page portal ran with no bundler; privacy was a selling point |
| L-3 | **One token file rules the design** | `tokens.css` enabled a corporate refresh with no component edits; hardcodes broke theming |
| L-4 | **Idempotent schema + ID-banded seeds** | consolidation ended migration chaos; guarded ALTERs still grew unwieldy → use numbered migrations |
| L-5 | **Secrets only from env / encrypted store** | `.env` still leaked via broken `.gitignore` → automated scan from day 0 |
| L-6 | **Clients never throw** — `{ok,data,error}` + short timeout + fallback | `LlmBridge`/`ImageBridge` make AI optional, not a SPOF |
| L-7 | **Server-side truth** — prices, rights, occupancy recomputed | `seats.php` + UNIQUE constraints stopped double bookings |
| L-8 | **AI-agent friendly** — `AGENT.md`, clear folders, machine gates | quality held because the structure + DoD were explicit |
| L-9 | **Budget-bounded containers** — CPU/RAM limits + healthchecks | 2 vCPU / 6 GB budget; without limits → OOM (note: AI_CINEHAUS_Cinemasystem removed its own limits again in Rev. 47 by client order) |
| L-10 | **One language for code** — English from line one | German DB identifiers froze; two rename waves + alias map |

## B. Twenty optimization lessons (do these from day 1)

| # | Lesson | Source evidence |
|---|---|---|
| O-1 | Secrets in git | `.env` + dev `.env` tracked; `.gitignore` inline comments were ineffective |
| O-2 | Core/integration split | only added in Rev. 39, after breaking dev envs |
| O-3 | One language | German identifiers frozen; needed rename waves + alias map |
| O-4 | Migrations | one 1600-line guarded-ALTER file → numbered migrations |
| O-5 | DB layer | mysqli shim over PDO; missing methods broke indexing → native PDO only |
| O-6 | Routing consistency | a route implemented but absent from the enum → silent 404 |
| O-7 | Webroot | whole app dir exposed (includes/cli/sql/backups) → `public/` only |
| O-8 | CSP capability | 69 inline styles → CSP only with `unsafe-inline`; headers duplicated |
| O-9 | Tests & CI | only manual smoke + one python unit file; no CI → automate gates |
| O-10 | Commit discipline | generalized messages (`fixes`, `changes`) → conventional commits |
| O-11 | Token fidelity | hardcodes in admin, no light mode → tokens everywhere + lint |
| O-12 | AI performance | health-probe every page, per-request cache, brute-force RAG → cache + vector index |
| O-13 | Secret crypto | AES-CBC without MAC, keyless base64 fallback → AEAD, refuse without key |
| O-14 | Error format | three JSON error shapes → one `problem+json` |
| O-15 | Rate limits & pruning | AI concierge unlimited; log tables unbounded → throttle + prune cron |
| O-16 | Token in header | token in query string leaked to logs → `Authorization`/`X-API-Token` only |
| O-17 | Doc sprawl | flat/guidelines/arch/legacy overlapping → fixed structure + index |
| O-18 | Comment history | `Rev. NN` markers in almost every line → git + CHANGELOG |
| O-19 | Number ranges | `MAX()+1` racing → sequence table with `SELECT … FOR UPDATE` |
| O-20 | Default passwords | compose fallbacks (`:-cinehaus-dev`) → `${VAR:?}` + generated secrets |

## C. Where each lesson lives in this template

| Lesson | Blueprint |
|---|---|
| L-1/L-6/O-2 | `architecture/decoupling-core-integrations.md` |
| L-4/O-4/O-19 | `architecture/database-migrations.md` |
| L-5/O-1/O-13/O-16/O-20 | `security/secrets-and-crypto.md` |
| L-7/O-6 | `architecture/rbac-auth.md`, `workflows/02` |
| L-9/O-12/O-15 | `finops/infrastructure-cost-control.md` |
| O-7/O-8 | `language-stacks/stack-agnostic-core.md`, `security/security-headers.md` |
| O-9 | `testing/test-pyramid.md`, `cicd/pipeline-and-gates.md` |
| O-10/O-18 | `cicd/commit-conventions.md` |
| O-17 | `roles/quality-docs/senior-documentation-specialist.md` |
