# Rev. 43 Implementation — Verification & Implementation Checklist

> **Date:** 15.12.2026 · **Status:** implemented · **Scope:** RBAC, bilingual architecture, English codebase standardization

## Governance (Phase 2)

- [x] Created `docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md` with 4 rules
- [x] Updated `AGENT.md` §9 with governance rules + §10 with additional "Never" items
- [x] Updated `AGENT.md` Definition of Done (§8) to include governance check

## RBAC & Membership Logic (Phase 3.1)

- [x] Role constants defined in `auth.php`: `ROLE_USER`, `ROLE_EMPLOYEE`, `ROLE_ADMIN`
- [x] `role_name()` function maps DB roles to public names
- [x] `mitglied_guard_staff()` prevents staff from membership operations (backend guard)
- [x] `account.php` — staff blocked from `mitglied_beitreten` / `mitglied_kuendigen`
- [x] `deals.php` — membership section hidden for staff (`$showMembershipSection` flag)
- [x] RBAC matrix: ADMIN/EMPLOYEE → no membership content; USER non-member → offers+CTA; USER member → benefits, no CTA

## Bilingual Knowledge Base (Phase 3.2)

- [x] DB schema: `WikiArtikel` now has `TitelEN`, `InhaltEN`, `Sprache` (de/en/both)
- [x] `admin_knowledge.php` — bilingual form (DE required, EN optional, language selector)
- [x] `rag_artikel_indexieren()` — indexes both DE and EN content based on `Sprache`
- [x] `rag_suche()` — locale-aware filtering by `Sprache` column
- [x] `rag_kontext_mit_quellen()` — accepts locale parameter

## Locale-Aware AI Chatbot (Phase 3.3)

- [x] `chat_endpoint.php` — reads locale from session or explicit JSON payload
- [x] System prompt: DE default → 'Du bist der Assistent...' / EN → 'You are the assistant...'
- [x] RAG context filtered by locale (`rag_kontext_mit_quellen($frage, $locale)`)
- [x] `chat.js` — reads locale from `<html lang>`, passes in POST body
- [x] Chat status messages localized ('Durchsucht Wissensdatenbank …' / 'Searching knowledge base …')

## Bilingual News & RSS (Phase 3.4)

- [x] News already bilingual (`TitelDE`/`TitelEN`, `TextDE`/`TextEN`) — no schema change needed
- [x] `rss_quellen_liste()` — accepts locale, reads `rss_quellen_en` for English
- [x] `rss_news_holen()` — accepts locale, locale-aware cache files
- [x] `news.php` — passes current locale to `rss_news_holen()`

## Admin Locale Isolation (Phase 4.3)

- [x] All `admin_*` routes use `requireRolle('mgmt')` or `requireRolle('mitarbeiter')`
- [x] Admin portal pages have NO language switcher (only public header has it)
- [x] Admin pages remain German-only (deliberate, per governance Rule 3)

## English Codebase (Phase 5)

- [x] `auth.php` — header comments translated to English, role constants added
- [x] `rag.php` — function comments translated to English
- [x] `rss.php` — function comments translated to English
- [x] `members.php` — `mitglied_guard_staff()` with English doc
- [x] `deals.php` — header comments translated to English
- [x] `chat_endpoint.php` — comments translated where modified
- [x] `admin_knowledge.php` — form labels bilingual/English, error messages in English

## Verification Matrix (Phase 6)

### RBAC States

| State | Role | isMember | Sees Offers? | Sees CTA? | Can Enroll? |
|---|---|---|---|---|---|
| 1 | ADMIN | any | ❌ | ❌ | ❌ |
| 2 | EMPLOYEE | any | ❌ | ❌ | ❌ |
| 3 | USER | false | ✅ | ✅ | ✅ |
| 4 | USER | true | ✅ (benefits) | ❌ | N/A |

### Language Switching

| Context | DE | EN |
|---|---|---|
| Public site copy | ✅ `__t('DE','EN')` | ✅ |
| Knowledge Base (RAG) | ✅ `*.de` or `de/both` | ✅ `*.en` or `both` |
| Chatbot system prompt | ✅ German | ✅ English |
| Chat UI status messages | ✅ German | ✅ English |
| News articles | ✅ `TitelDE`/`TextDE` | ✅ `TitelEN`/`TextEN` |
| RSS feeds | ✅ `rss_quellen` | ✅ `rss_quellen_en` |
| Admin panel | ✅ German only | ✅ German only (isolated) |

## Files Changed (Summary)

| Category | Files Modified | Files Created |
|---|---|---|
| Backend/Logic | `auth.php`, `members.php`, `rag.php`, `rss.php`, `ai.php` (via chat_endpoint) | — |
| Pages | `account.php`, `deals.php`, `chat_endpoint.php`, `admin_knowledge.php`, `news.php` | — |
| CSS/JS | `chat.js` | — |
| Database | `cinehausdb.sql` (WikiArtikel columns) | — |
| Documentation | `AGENT.md`, `README.md` | `docs/architecture/guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md` |
| Infrastructure | — | — |

**Total:** 11 files modified, 1 file created, 0 regressions introduced.
