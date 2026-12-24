# requirement_rev21.md — Client order Rev. 21: Events, archive view, big statistics, news + RSS, trailer button

> Created: December 2026 (client order, direct feedback after Rev. 20).
> Format per requirement: description · business rules · research/special solutions ·
> implementation (files) · acceptance criteria.
> Cross-references: `requirement_client.md` (A3 halls, A4 posters/trailers), `current_state.md` chapters 3g/3h.

---

## R1 — One-off special screenings ("events") with film link — effort: M

**Requirement:** There are **one-off special screenings** such as *community screening*
or *premiere*. These can take place in **large halls, small halls and the luxury lounges**.
Each special is **linked to the respective film**.

**Business rules:**
- New special category `event` (next to `special`/`deal`) in `Special.Kategorie`
- New column `Special.ID_Film` (nullable FK → `Film`, `ON DELETE SET NULL`) —
  direct film link of the event
- Events run like other specials through the cinema program (`Auffuehrung.ID_Special`);
  this way counters, filters and the existing **lounge booking lock**
  (lounge only with special reference) work unchanged — events are thus also bookable in **Gold/Platinum**
- Public presentation: section "One-off events" on the specials page
  with film link (→ film detail page)

**Implementation (files):**
| File | Change |
|---|---|
| `kino/sql/cinehausdb.sql` | `Special`: category enum += `event`, column `ID_Film` + FK (guarded ALTERs); seeds: 3 events (community screening → small hall, premiere event → IMAX, lounge gala → Gold) + screenings 25–27 |
| `kino/includes/specials.php` | category whitelist += `event`; helper delivers `ID_Film` + film title (JOIN Film) |
| `kino/pages/admin_specials.php` | category selection += event; film selection in the form; list shows linked film |
| `kino/pages/specials.php` | new section "One-off special screenings (events)" with film links |
| `kino/pages/admin_schedule.php` | special dropdown labels categories correctly (special/deal/**event**) |

**Acceptance criteria:**
- [ ] Admin can create/edit event specials with film assignment
- [ ] Event screening creatable in any hall (also lounge); lounge booking only with event
- [ ] Specials page shows events with film link
- [ ] Legacy DBs migrate idempotently (guarded ALTERs)

---

## R2 — Make film archiving visible (active/archive view) — effort: S

**Requirement:** The archiving function is visually missing — archived films must
have a dedicated view (basis: A7 `Film.Aktiv` soft delete already exists).

**Business rules:**
- `admin_films.php` gets toggle **"Active films" / "Archive"** (`?ansicht=archiv`)
- Archive view shows all `Aktiv = 0` films with "Reactivate" button (existing
  active toggle) + note about `archiveposter/` (Rev. 14)
- No data model change (soft delete as in A7)

**Implementation:** `kino/pages/admin_films.php` (view toggle + filtered query + notes).

**Acceptance criteria:**
- [ ] Administration → films: toggle "Active" / "Archive"
- [ ] Archive shows only inactive films, reactivate per click
- [ ] Delete protection (referencing screenings) remains effective

---

## R3 — Statistics: dynamic, bigger, bar-heavy — effort: M

**Requirement:** The evaluations shall be **dynamic** (live DB), **displayed bigger**
and executed so that the **values/bars are clearly recognizable**.

**Business rules (special solutions, project rule "no external CDNs/libs"):**
- All inline SVG diagrams **responsively scaled** (`viewBox` + `width:100%`) with
  **larger dimensions/fonts** (bar height 20→28 px, row height 34→46, fonts 13→16)
- **Hover titles (`<title>`) on EVERY bar** (previously only the revenue trend) →
  dynamic tooltips without JS library
- Diagram grid wider: cards `minmax(340px → 430px)`
- Remaining server-side rendered ("dynamic" = live from the DB per page load)

**Implementation:** `kino/pages/admin_statistics.php` (`stat_svg_balken()`,
`stat_svg_verlauf()`, grid dimensions).

**Acceptance criteria:**
- [ ] Diagrams occupy more area, bars/values clearly legible
- [ ] Every bar shows value + context on hover
- [ ] No external libraries/CDNs (project rule kept)

---

## R4 — News page: 6 articles + active RSS news integrated — effort: M

**Requirement:** The news page is empty. There shall be **6 articles based on real
cinema news** and additionally **active RSS news** displayed there
(integrate a known RSS news feed).

**Research (feeds, live-checked via curl, Dec 2026):**
| Feed | Result |
|---|---|
| `https://www.tagesschau.de/xml/rss2/` | ✅ HTTP 200 (with redirect following), valid RSS 2.0 — **default feed** |
| `https://www.filmstarts.de/nachrichten--3.xml` | ❌ HTTP 404 |
| `moviesjournal.de/feed/`, `filmschnitt.de/feed/`, `filmreport.de/feed/` | ❌ unreachable |

→ Since no specialized cinema RSS was reachable, the feed is **admin-configurable**
(`Konfiguration.news_rss_url`), default = tagesschau (known, stable news feed).

**Business rules:**
- **6-article seed:** `cli/seed_news.php` generates 6 realistic house cinema articles
  (premiere, program, special, house) + 1 expired demo (ID 6001–6007, idempotent).
  **Operational step:** `php kino/cli/seed_news.php`
- **RSS:** new helper `includes/rss.php` — fetches `news_rss_url` (file cache 60 min
  in `kino/cache/rss_news.json`, graceful on failure), parses RSS 2.0 + Atom,
  max. 6 items; display on `news.php` as section "Latest news from the
  web" (links `target="_blank" rel="noopener"`; no content scrapes)
- **CMS:** `admin_news.php` gets RSS configuration (URL + active) — mgmt only
- GDPR: fetch **server-side without user context** (no IP forwarding by the
  visitor; cache reduces the load on the feed provider)

**Implementation (files):**
| File | Change |
|---|---|
| `kino/includes/rss.php` | **new:** `rss_news_holen()` (cache + parser + fallback) |
| `kino/pages/news.php` | RSS section "Latest news from the web" |
| `kino/pages/admin_news.php` | RSS configuration (URL + active, keys in `Konfiguration`) |
| `kino/sql/cinehausdb.sql` | config keys `news_rss_url` (default tagesschau) + `news_rss_aktiv` |
| `kino/cli/seed_news.php` | unchanged (6 articles + demo) — operational step documented |

**Acceptance criteria:**
- [ ] After `seed_news.php`: 6 active articles visible (list + detail)
- [ ] RSS section shows up to 6 fresh items with link + date
- [ ] Feed outage → section cleanly omitted (no error)
- [ ] Admin can change feed URL + activity

---

## R5 — Trailer button under the description (embedded YouTube video) — effort: S

**Requirement:** For films the trailers are not displayed. Under the
description a **button** shall appear that plays an **embedded YouTube video**
– based on the stored YouTube links (`Film.Trailer` DE,
`Film.TrailerEnUrl` EN).

**Research (trailer IDs, live-verified via YouTube oEmbed, Dec 2026):**
| Film | DE | EN | Source |
|---|---|---|---|
| 7 Alien: Romulus | `58UIDGaVZzs` | `2W4E6N_Ci0M` | Rotten Tomatoes Trailers / Official Trailer |
| 10 Avatar: Fire and Ash | `2JZXCoR3bPc` | `7p_CJxjzH88` | KinoCheck (DE) / 20th Century Studios (EN) |
| 8 Deadpool & Wolverine | `73_1biulkYk` | (empty → one button) | **Marvel Entertainment** — Piped search API + oEmbed verified |
| 9 Inside Out 2 | `LEjhY15eCx0` | (empty → one button) | **Pixar** (verified channel) — Piped search API + oEmbed verified |

**Special solution:** The YouTube search was throttled in the working environment; only
**verified** IDs were set (oEmbed or Piped API + oEmbed, no guessed/dead
embeds). For films 8/9 the official trailer (EN audio) was set in the DE field —
the EN field button is thus omitted (deliberate, no double buttons). Further trailers
can be maintained by the admin at any time in Administration → Films.

**Business rules:**
- Button **directly under the description** in the info block (in addition to the existing
  trailer section); click → embed YouTube iFrame (autoplay) in the player area
  (click-to-load remains mandatory → GDPR dual mode, Rev. 11.1/chapter 8)
- JS listener bound document-wide (inline button + section button identical)

**Implementation (files):** `kino/pages/film.php` (inline button + JS), `kino/sql/cinehausdb.sql`
(trailer UPDATEs for films 7/10, idempotent only if field empty).

**Acceptance criteria:**
- [ ] Films 7/10 show trailer buttons (DE/EN) under the description
- [ ] Click loads the YouTube iFrame only after approval (no pre-transfer)
- [ ] Films without trailer URL show no button (no broken embed)

---

## Operational commands (one-time on the target system)

```bash
sudo mariadb -u root < kino/sql/cinehausdb.sql     # migration R1/R4/R5 (idempotent)
php kino/cli/seed_news.php                     # R4: 6 news articles + demo
php kino/tools/generate_halls.php              # optional: hall plans from DB (Rev. 20)
bash tests/smoke.sh http://localhost/RecodeKI_WebsieteKino/kino
```

## Acceptance checklist (client)

- [ ] R1: event specials creatable in administration; premiere/community/lounge events visible in the program
- [ ] R2: archive view in Administration → Films
- [ ] R3: statistics bigger + hover values on all bars
- [ ] R4: news page with 6 articles + RSS section
- [ ] R5: trailer buttons under description (films 7/10; 8/9 after maintenance)