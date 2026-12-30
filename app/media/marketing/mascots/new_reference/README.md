# CINEHAUS Mascot Reference — Authoritative Source of Truth

This folder is the **single design reference** for the current CINEHAUS mascot.
Do not modify or delete anything in it; every runtime icon, marketing asset and
desktop integration icon is derived from these files.

> **Mascot identity:** the current mascot is an anthropomorphic **lynx** cinema
> usher in a midnight-navy / champagne-gold suit. It replaces the retired
> "CineOwl" owl mascot (legacy `mascot-owl-*.svg` files were re-generated from
> this reference — the old `.svg` filenames are kept only so existing
> references (e.g. `dev_and_test/tes_seed/seed_marketing.php`) continue to resolve).

## Character specification

| Property | Value |
|---|---|
| Type | Anthropomorphic lynx, upright biped, 2D comic illustration |
| Outfit | Midnight-navy cinema usher suit, champagne-gold trim, white shirt, gold bow tie, gold pocket square |
| Style | Clean dark line art, flat cel shading, consistent proportions |
| Background token | Dark slate `#1A222D` |
| Palette | Suit `#0F172A` / `#1E293B` · Gold `#D4AF37` / `#F3D06B` · Shirt `#F8FAFC` · Fur `#D99B66` · Chest `#F3E5D8` · Outline `#111827` |

## Variants and intended usage

### Reference sheet — `cinehaus_mascot_reference_sheet.png` (1152×864, 4 poses)

| Quadrant | Pose | Intended usage |
|---|---|---|
| Top-left | Standing, holds golden cinema ticket | Homepage / ticket booking, greeting |
| Top-right | Celebrating, thumbs-up + golden ticket | Booking confirmation / CineClub success |
| Bottom-left | Thoughtful, holds clipboard | Management AI chat / admin assistant |
| Bottom-right | Bust portrait in golden double ring | Favicon, chat avatar, **AI Toolbox app icon** |

### Transparent sprites (RGBA, transparent background)

| File | Pose | Intended usage |
|---|---|---|
| `lynx_01_usher.png` | Full-body usher holding golden ticket | **Cinema Container Control app icon**, ticket/booking UI |
| `lynx_02_gastronomy.png` | Popcorn bucket + drink | Gastronomy / bar pages, kids variant |
| `lynx_03_vip_gala.png` | VIP card + red carpet | CineClub VIP area |
| `lynx_04_horror.png` | Lantern + clapperboard | Horror events, film production tools |

### Additional pose sheets

`image_*.jpg` and `Download.jpeg` are supplementary 4-pose sheets (popcorn,
summer, film crew, cozy, celebration, kid pass, birthday, etc.) used for
campaign-specific artwork. `CINEHAUS_MASCOT_PROMPT_GUIDE*.md` and
`cinehaus_mascot_master_prompt.md` document the prompt engineering used to
produce consistent variants.

## Runtime icon derivatives (generated — do not edit by hand)

Regenerate with: `python3 scripts/generate_mascot_icons.py`

| Output folder | Contents |
|---|---|
| `docs/toolbox/ai_toolbox/assets/icons/` | `ai-toolbox-{16,32,48,64,128,256}.png` + `ai-toolbox.ico` |
| `dev_and_test/cinema_containercontrol_py/assets/icons/` | `cinema-container-control-{16..256}.png` + `.ico` |
| `app/media/marketing/mascots/runtime/` | `mascot-cinehaus-{usher,gastronomy,vip-gala,horror,bust-ring}-{64,128,256,512}.png` |
| `app/media/marketing/mascots/{comic,kids,reference-templates}/` | Legacy-named `.svg` wrappers embedding the new mascot graphics |

Naming note: the two desktop apps get **distinct** lynx variants —
Cinema Container Control = full-body usher sprite; AI Toolbox = bust-in-ring.
