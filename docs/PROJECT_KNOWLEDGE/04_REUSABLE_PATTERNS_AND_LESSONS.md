# 04 — Reusable Patterns & Lessons

- **Guarded schema pattern:** `CREATE TABLE IF NOT EXISTS` + `information_schema` PREPARE blocks for ALTERs (enum MODIFY only with the extended value list — otherwise re-import breaks once new enum rows exist).
- **Never-throw clients:** `{ok,data,error}` everywhere; read helpers degrade to `[]` when tables are missing (older DB → core stays usable).
- **Server-side truth:** recompute prices/slots/totals on the backend; controllers match posted slot keys against server-recomputed slots (`gastro_time_slots_for`, `bar_lounge_slots`).
- **RBAC-RAG:** retrieval filters by the caller's role at query time — never filter only in the UI.
- **Decoupling:** hide optional widgets when flags are OFF; no probes on core pages.
- **Pitfalls (Rev. 84):** route enum cases + titles must exist for every `seiten_recht_map()` key (admin_* routes 404 without `Seite::tryFrom`); static tests pin token values — update fixtures deliberately when a design decision supersedes them; a 607-line governance file had to be split before appending (§2d); `admin_pos.php` (386 ln) needs a split before any extension.
