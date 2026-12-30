# FinOps Ledger — Rev. 63 Wave (Template + Entries)

> Adapted from `00_AI_PROJECT_TEMPLATES/finops/` (ledger pattern) · dated **2026-12-20**.
> All values are **estimates**, not guarantees. No frontier-tier spend approved or planned.

## 1. Wave ledger (S6–S13)

| Slice | Activity | Tier | Model | Est. input tok | Est. output tok | Est. USD | Status |
|---|---|---|---|---:|---:|---:|---|
| PLAN | Discovery pre-analysis (≤ 10 `.md`), ERD/API/UI design, docs plan | Medium | `qwen/qwen3.6-plus` | ~180k | ~12k | ≈ $0.08 | done |
| S6 | Schema block (Benutzer ALTERs + MitgliedPraeferenz) | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~10k | ~2k | < $0.01 | done (code) |
| S7 | Loyalty tables + `member_center.php` + tier seeds | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~12k | ~3k | < $0.01 | done (code) |
| S8 | Merkliste/Sitzpraeferenz tables + helpers + seeds | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~10k | ~2k | < $0.01 | done (code) |
| S9 | GruppenBuchung tables + group seeds | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~10k | ~3k | < $0.01 | done (code) |
| S10 | FilmJournal table + stats helper + journal seeds | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~10k | ~2k | < $0.01 | done (code) |
| S11 | `seed_members_expanded.php` (150 members) + chain | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~18k | ~6k | ≈ $0.01 | done (code) |
| S12 | `seed_movies_2026.php` (22 movies + showtimes) | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~14k | ~5k | ≈ $0.01 | done (code) |
| S13 | `seed_archive_collections.php` (30 films + 8 collections) | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~14k | ~5k | ≈ $0.01 | done (code) |
| Docs | `_New_Topics` · `Open_New_Topics` · `IMPLEMENTATION_STATUS` · roadmap · README · credentials | Cheap | `deepseek/deepseek-v4.1-flash-1214` | ~25k | ~9k | ≈ $0.01 | done |
| Review | Verification triage (when gates fail) | Medium | `qwen/qwen3.6-plus` | ≤ 40k | ≤ 4k | ≤ $0.02 | open |
| **Frontier** | — | — | — | **0** | **0** | **$0.00** | **forbidden** |

**Wave total (estimate):** ≈ USD 0.15–0.25 (input+output at repealable Dec-2026 prices).
**Distribution check:** cheap ≈ 85–90 % of tokens · medium ≈ 10–12 % · frontier 0 %.

## 2. Budget caps & guard rails

| Rule | Value |
|---|---|
| Frontier cap | 0 USD unless written human Yes (`AGENTS.md` §2c) |
| Per-slice soft ceiling | ≤ 30k input tokens for code slices; hit → split or route cheaper |
| Context budget | Feature slice ≤ 20k tokens input (`TEMPLATE_INDEX.md` §2) |
| Escalation | Stop + options/cost table + wait (never auto-select) |

## 3. Ledger template (copy per future wave)

```
| Slice | Activity | Tier | Model | Est. input tok | Est. output tok | Est. USD | Status |
|---|---|---|---|---|---:|---:|---:|---|
| PLAN  | ... | Medium | qwen/qwen3.6-plus | | | | |
| S<n>  | ... | Cheap  | deepseek/deepseek-v4.1-flash-1214 | | | | |
| Review| ... | Medium | qwen/qwen3.6-plus | | | | |
```

## 4. Notes

- Prices re-verify before reliance: `README.md` *AI-assisted development* table (Rev. 52 basis).
- Estimates exclude retries caused by failed gates; record re-runs in the ACT progress log.
- No paid APIs, packages or infrastructure were added by this wave.
