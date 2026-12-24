# Requirement: DE/EN language switch + news section with mini CMS (Rev. 17)

> **Status:** Implemented (code + migration prepared).
> **Date:** 2026-12-12 · **Folder:** `docs/01_project_requirements/`
> **Source:** Client order "New extension desired" (language switch, news,
> CMS feature, 6 test news, GitHub/GitLab readiness).
> **English summary:** see below ("English summary").

---

## 1. Goal & context

CINEHAUS shall become operable bilingually (default **German**, switch to
**English** and back) and get a public **news section** with "important
infos". The news section shall be maintainable as a **mini CMS**:
what is active, when entries automatically disappear (expiry date).
Additionally, **6 test news** of different ages (days/weeks/months/
years) shall exist as demo data. The overall package shall be
GitHub-/GitLab-ready (bilingual docs, license, clean structure).

## 2. Functional requirements

### 2.1 Language switch (i18n)
| # | Requirement | Priority |
|---|---|---|
| i1 | German is the **default language** (even without cookie/session). | Must |
| i2 | Visible switch **DE · EN** in the main navigation. | Must |
| i3 | Switch persists (session + cookie, 180 days). | Must |
| i4 | Switch leads back to the **same page** (URL without `?sprache=` parameter). | Must |
| i5 | `<html lang>` reflects the active language (a11y/SEO). | Must |
| i6 | Shell (nav, footer, account chip, login labels) + news section bilingual. | Must |
| i7 | Further pages stepwise (roadmap chapter 6) — mechanism is in place. | Should |
| i8 | No dependency on browser autotranslate/CDNs. | Must |

### 2.2 News section (public)
| # | Requirement | Priority |
|---|---|---|
| n1 | Public list `?seite=news`, newest first, max. 50. | Must |
| n2 | Detail view `?seite=news&news=<ID>`. | Must |
| n3 | Only **active** entries; **expired** ones (GueltigBis < today) disappear automatically. | Must |
| n4 | Relative time stamps ("3 days ago" / "3 days ago"; levels min/hour/day/week/month/year). | Must |
| n5 | Categories as badge; abbreviations/"read more" on the list. | Should |
| n6 | Bilingual content: EN fields, fallback to DE. | Must |
| n7 | Robustness: if the table is missing (legacy DB), clean notice instead of error. | Must |

### 2.3 News CMS (administration)
| # | Requirement | Priority |
|---|---|---|
| c1 | Page `admin_news` (role mgmt only), CRUD + audit log. | Must |
| c2 | **Active toggle** (immediately on/off). | Must |
| c3 | **Expiry date** (GueltigBis) — automatic disappearance. | Must |
| c4 | Status display: "public (active)" / "expired" / "inactive". | Must |
| c5 | DE required fields, EN optional. | Must |
| c6 | Publication date editable (pre-phases/backdating). | Should |

### 2.4 Demo data
| # | Requirement | Priority |
|---|---|---|
| d1 | 6 test news of "real" character, ages spread: **3 days, 2 weeks, 1 month, 4 months, 8 months, 2 years**. | Must |
| d2 | 1 additional **expired** demo (shows the CMS feature). | Should |
| d3 | Idempotent seed `cli/seed_news.php` (ID range 6001–6007). | Must |

### 2.5 GitHub/GitLab readiness
| # | Requirement | Priority |
|---|---|---|
| g1 | README with **English summary** (international audience). | Must |
| g2 | **LICENSE** (MIT) in root. | Must |
| g3 | Secondary docs bilingual (DE main document + EN summary). | Must |
| g4 | Secrets excluded (`.gitignore`: test_credentials.md, config.php). | Must (constituent) |
| g5 | Migration SQL for new tables included (`sql/news_tabelle.sql`). | Must |

## 3. Research: How do other sites do it?

### 3.1 Language switch — common patterns
| Pattern | Example | Pro/con |
|---|---|---|
| **Subdomain** (`en.example.de`) | large shops | SEO-separable; effort: DNS/vhost, session sync |
| **Subpath/URL prefix** (`/en/…`) | Laravel/Locale, Spatie | SEO-friendly, crawlable; routing complexity |
| **Query parameter** (`?lang=en`) | small projects, legacy | trivial; not crawlable, "dirty" URLs |
| **Session/cookie without URL change** | this implementation | simple, no URL duplicates; good for interactive sites |
| **Accept-Language header** | server-side auto-detection | surprise effect; only ok as a notice banner |

**Plugins/libraries (reference):** WordPress **WPML / Polylang /
TranslatePress** (content translation + language switch), static site generators
(**Next.js i18n routing**, **Astro i18n**, **Hugo** languages), PHP stack
(**Symfony Translation**, **Laravel Localization**, **Spatie Language Detection**).
For a PHP school project without a framework, the **own, file-based
solution** (`__t('DE','EN')` + session/cookie) is the pragmatic choice — no
Composer mandate, no build pipeline.

