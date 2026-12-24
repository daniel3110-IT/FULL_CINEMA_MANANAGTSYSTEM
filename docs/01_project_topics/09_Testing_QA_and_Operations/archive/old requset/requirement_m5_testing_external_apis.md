# Requirement M5 — Extended Test Suite & External Connectivity

> Status: NOT IMPLEMENTED · Roadmap Milestone 5 (16.12.2026, Phase 05) · Workstream 6

## Goal

1. **Automated integration/E2E coverage** beyond the curl-based suites: checkout chain,
>    archive routes, RBAC matrix — wired into CI where a stack is available.
2. **External cinema/movie metadata API integration**: enrich film data (metadata, poster
>    fallbacks, release dates) via an external API layer — build on the existing
>    `kino/tools/fetch_posters.php` (TMDB) client, do not duplicate it.

## Business rules (draft)

- External clients return `['ok'=>bool,'data'=>mixed,'error'=>string]`, never throw,
  guarded by `integration_guard('<name>')`, flag default OFF (pattern: `includes/integrations.php`).
- API keys only via `.env`/admin-encrypted store; no keys in code or repo.
- Rate-limit + cache metadata responses (TTL), degrade gracefully when the API is down
  (placeholder posters, no fatal errors — see Rev. 22 RSS fallback precedent).
- External data is editorial input treated as untrusted: validate + escape on render; no blind HTML.
- Tests: PHP unit/harness tests (existing `tests/*.php` pattern), curl E2E suites in
  `dev_and_test/tests/`, CI job extended (`PYTHONPATH`, py_compile, unittest, code_audit).
- Docker-host-only suites clearly marked SKIP when stack unavailable (never fail silently).

## Acceptance criteria

- New E2E suites run green on the dev stack (smoke 33/33 curl-only baseline intact; DB suite 47/49 unchanged deviations).
- Metadata client tolerates timeouts/429 (unit test with mock server, stdlib only).
- `code_audit.py` exit 0; CI green; no new dependencies.

## Roles & FinOps

- Lead: `engineering/senior-devops-engineer.md` · Support: `quality-docs/research-specialist.md` (API selection)
- Tier: Low + Mid · High-End: **No** · Cost ceiling: ≈ $0.3–1.5 (FINOPS report §5)
