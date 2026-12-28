# Stock Photography — Unsplash (DE)

> **Tool:** https://unsplash.com/de · **Sign-up:** free account for downloads
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

High-quality, free stock photography. The Unsplash License allows commercial and
non-commercial use with no permission needed (attribution appreciated, not required).
The German interface is at https://unsplash.com/de.

| Property | Value |
|---|---|
| License | Unsplash License — free commercial use, no attribution required |
| Sign-up | free account (or anonymous download link) |
| Resolution | typically 3000 px+ originals; adjustable download size |
| Restriction | do not sell unmodified copies; do not compile a competing stock service |

## 2. Use cases in CINEHAUS

| Use case | Search keywords |
|---|---|
| Hero banners / landing pages | `cinema`, `movie theater`, `film` |
| Snack / concessions sections | `popcorn`, `nachos`, `soft drink`, `cocktail` |
| Bar & lounge pages | `cocktail bar`, `lounge`, `bar counter` |
| Empty states | `empty cinema seats`, `projector beam` |
| Marketing mockups | `movie night`, `marquee letters`, `retro cinema sign` |

## 3. Workflow

1. Open https://unsplash.com/de and search a keyword from §2.
2. Filter: **License → Free** (skip Unsplash+ premium results).
3. Open the photo → **Download** → choose a reasonable width (e.g. 1600 px for docs use).
4. Store it:

```
docs/assets/photos/photo-<seq>-<description>.jpg
examples: photo-001-cinema-hall-red-seats.jpg · photo-002-popcorn-bucket.jpg
```

5. Record photographer name + photo URL + download date in the asset log
   ([`../assets/README.md`](../../assets/README.md)).

## 4. Photo guidelines for CINEHAUS

| Rule | Detail |
|---|---|
| Style | moody, dark ambient cinema tones match the obsidian palette (`#090A0F`/`#12141D`) |
| People | avoid identifiable faces close-up (prefer silhouettes / backs) |
| Size | compress to JPEG quality ~80 for docs; web copies via `app/assets/img/` |
| License check | confirm the photo page shows the free Unsplash License (not Unsplash+) |
| Naming | always numbered + description, see §3 |

## 5. Integration with asset pipelines

For generated (AI) scene art instead of stock photos, use the ComfyUI pipeline —
see [`asset-pipeline-overview.md`](../pipelines/README.md). For promotional
character art, see [`characters-stylized.md`](characters-stylized.md).

## 6. Usage & attribution notes

- Attribution is not required by the license but is good practice: keep photographer
  credit in the asset log.
- Do not imply endorsement by identifiable people in the photos.
- Do not upload raw originals into `app/` production assets without compression.
