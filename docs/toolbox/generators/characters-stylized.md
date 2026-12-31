# Stylized Characters & Cinema Mascots — Perchance AI Character Generator

> **Tool:** https://perchance.org/ai-character-generator · **Sign-up:** none · **Cost:** free
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it does

A prompt-driven AI character generator covering many art styles (cartoon, anime,
pixel art, watercolor, 3D render, vector flat art). Fully browser-based, no account
required. Ideal for brand personas and cinema mascot art.

| Property | Value |
|---|---|
| Input | natural-language character description + style keywords |
| Output | image (resolution depends on selected style/settings) |
| Sign-up | none |
| License | user-generated; free for personal and project use |
| Variation | re-roll for new variants of the same prompt |

## 2. Use cases in CINEHAUS

| Use case | Where it appears |
|---|---|
| Cinema mascot / brand persona | docs banners, README hero art, marketing mockups |
| Promotional character graphics | campaign mockups, newsletter hero images |
| Stylized avatars | alternative to photos for staff UI mockups |
| Empty-state illustrations | public-page placeholder art |

## 3. Prompt library for CINEHAUS

Copy one block, adjust the `<…>` slots, send:

| Purpose | Prompt |
|---|---|
| Mascot owl | `cute cinema mascot owl wearing vintage movie director beret, flat vector art, warm cinema colors, high detail` |
| Popcorn buddy | `friendly animated popcorn character, Pixar-style 3D render, bright cheerful, white background` |
| Robot usher | `cinematic robot usher holding tickets, anime art style, neon lighting, full body` |
| Film-reel fox | `charming fox mascot sitting on a film reel, watercolor style, soft warm palette` |
| Ticket-girl persona | `stylized friendly ticket clerk character, retro poster style, 50s cinema vibe` |
| Concession ghost | `playful ghost holding a soda and popcorn, cartoon sticker style, outline` |

**Style keywords that work well:** `flat vector art`, `Pixar-style 3D`, `anime`,
`watercolor`, `retro poster`, `pixel art`, `sticker outline`.

## 4. Workflow

1. Open https://perchance.org/ai-character-generator.
2. Paste a prompt from §3 (or write a new one).
3. Generate; re-roll until the character fits.
4. Right-click → **Save image as…**
5. Store under:

```
app/media/marketing/mascots/mascot-<seq>-<description>.png
app/media/movies/poster/poster-<seq>-<description>.png   (promo variants)
```

Examples:
- `mascot-001-cinema-owl-director.png`
- `mascot-002-popcorn-buddy.png`
- `poster-001-robot-usher-keys.png`

6. Log the prompt + date in [`../assets/README.md`](../../assets/README.md).

## 5. Usage & attribution notes

- Generated art is user-generated content — free for project use; no attribution required.
- Do not use as official brand logo without design review (`design-ux` role).
- Fictional/promotional use only — never claim a mascot is an official trademark.
- Keep prompts free of personal data (AGENTS.md §2e).

## 6. Integration points

| Reference doc | Link target |
|---|---|
| Assets storage | [`../assets/README.md`](../../assets/README.md) |
| Generator hub | [`generators.md`](README.md) |
| Realistic portraits | [`avatars-realistic.md`](avatars-realistic.md) |