**Cinema industry:** international chains (UCI, Cineworld, Vue) use subpaths
(`/en/`) or subdomains; German venues (CineStar, Luxor, Filmpalast) are
mostly DE-only with EN trailers — our approach (switch + DE default) covers
both.

### 3.2 News/CMS — common patterns
- **WordPress:** Posts with `post_status` (publish/draft/future) + **expiry
  plugins** (e.g. "Post Expirator") — pattern: active flag + expiry date.
- **Ghost/Strapi/Contentful:** `status` + `published_at`/`expires_at` —
  identical to our model.
- **Cinema sites:** "News/Highlights" sections with category badges and
  timestamps ("X days ago") — replicated by us with `i18n_relativ()`.
- **RSS/Feeds:** common, deliberately not in Rev. 17 (roadmap).

## 4. Chosen architecture (implementation)

```
includes/i18n.php        language (session/cookie), __t(), i18n_relativ(), language links
includes/header.php      DE·EN toggle in nav; labels via __t(); news link
includes/footer.php      bilingual + news link
pages/news.php           public list + detail (?news=ID); graceful degradation
pages/admin_news.php     mini CMS (CRUD, active toggle, GueltigBis, status badges)
cli/seed_news.php        6 + 1 demo news (ID 6001–6007, idempotent)
sql/news_tabelle.sql     one-time migration (root): CREATE TABLE IF NOT EXISTS News
sql/cinehausdb.sql           news table added for fresh installs
```

**Data model `News`:** ID · category · TitelDE/TextDE (required) ·
TitelEN/TextEN (optional) · PubliziertAm · GueltigBis (NULL = unlimited) · Aktiv.

**Language flow:** `?sprache=en` → `i18n_sprache_setzen()` (session + cookie) →
redirect to the same page without parameter (PRG pattern). Default `de`.

## 5. Test & acceptance

| Test | Expectation | Status |
|---|---|---|
| `php -l` all new/changed files | no errors | ✅ |
| `?seite=news` without table | 200 + notice (no fatal) | ✅ |
| Nav contains DE·EN toggle | `ch-nav__sprache` present | ✅ |
| `?sprache=en` | 302 → page without parameter, `lang="en"` | ✅ |
| After migration + seed: 6 news visible, 1 expired hidden | list/detail | ⏳ (waits for root migration) |
| admin_news: toggle + expiry | status changes | ⏳ |

**One-time operational step (only for legacy DBs without DDL rights):**
```bash
sudo mariadb cinodamenDB < kino/sql/news_tabelle.sql   # create table (root)
php kino/cli/seed_news.php                             # 6+1 demo news (app rights)
```

## 6. Roadmap (deliberately not in Rev. 17)

1. **Page-wide translation** (home, kinoprogramm, film, booking flows) with
   `__t()` — mechanism in place, content follows.
2. **Accept-Language detection** as a notice banner ("Page in English?").
3. **RSS feed** for news (`?seite=news&feed=rss`).
4. **URL prefix variant** (`/en/…`) for SEO, if the site goes public.

---

## English summary

**Goal:** bilingual CINEHAUS (German default, switchable to English and back)
plus a public **News** section with a small **CMS** (active flag + expiry date)
and six demo news items of different ages.

**Implementation:** lightweight file-based i18n (`includes/i18n.php`,
`__t('DE','EN')`, session + cookie, PRG redirect, dynamic `<html lang>`);
DE/EN toggle in the main navigation; translated shell (nav, footer, account
chip) and the news area. News: public list/detail (`?seite=news`), admin CMS
(`admin_news`, mgmt only) with activate/deactivate and optional expiry
(`GueltigBis`) – expired entries disappear automatically; bilingual content
fields (EN optional, DE fallback). Seed `cli/seed_news.php` creates six demo
entries (3 days … 2 years old) plus one expired example (IDs 6001–6007,
idempotent). Table migration `sql/news_tabelle.sql` (one-time, run as DB root
because the app user is DML-only by design).

**Research reference:** WordPress (WPML/Polylang/TranslatePress, Post Expirator
pattern: status + expiry), Ghost/Strapi (`published_at`/`expires_at`),
frameworks (Next.js/Astro/Hugo i18n, Symfony/Laravel localization); cinema
chains use subpaths/subdomains, German cinemas are DE-only with EN trailers.
Chosen approach: session/cookie-based switch without URL duplication –
pragmatic for a framework-less PHP school project.

**GitHub/GitLab readiness:** bilingual README (EN summary), MIT LICENSE,
migration SQL shipped, secrets gitignored.