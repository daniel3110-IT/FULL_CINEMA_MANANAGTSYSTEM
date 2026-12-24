# ACT — M1 Photo Gallery (`Fotogalerie`)

> Source: [`../requirement_m1_photo_gallery.md`](../requirement_m1_photo_gallery.md)
> Status: ACT · 17.12.2026

## Preconditions

- [ ] PLAN MODE approved; routes + schema decided.
- [ ] `kino/cli/optimize_images.php` present and working.

## Steps

1. **Schema:** append guarded `GalleryBild` table (`CREATE TABLE IF NOT EXISTS`) + index `IDX_Gallery_aktiv` to `kino/sql/cinehausdb.sql`. No second SQL file.
2. **Route:** add `gallery` to `Seite` enum + alias map in `kino/index.php` (keep legacy aliases intact).
3. **Public page:** create `kino/pages/gallery.php` — query active rows ordered by `Sortierung`; render responsive `<picture>`/`srcset`, `loading="lazy"`, fixed ratio, alt text.
4. **Admin CRUD:** create `kino/pages/admin_gallery.php` + controller/view; upload to `kino/media/gallery/` as `<slug>_<nnn>.webp`; caption DE/EN, order, active toggle; `requireRolle('mgmt')`, `csrf_token()`/`csrf_verify()`, `e()` on output, `audit()` on writes.
5. **Nav:** add gallery link in `kino/includes/header.php`.
6. **Assets:** create `kino/media/gallery/`; seed 2–3 demo images (via `optimize_images.php --apply`).
7. **Tests:** extend smoke suite (route 200, inactive hidden, unknown 404).

## Files to create / modify

- `kino/sql/cinehausdb.sql` — guarded `GalleryBild` table + index
- `kino/index.php` — route `gallery` + alias
- `kino/pages/gallery.php` — new (public)
- `kino/pages/admin_gallery.php` — new (admin CRUD)
- `kino/controllers/admin_gallery.php`, `kino/views/admin_gallery.php` — new
- `kino/includes/header.php` — nav entry
- `kino/media/gallery/` — new dir + demo images

## Gates

| Gate | Expectation |
|---|---|
| `python3 tools/code_audit.py` | exit 0 |
| smoke suite | route `gallery` 200; inactive hidden; 404 unknown |
| asset check | no image > 300 KB; WebP sidecar present when cwebp available |
| RBAC | admin page only for `mgmt`; CSRF + `e()` + `audit()` |
