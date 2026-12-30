# Requirement Rev. 28 — Local images, compression/performance, code standard & EN adaptation

> **Status:** In implementation (Rev. 28, December 2026)
> **Languages:** English (main body) + English summary (convention 7).

---

## 1. Research: sourcing images & storing them locally

### 1.1 Source options (including license situations)
| Source | License/condition | Suitability here |
|---|---|---|
| **Own generation (SVG/code)** | own works, no third-party rights | ✅ BEST — project convention "icons/graphics generated in code", file sizes tiny (vector) |
| Wikimedia Commons | individually CC-BY/CC-BY-SA/PD — attribution required per image | ⚠️ only with maintenance effort (proof per file) |
| Pexels/Unsplash license(s) | royalty-free, no attribution required, but: no proof obligation — deletion of metadata; resale restrictions | ✅ okay for photos (website decoration), path registry mandatory |
| Free AI image generators (free)/local (Stable Diffusion etc.) | license models vary strongly (partly commercial use prohibited/watermarks); check geolocation/personality rights | ⚠️ only with documented case-by-case review; NOT as the core path |
| TMDB posters (existing) | existing terms of service (user-related limited, footer attribution) | already implemented (Rev. 12) |

**Decision (for this project):** the core path is **local generation** via a
new CLI tool (`cli/generate_content_images.php` or under `tools/`) that creates consistent
SVG illustrations in the project design language and stores them LOCALLY in
`kino/assets/img/content/` (idempotent, versionable, no third-party rights).
The research results on stock/AI remain as a documentation path
(whoever wants photorealism uses licensed sources and documents them in the registry).

### 1.2 Storage convention
- Folder: `kino/assets/img/content/<topic>-<motif>.svg` (lowercase with hyphens).
- Every generated file starts with a comment block (generator + date + license note "own work").
- References exclusively relative (`assets/img/content/…`), with `loading="lazy"` + width/height (CLS avoidance).

## 2. Research: compression, memory, loading & performance

Measures (state of the art, without external PHP libraries):
1. **Prefer vector:** SVG for decoration/illustrations (~90 % smaller than PNG when scaling).
2. **Raster optimization tool** as CLI (`cli/optimize_images.php`): scans all
   JPG/PNG under `assets/`, reports size/format; if host tools are available
   (`cwebp`, `jpegoptim`, `optipng`), generates `.webp` sidecars (respectively downsizes
   originals with backup `.orig`). Missing tool → clear report instead of silent failure.
3. **WebP/AVIF usage:** WebP sidecars are preferentially delivered at the next build
   (page change follows the manifest); AVIF optional (two generations smaller, older support).
4. **Lazy loading + fixed dimensions:** all content images with `loading="lazy"` and
   `width/height` (existing poster pattern is continued).
5. **Apache caching/compression:** `docker/apache-vhost.conf` gets
   `mod_deflate` (text/JS/CSS/SVG) and `ExpiresHeaders` for `/assets/` (cache 30 days,
   immutable for content-hash-capable paths as follow-up).
6. **Fonts/icons:** stays local (already convention); sprite unchanged.

## 3. Code standard & international (EN) adaptation

- **Structure audit:** new includes follow one-module-one-responsibility (`members.php`,
  `season.php`, …); pages stay thin (logic in includes/); naming conventions
  (German for domain, prefix consistency `mitglied_*`) kept — deviations
  are documented in this chapter instead of being renamed wholesale (risk/review effort).
- **Close EN gaps:** all user-facing strings of the last revisions
  (membership program, account card, deals member section, premieres section, banner)
  are consistently equipped with `__t('Deutsch','English')` (DE stays default,
  language switch with flags exists since Rev. 24). Admin interfaces
  deliberately remain German (internal area, convention).
- **API:** no change required (images/compression are pure asset topics);
  an optional media registry would be scope overrun — decision documented.

## 4. Acceptance criteria
1. `php -l` clean; generators idempotent (second run produces identical files).
2. New images live exclusively locally under `assets/img/content/` and are
   embedded with lazy + dimensions (footer/home/bar/membership places).
3. `optimize_images.php` delivers a report (+ WebP sidecars if host tools exist).
4. Vhost contains deflate + asset caching.
5. PUBLIC texts of the Rev. 25..27 features are DE+EN; switching works.
6. Docs adjusted everywhere (README/current_state/index/AGENT/guide).

---

## English Summary

**Rev. 28 covers images, compression/performance and code/i18n standards:**

- **Research (image sourcing):** owning the rights matters most; the project therefore
  picks **local generation** as the core path — a new CLI (`tools/generate_content_images.php`)
  creates a consistent set of SVG illustrations in the project design language under
  `kino/assets/img/content/` (idempotent, versionable, third-party-rights-free). Stock
  sources (Wikimedia Commons CC/PD per file, Pexels/Unsplash licenses) and free AI
  generators (highly varying license terms, watermark/personality-rights checks) are
  documented as optional paths with an explicit per-file documentation duty.
- **Embedding conventions:** relative paths only, `loading="lazy"` plus fixed
  width/height (CLS avoidance), one image per topic/theme naming.
- **Compression & performance:** new CLI `cli/optimize_images.php` scans all JPG/PNG
  assets, reports sizes, and — when host tools (`cwebp`, `jpegoptim`, `optipng`) are
  available — writes WebP sidecars or lossless optimizations with `.orig` backups;
  without tools it prints a clear report instead of failing silently. SVG stays the
  default for decorations (~90 % smaller than PNG while scalable). The Apache vhost
  gains deflate compression for text/JS/CSS/SVG and 30-day asset cache headers.
- **Code standard & i18n:** structure audit confirms one-module-one-responsibility
  includes kept thin pages; public strings introduced in Rev. 25–27 (membership program,
  account membership card, deals member section, premiere section, seasonal badges) are
  now fully wrapped in `__t('Deutsch','English')` so the DE/EN switch (flags since
  Rev. 24) translates them; admin screens intentionally remain German (internal area).
- **API:** no change required — images/compression are pure asset concerns; adding a
  media registry endpoint was evaluated and deliberately rejected as scope overrun.