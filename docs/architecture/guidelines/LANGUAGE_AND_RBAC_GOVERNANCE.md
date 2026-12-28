# LANGUAGE_AND_RBAC_GOVERNANCE.md — Language and RBAC governance (Rev. 43, extended Rev. 54)

> **Status:** implemented · **Source of truth for:** AGENT.md §9 · 20.12.2026
> Related: [`../../AGENT.md`](../../../AGENT.md) §9 · [`CODING_GUIDELINES.md`](CODING_GUIDELINES.md) §1

## 1. Mandatory rules

| # | Rule | Scope |
|---|---|---|
| 1 | **Codebase English Mandate:** all code, comments, DB schemas, API contracts, folder names, commits, and technical docs must be exclusively English. | entire repository |
| 2 | **Bilingual Content Exception:** Knowledge Base articles and News must exist as synchronized DE/EN pairs. | `WikiArtikel`, `News` |
| 3 | **Public vs Admin Locale:** public pages follow the active locale (de/en); the admin and management portal stays German. | all routes |
| 4 | **RBAC Membership Visibility:** staff (`mgmt`/`mitarbeiter`) must NEVER see membership offers or "Become a Member" CTAs. Non-member users see them; active members see benefits but no CTA. | account, deals, membership UI |

## 2. Rule 1 — English mandate (frozen exceptions)

| Exception | Reason |
|---|---|
| DB table and column names (German) | backward compatibility (`Reservierung`, `Auffuehrung`, ...) |
| Existing German function names | legacy code |
| Quoted UI labels | German default locale content |
| CSS classes `.sitzplan`, `.sitz`, `.sitz-belegt`, `.sitz-gewaehlt` | `seats.js` compatibility |
| German route alias map in `app/index.php` | old bookmarks keep working |

New identifiers, new classes and new comments must be English and ASCII.

## 3. Rule 2 — bilingual content pairs

- `WikiArtikel` has `Titel`/`TitelEN`, `Inhalt`/`InhaltEN`, `Sprache`.
- `News` has `TitelDE`/`TextDE`, `TitelEN`/`TextEN` (EN optional, DE fallback).
- On update: keep both languages in sync; missing EN falls back to DE.

## 4. Rule 3 — public vs admin locale

- Public pages use the `__t('Deutsch', 'English')` wrapper; language switch `?sprache=de|en` (session/cookie).
- Admin and management pages stay German by design.

## 5. Rule 4 — RBAC membership visibility (implementation)

- `ist_personal()` returns true for `mgmt` and `mitarbeiter`.
- Staff never see membership offers or "Become a Member" CTAs (server-side condition, not CSS only).
- Non-members see offers plus CTA.
- Active members see benefits without CTA.

## 6. Enforcement

- Review checklist item in AGENT.md §9.
- Gate: `python3 dev_and_test/tools_dev/code_audit.py` (secrets and style) plus manual review.
