# Marketing & Print Templates — Posters · Banners · Flyers · Billboards · Social Ads · Cinema Promo

> **Companions:** [README.md](README.md) (template index) ·
> skill `skills/commercial-layout-templates/SKILL.md` (layout procedure) ·
> `toolbox/photocraft/prompt-patterns.md` (imagery prompts)
> **Mirrored in** `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/templates/visual_assets/`.

## 1. Universal marketing rules

- One layout = one message + one primary CTA + one logo.
- Typography: display headline + supporting line + CTA; ≤ 3 size steps + display.
- Safe zones: print bleed 3 mm + inner safe ≥ 5 mm · screen 5–8 % per edge.
- Colour: print CMYK 300 DPI · screen sRGB; contrast ≥ 4.5:1 for text.
- Imagery follows the style-band rules in `toolbox/photocraft/prompt-patterns.md`.

## 2. Poster (print)

| Property | Value |
|---|---|
| Canvases | A3 297×420 mm · A2 420×594 mm · A1 594×841 mm · A0 841×1189 mm · cinema 2:3 |
| Resolution | 300 DPI at final size (A1–A0: 150 DPI minimum) |
| Colour | CMYK; embed ICC profile; spot colour for logo only |
| Bleed | 3 mm all sides (large: 5 mm) |
| Safe zone | ≥ 5 mm inside trim; key text within the centre 80 % |
| Export | PDF/X-4; fonts embedded/outlined |

Layout grid (centre axis): brand mark top (10 %) · hero visual (50 %) · title
block (25 %) · footer/CTA (15 %). Title auto-fit ≤ 2 lines; credits/caption row
at 8–9 pt muted.

## 3. Banner (digital + print roll-up)

| Variant | Canvas | Notes |
|---|---|---|
| Web leaderboard | 728 × 90 px · 970 × 250 px | sRGB · ≤ 150 KB WebP |
| Web billboard | 970 × 250 px | headline left · CTA right · logo corner |
| Social landscape | 1200 × 628 px (1.91:1) | link previews |
| Roll-up (print) | 850 × 2000 mm | 150 DPI at final size · 5 mm bleed · safe 60 mm top |
| Lobby screen | 1920 × 1080 px | 16:9 · safe 8 % · auto-fit headline |

Z-pattern zoning: logo top-left → headline block left → visual focus right →
CTA button bottom-right. Never more than 7 words in the headline.

## 4. Flyer

| Property | Value |
|---|---|
| Canvases | A6 105×148 mm · A5 148×210 mm · DL 99×210 mm |
| Resolution | 300 DPI · CMYK · bleed 3 mm · safe 5 mm |
| Grid | 2 columns (A5) · single column (A6/DL) |
| Hierarchy | headline 24–32 pt · body 9–10 pt · footer 8 pt |

Zones: header (logo + title) · hero image · 3–5 scannable bullet rows ·
CTA band with contact/QR · legal footer. No paragraph longer than 3 lines.

## 5. Billboard (large format)

| Format | Full size | File strategy |
|---|---|---|
| Poster site (48-sheet) | ~6096 × 3048 mm | 1:10 scale at 300 DPI (or 1:1 at 30 DPI) |
| City-light | ~1185 × 1750 mm | 150 DPI at final size |
| Digital LED | 1920 × 1080 px+ | sRGB · loop-safe · 8 % safe zone |

Rules: ≤ 6 words; one visual; contrast ≥ 7:1 preferred for legibility at distance;
declare the scale in the filename (`billboard_1-10.pdf`); fonts outlined.

## 6. Social media ads

| Placement | Canvas | Safe zone |
|---|---|---|
| Feed square | 1080 × 1080 px (1:1) | 5–8 % per edge |
| Feed portrait | 1080 × 1350 px (4:5) | 5–8 % per edge |
| Story / Reels | 1080 × 1920 px (9:16) | avoid top 14 % + bottom 20 % |
| Landscape | 1200 × 628 px (1.91:1) | 5–8 % per edge |
| Carousel card | 1080 × 1080 px | consistent visual system across cards |

Rules: headline ≤ 8 words · CTA button text ≤ 4 words · one focal image ·
export WebP/AVIF per byte budget · keep brand mark inside the safe zone.

## 7. Cinema promo visuals

| Asset | Canvas | Use |
|---|---|---|
| Film poster | 2:3 (400×600 viewBox or 1200×1800 px) | programme + poster wall |
| Lobby screen loop | 1920 × 1080 px (16:9) | foyer displays |
| Programme tile | 1:1 · 4:5 | schedule cards |
| Social announce | 1080 × 1350 px | campaigns |

Rules: genre palette drives colour; title block always legible over the hero
visual; credits row bottom; zero placeholder fallbacks — missing art gets generated
via the vector/photo skills, not left blank.

## 8. Checklist (every marketing asset)

- [ ] Canvas + DPI + colour profile match §2–§7.
- [ ] Bleed and safe zones respected (print) · platform chrome avoided (digital).
- [ ] Single message, single CTA, single logo.
- [ ] Headline within word limits; body contrast ≥ 4.5:1.
- [ ] Imagery within one style band; no mixed bands.
- [ ] Export format valid (PDF/X · WebP/AVIF · px-exact canvas).
