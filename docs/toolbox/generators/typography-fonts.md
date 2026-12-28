# Web Typography — Font Squirrel

> **Tool:** https://www.fontsquirrel.com/ · **Sign-up:** none · **Cost:** free fonts
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

Font Squirrel curates 100 % free, commercial-use fonts with downloadable webfont kits
(WOFF/WOFF2/EOT/TTF). No account needed. Every font is labelled with its license —
most are SIL Open Font License (OFL), Apache 2.0 or public domain.

| Property | Value |
|---|---|
| Formats | WOFF2, WOFF, TTF, OTF + `@font-face` kit generator |
| License labels | every font shows its license (OFL, Apache, etc.) |
| Sign-up | none |
| Cost | free |

## 2. Use cases in CINEHAUS

| Use case | Where it appears |
|---|---|
| Brand / heading fonts | landing pages, marquee-style cinema headers |
| Body text alternatives | long-form knowledge-base articles |
| PDF certificates & tickets | printable pass layouts (PDFCraft route) |
| Marketing mockups | promo banners, posters |

## 3. Workflow

1. Open https://www.fontsquirrel.com/ and search e.g. `cinema`, `retro poster`, `display`.
2. Check the license badge (prefer `OFL` or `Apache`).
3. Use **Webfont Kit** → choose WOFF2 → download the ZIP.
4. Store the kit:

```
docs/assets/fonts/<family>-<weight>.woff2
examples: cinehaus-display-700.woff2 · cinehaus-body-400.woff2
```

5. Record family + license + source URL in [`../assets/README.md`](../../assets/README.md).

## 4. Alignment with the design system

- Existing CSS tokens live in `app/assets/css/` (`ch-*` design system, `tokens.css`).
- **Do not** add a CDN font link — all fonts must be served locally (no CDN rule,
  AGENT.md §10).
- New font proposals: put the WOFF2 into `app/assets/fonts/` and register the family
  in the design-system docs (`02-architecture/` / design system reference).

| Rule | Detail |
|---|---|
| Format | WOFF2 only for the web app (smallest) |
| Subsets | latin (DE/EN both covered by latin) |
| Fallback stack | always declare a system fallback (`system-ui, sans-serif`) |
| License file | keep the font's `OFL.txt` next to the WOFF2 in `app/assets/fonts/` |

## 5. Usage & attribution notes

- OFL fonts: redistribution allowed; keep the license file with the font.
- Never use fonts without a clear commercial-use license (Font Squirrel shows the tag).
- Count toward performance budget: each extra font family is a render-blocking request.

## 6. Integration points

| Reference doc | Link target |
|---|---|
| Assets storage | [`../assets/README.md`](../../assets/README.md) |
| Generator hub | [`generators.md`](README.md) |
| Icon tooling | [`icons-favicons.md`](icons-favicons.md) |
