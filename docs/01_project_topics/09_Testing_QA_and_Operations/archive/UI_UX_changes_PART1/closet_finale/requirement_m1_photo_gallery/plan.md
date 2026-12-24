# Plan — M1 Photo Gallery (`Fotogalerie`)

> Source: [`../requirement_m1_photo_gallery.md`](../requirement_m1_photo_gallery.md)
> Status: PLAN · 17.12.2026 · Phase: PLAN MODE

## Analysis (current state)

- No gallery route exists (`?seite=gallery` is not in the `Seite` enum / alias map).
- Existing image pipeline: `kino/cli/optimize_images.php --apply` generates WebP sidecars.
- Existing admin pattern: `kino/pages/admin_*.php` + `controllers/` + `views/`, RBAC via `requireRolle('mgmt')`/`requireRecht()`, `csrf_token()`/`e()`/`audit()`.
- `ImageBridge` exists for AI-generated placeholder art (optional reuse).
- No gallery directory yet (`kino/media/gallery/`).

## Affected files / areas

| Area | Path | Change |
|---|---|---|
| Route | `kino/index.php` (`Seite` enum + alias map) | add `gallery` route (+ optional legacy alias) |
| Page | `kino/pages/gallery.php` | new public gallery page |
| Admin | `kino/pages/admin_gallery.php` + controller/view | CRUD (upload, caption DE/EN, order, active) |
| Assets | `kino/media/gallery/` | new dir, `<slug>_<nnn>.webp` naming |
| Optimizer | `kino/cli/optimize_images.php` | reuse (no second optimizer) |
| Nav | `kino/includes/header.php` | public nav entry |
| Schema | `kino/sql/cinehausdb.sql` (guarded) | `GalleryBild` table (ID, Slug, BildUrl, Titel/TitleEn, Aktiv, Sortierung, Erstellt) |

## Architecture & design

- Schema: guarded `CREATE TABLE IF NOT EXISTS GalleryBild` + indexes (Aktiv, Sortierung) in `cinehausdb.sql` (no second SQL file).
- Delivery: `<picture>` + `srcset`, `loading="lazy"`, fixed aspect ratio, mandatory alt text.
- Storage: local files only; no CDN/hotlinks.
- Admin CRUD under `mgmt`, CSRF + `e()` + `audit()` on writes.

## Dependencies

- `requirement_m3_design_system_branding.md` (tokens/`ch-*` components).
- Existing `optimize_images.php` and `ImageBridge`.

## Risks & open questions

- Mixing WebP fallback when `cwebp` is missing → document `<picture>` fallback.
- **Open:** how many demo images to seed? **Open:** should gallery items be linked to films or independent?
