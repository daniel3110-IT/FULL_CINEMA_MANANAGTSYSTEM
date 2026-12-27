# Rev. 103 — Galerie, IAM 3,000 Seeding, Dolibarr/NC/Invoice Ninja Sync & SSO

> **Status:** implemented (code) · runtime verification pending (needs Docker stack) · 2026-12-27

## 1. Slice register

| # | Slice | Files |
|---|-------|-------|
| 1 | Admin Overview restored on `Start & Übersicht` | `app/includes/admin_overview.php`, `app/views/_management_admin_overview.php`, `controllers/management.php`, `views/management.php`, `views/admin_launcher.php` |
| 2a | Galerie → Vector Map (interactive 2D SVG floor plan) | `pages/gallery_vector_map.php`, `controllers/gallery_vector_map.php`, `views/gallery_vector_map.php`, `includes/gallery_rooms.php`, `assets/js/vector_map.js`, `assets/css/ch-gallery.css`, `assets/img/vector/cinema_floorplan_{eg,og}.svg` |
| 2b | Galerie → VectorCraft diagrams | `pages/gallery_vectorcraft.php`, `views/gallery_vectorcraft.php`, `includes/gallery_media_registry.php`, `assets/img/vector/vectorcraft_*.svg` |
| 2c | Galerie → PhotoCraft showcase | `pages/gallery_photocraft.php`, `views/gallery_photocraft.php`, `assets/img/photocraft/*.svg` (14), `assets/js/gallery_lightbox.js` |
| 3 | LDAP HR schema + 3,000-employee generator (two-pass) | `ldap/schema/cinehaus-employee.schema`, `dev_and_test/tools_dev/generate_ldap_staff_3000.py` |
| 4 | Nextcloud 35 apps/skeleton/group folders/Talk | `bin/nc-galerie-provision.sh`, `bin/nc-ldap-sync-3000.sh` |
| 5 | Dolibarr bulk import + super_admin fix + RBAC mirroring | `bin/dolibarr-rbac-sync.sh`, `docs/02_architecture_and_design/08_rbac_cross_system_matrix.md` |
| 6 | Invoice Ninja OIDC/LDAP sync fix | `bin/invoice-ninja-sync.sh` |
| 7 | Seamless SSO launcher + NC app deep-links | `bin/sso-auto-login-provision.sh`, `app/includes/externe_portale.php` |

## 2. New routes (enum `Seite`, aliases in `index.php`)

| Route | Alias | Permission |
|-------|-------|-----------|
| `gallery_vector_map` | `vectormap` | `gallery.manage` |
| `gallery_vectorcraft` | `vectorcraft` | `gallery.manage` |
| `gallery_photocraft` | `photocraft` | `gallery.manage` |

## 3. Verification commands (run AFTER stack start)

```bash
bash dev_and_test/docker_containers/bin/ldap-render.sh
python3 dev_and_test/tools_dev/generate_ldap_staff_3000.py     # 3,000 users + managers
bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes     # re-bootstrap LDAP (dev)
bash dev_and_test/docker_containers/bin/dolibarr-rbac-sync.sh   # Dolibarr 1:1 + admin=1
bash dev_and_test/docker_containers/bin/nc-galerie-provision.sh # NC apps/skeleton/ACL
bash dev_and_test/docker_containers/bin/nc-ldap-sync-3000.sh    # NC user registration
bash dev_and_test/docker_containers/bin/invoice-ninja-sync.sh   # Invoice Ninja OIDC fix
bash dev_and_test/docker_containers/bin/sso-auto-login-provision.sh
```

## 4. UNVERIFIED (host lacks PHP + Docker daemon)

- `php -l` gate: replaced by Python structural check (all touched files balanced).
- Live curl checks (`/?seite=gallery_vector_map` etc.) and occ/ldap commands were not
  executed — commands above must be run on the Docker host.
