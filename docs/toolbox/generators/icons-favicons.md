# Icons & Favicons — Favicon.io · Flaticon · Noun Project

> **Tools:** https://favicon.io/ · https://www.flaticon.com/ · https://thenounproject.com/
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. Tool comparison

| Tool | URL | Free tier | Best for | Sign-up |
|---|---|---|---|---|
| Favicon.io | https://favicon.io/ | fully free | browser/site favicons from text, emoji or image | none |
| Flaticon | https://www.flaticon.com/ | free with attribution | large icon library (SVG/PNG), styles: filled, outline, flat | free account |
| Noun Project | https://thenounproject.com/ | free with attribution | minimalist symbol icons (SVG) | free account |

## 2. Favicon.io — site favicon

1. Open https://favicon.io/.
2. Pick a generator: **Text** (letters like `CH` for CineHouse), **Emoji**, or **Image upload**.
3. Choose background colour per the CINEHAUS palette (obsidian `#090A0F`, crimson→amber accent).
4. Download the ZIP (contains `favicon.ico`, `favicon-16x16.png`, `favicon-32x32.png`, `apple-touch-icon.png`).
5. Store the favicon set:

```
app/assets/img/icons/favicon/favicon.ico
app/assets/img/icons/favicon/favicon-16x16.png
app/assets/img/icons/favicon/favicon-32x32.png
app/assets/img/icons/favicon/apple-touch-icon.png
```

**Use case:** browser tab icon for the CINEHAUS web app (`app/assets/img/` deploy copy).

## 3. Flaticon — UI icon library

1. Search e.g. `ticket`, `popcorn`, `film reel`, `seat`, `screen`, `credit card`.
2. Filter: **Free** + choose style (line / filled / flat).
3. Download SVG (preferred) or PNG at 128px+.
4. Attribution required on free tier — note author in the asset log.
5. Store:

```
app/assets/img/icons/icon-<name>.svg
examples: icon-ticket.svg · icon-popcorn.svg · icon-film-reel.svg
```

**Use cases in CINEHAUS:** seat-plan markers, POS buttons, navigation icons, snack categories.

## 4. Noun Project — minimalist symbols

1. Search the same keywords as above.
2. Download SVG (free with attribution).
3. Attribution format: `Icon by <author> from Noun Project`.
4. Store under `app/assets/img/icons/nounproject/` with a per-file attribution note in
   [`../assets/README.md`](../../assets/README.md).

## 5. Design-system alignment

The project's own `ch-*` design system uses inline SVG icons where possible
(Tier 1 deterministic code-first, AGENT.md §12.2). Use these libraries only when a
suitable local SVG does not exist.

| Rule | Detail |
|---|---|
| Colour | SVG icons inherit `currentColor`; no baked-in fills where possible |
| Size | 24 px base grid (16 / 24 / 32 px variants) |
| Attribution | record author + source URL per downloaded icon |
| Location | `app/assets/img/icons/` (documentation assets), app copy in `app/assets/img/` |

## 6. Usage & attribution notes

- Favicon.io output: free, no attribution needed.
- Flaticon / Noun Project free tier: **attribution required** — keep the author credit
  in the asset log or on the page where the icon is used.
- Never upload real trademarked cinema logos as custom icons.
