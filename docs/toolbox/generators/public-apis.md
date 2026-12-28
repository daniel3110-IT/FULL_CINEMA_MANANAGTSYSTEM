# Public API Discovery — Public APIs Dev

> **Tool:** https://publicapis.dev/ · **Sign-up:** none
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

A curated directory of free public APIs across ~50 categories (entertainment, food
& drink, weather, maps, authentication, finance, …). Each entry lists auth
requirements, HTTPS support and CORS status.

| Property | Value |
|---|---|
| Content | thousands of public API entries with metadata |
| Filters | category, auth type, HTTPS, CORS |
| Sign-up | none (directory site) |
| Cost | free |

## 2. Relevant categories for CINEHAUS

| Category | Example use |
|---|---|
| Entertainment | movie metadata enrichment ideas (Dev/Test experiments only) |
| Food & Drink | gastronomy data references |
| Weather | event-planning demo features |
| Maps / Geocoding | location demos (cinema directions) |
| Authentication | SSO/OAuth research references |

## 3. Workflow

1. Open https://publicapis.dev/ and filter by category.
2. Check: **no API key** or free tier, **HTTPS**, **CORS** if browser-side.
3. Evaluate against CINEHAUS integration rules before use.

## 4. Integration rules (hard)

Any external API that enters CINEHAUS code must respect the architectural
integration contract:

| Rule | Source |
|---|---|
| All external clients return `['ok'=>bool,'data'=>mixed,'error'=>string]` and never throw | AGENT.md §6 rule 4 |
| Guard with `integration_guard('<name>')`; OFF = no network call at all | AGENT.md §6, `docs/02-architecture/` |
| Integration flags resolve `dev_and_test/docker_containers/integrations.json` → env → OFF | AGENT.md §4 |
| New external service = escalation decision (client requirement) | AGENT.md §10 |
| Dev/Test only — no AI session may reach production APIs | AGENTS.md §2e |
| No new dependency for a single call | CODING_GUIDELINES.md §7 |

**Recommended integration shape:** new client in `app/includes/<name>_client.php`
following the never-throw contract + simulator if needed for Dev/Test
(`dev_and_test/simulations/`).

## 5. Usage notes

- Treat the directory as research input only — no API is integrated by default.
- Never paste API keys from directory examples into docs; keys live in `.env` only.
- Document the chosen API in `02-architecture/integration-architecture.md`.

## 6. Integration points

| Reference doc | Link target |
|---|---|
| Generator hub | [`generators.md`](README.md) |
| Asset pipeline overview | [`asset-pipeline-overview.md`](../pipelines/README.md) |
