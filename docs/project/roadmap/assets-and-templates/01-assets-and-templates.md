# Assets and Templates

Based on a file scan of 2027-01-01. Picture quality was judged by size and shape and a few samples,
not by viewing every file.

## 1. Findings

| ID | Finding | Measure |
|---|---|---|
| AS-01 | 340 groups of identical files (689 files). Most exist once in `app/media` or `app/assets` and once in `dev_and_test/test_assets_media` | Keep one copy; test data links to it or is created by a script |
| AS-02 | `app/media/movies/poster` mixes posters with film logos, for example `The_Fabelmans_original.png` at 800 x 310 | Move logos to their own folder and get a poster |
| AS-03 | Many posters are about 220 x 326 or 260 x 385 pixels | At least 1000 x 1500 for use on displays |
| AS-04 | One poster is square (1080 x 1080) | Replace or cut to 2:3 |
| AS-05 | Rights of the real film posters are not recorded | Record source and licence; otherwise use own placeholders |
| AS-06 | `ads_catalog.md` names 25 company pictures; 11 are missing, including all 4 of Ampera Autohaus | Create the files or correct the list |
| AS-07 | `seed_marketing.php` names 7 files that do not exist | See TD-02 |
| AS-08 | Two mascots: owl templates and lynx pictures. Code comments name an owl for the offline display | Decision needed (MKT-055) |
| AS-09 | The mascot prompt uses the preset `mascot_square` and the path `app/media/mascot/`. The media guide lists neither | Correct the prompt after the decision |
| AS-10 | `mascots/new_reference` contains names such as `Download.webp` and `image_827779d7.webp` | Rename by content or delete |
| AS-11 | The public name is CineHouse (ADR-Rev84-04), but pages and files also say CINEHAUS | Follow the decision (WEB-001) |
| AS-12 | The code has two colour sets, `tokens.css` and `ch-theme.css`; the design document describes the second | Decision needed; proposal: `tokens.css` (redesign section 3) |
| AS-13 | The README of `app/media` describes a target structure that is not in place | Move step by step with a reference check |

## 2. Target structure

| Folder in `app/media/` | Content | Format |
|---|---|---|
| `films/posters` | One poster per film | WebP 2:3, 1000 x 1500, plus 500 x 750 |
| `films/backdrops` | Wide pictures | WebP 16:9, 1920 x 1080 |
| `films/logos` | Film logos | PNG or WebP with transparency |
| `venue` | Halls, foyer, bar, outside | WebP 16:9 |
| `food`, `shop` | Products | WebP 1:1, 1024 x 1024 |
| `marketing` | Campaigns, ads, events | By ad area |
| `brand` | Logo, mascot, patterns | SVG, PNG with transparency |
| `signage` | Display content | 16:9, 9:16, 21:9 |
| `plans` | Hall and floor plans | SVG |

## 3. Rules for a file

- Name: lower case, English, hyphens, content first, for example `popcorn-large-1x1.webp`.
- Posters under 250 KB, wide pictures under 400 KB.
- Each file has an entry with source, licence, date and alternative text in both languages.
- Generated files also store model, prompt and seed.
- No text inside pictures, except logos and finished posters.
- A placeholder is used when a file is missing; it never looks like a real poster.

## 4. Pictures that are needed

| Priority | Motif | Number |
|---|---|---|
| P1 | Posters for all films in the programme, with rights | one per film |
| P1 | Neutral poster placeholder in brand colours | 3 |
| P1 | Each hall from the entrance and from a middle seat | 2 per hall |
| P2 | Food and drinks in one style | one per item |
| P2 | Shop items in front and detail view | 2 per item |
| P2 | Empty states and error pages | 6 |
| P2 | Missing company ads | 11 |
| P3 | Mascot poses after the decision | 8 |

## 5. Document templates

| Template | State | Measure |
|---|---|---|
| Booking confirmation | exists | Both languages, real QR code, correct labels |
| Invoice | exists | Lines with tax rate, electronic format |
| Receipt | exists | Contents by section 6 KassenSichV |
| Voucher | to be checked | Gift design with code and value |
| Member card | exists | Real QR code |
| Poster A2 and A3, flyer | SVG and PDF templates exist | Fill with film data |
| Menu | PDF template exists | Fill from the database in both languages |
| Shift plan, cleaning list, checklist | partly | One page each, black and white |
| E-mails | exists | Same layout, text version, both languages |

## 6. Cleaning up safely

1. Create a list of all files with references in code, database and seeders.
2. Decide per duplicate group which file stays.
3. Change references, then run the link and picture check.
4. Move unused files to a holding folder for one release before deleting them.
5. People carry out the deletion after approval.
