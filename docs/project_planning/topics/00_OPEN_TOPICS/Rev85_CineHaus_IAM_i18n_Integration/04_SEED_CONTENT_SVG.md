# Rev. 85 — 04_SEED_CONTENT_SVG.md (Deliverable 5: Deterministic Seed, Bilingual Content & SVG)

> Pattern = existing cli/seed_massive.php (modular, fixed ID bands, mt_srand, chunk<=500, INSERT IGNORE
> idempotent, --reset/--only/--dry-run). All generators Tier-1 deterministic (stdlib only, no model first).
> Every record bilingual (De/En). Fictional Dev/Test data only. Re-run = 0 dup rows.

## 1. Seed module structure (NEW, each <550 ln)
- dev_and_test/tes_seed/seed_rev85.php — orchestrator (flags --only=,--reset,--dry-run; exec per module like seed_all.php).
- dev_and_test/tes_seed/seed_rev85/ldap_staff.php — 253 LDAP people (super_admin+qa01/qa02+emp001-250) + DB band 80000-80249
  (PassHash='!ldap', AuthQuelle='ldap'); emits LDIF chunks via ldap/templates/21+22 (see 03 §3).
- dev_and_test/tes_seed/seed_rev85/customers_orgs.php — 500 customers + 100 organizations (=600).
- dev_and_test/tes_seed/seed_rev85/fnb_catalog.php — 350-400 bilingual F&B items + Dolibarr product mirror.
- dev_and_test/tes_seed/seed_rev85/fanshop.php — ~60 bilingual fan-shop items.
- dev_and_test/tes_seed/seed_rev85/movies_imdb.php — 400 bilingual movies + ImdbRecord + versions/showtimes.
- dev_and_test/tes_seed/seed_rev85/news_events.php — bilingual news + events (Special kind=event).
- dev_and_test/tes_seed/seed_rev85/hall_tech.php — Saal.TechFeatures + DescriptionDe/En for halls 1-15.
- dev_and_test/tes_seed/seed_rev85/templates.php — 10 DocumentTemplate rows (5 kinds x de/en).
- dev_and_test/tes_seed/seed_rev85/service_instances.php — default LOCAL ServiceIntegrationInstance + ServiceEndpoint;
  cloud templates IsActive=0 (D-85-10).
- dev_and_test/tes_seed/seed_rev85/roles_departments.php — 6 Department + 60 PersonalRolle + DepartmentRecht + RolleRecht.

## 2. Record counts & ID bands (verify vs database/seeds/dev_test/seed_manifest.json)
| Module | Count | Band / table | Password (fictional) |
|---|---|---|---|
| LDAP staff | 253 people / 250 DB | LDIF ou=people; Benutzer 80000-80249 | Staff#2026x (super_admin Admin#2026!) |
| Customers | 500 | Benutzer 50000-50499 (kunde) | Kunde#2026x |
| Organizations | 100 | Organization 1-100 (b2b/school) | n/a |
| F&B items | 350-400 | Snack/MenuItem/BarDrink 90000-90399 | n/a |
| Fan-shop | ~60 | FanShopItem 1-60 | n/a |
| Movies | 400 | Film 95000-95399 + ImdbRecord | n/a |
| Showtime editions | 10 | ShowtimeEdition 1-10 | n/a |
| News | 20 | News 6100-6119 (DE/EN) | n/a |
| Events | 12 | Special 100-111 (kind=event, DE/EN) | n/a |
| Templates | 10 | DocumentTemplate (5 kinds x de/en) | n/a |
| Service instances | 6 local + 6 cloud-tpl | ServiceIntegrationInstance | ENV secrets |
| Roles/Departments | 60 / 6 | PersonalRolle 1-60 / Department 1-6 | n/a |
Existing bands untouched: films 1-10/401-422/501-530, members 2001-2150, synthetic 50000-79999 (customers
use 50000-50499 subset — reconcile: synthetic generator must skip 50000-50499 OR customers move to 51000-51499;
DECISION flag: use 51000-51499 for customers to avoid synthetic collision). [A6 confirm]

## 3. Bilingual content rules
- F&B: nameDe/nameEn, descriptionDe/descriptionEn, DietaryJson (codes: vegan,vegetarian,glutenfree,lactosefree,
  halal,kosher,organic), AllergenJson (codes: gluten,crustacean,egg,fish,peanut,soy,milk,nuts,celery,mustard,
  sesame,sulphite,lupin,mollusc). Code->DE/EN label via i18n dictionary (06 §2).
- Movies: Titel/TitelEn, Beschreibung/BeschreibungEn, OriginalTitle, Genre/GenreEn, Rated, ImdbId;
  ImdbRecord PlotDe/PlotEn, CastJson, Rating. Versions: Auffuehrung.ID_Edition (ov/omu/omeu/hoerfilm/cc/4d...).
- News/Events: TitelDE/TitelEN/TextDE/TextEN (News); Special.Name/NameEn/Beschreibung/BeschreibungEn.
- Templates: BodyHtml per locale with placeholders {{customerName}},{{organizationName}},{{invoiceNumber}},
  {{voucherCode}},{{qrCode}},{{vatBreakdown}},{{bookingNumber}},{{showtime}},{{hall}},{{seats}},{{total}};
  BrandColor #FF2A5F→#FF8C00 gradient, LogoSvgPath brand mark.

## 4. SVG asset generators (Tier-1 deterministic; extend existing app/tools/)
| Generator | Output | Count |
|---|---|---|
| app/tools/generate_halls.php (extend) | halls/hall_<ID>.svg + Atmos/4D/IMAX badges | 15 |
| app/tools/generate_movie_posters.py (extend) | posters/<slug>_poster.svg (2:3) | 400 |
| app/tools/generate_movie_backdrops.py (extend) | backdrops/<slug>_backdrop.svg (16:9) | 400 |
| app/tools/generate_ui_icons.py (extend) | badges: ov,omu,omeu,hoerfilm,cc,4d,3d,imax,atmos,dolby_vision + dietary/allergen icons | ~40 |
| app/tools/icon_generator.php (extend) | sprite + icons.json (fanshop,template,service,edition icons) | ~20 |
| app/tools/generate_fanshop_svg.py (NEW) | fanshop/<sku>.svg product placeholders | 60 |
| app/tools/generate_template_logo.py (NEW) | templates/logo_<brand>.svg + preview | 2 |
- New PHP wrapper app/includes/svg_asset_generator.php (SvgAssetGeneratorService) calls generators,
  merges asset_manifest.json + SHA-256 (byte-identical re-run). No external hotlinks/CDN.

## 5. Hall tech (Dolby Atmos / 4D) seed
- Saal.TechFeatures: hall 1 Rot (2d,3d,dolby_atmos,dolby_vision), hall 7 Violett IMAX (2d,3d,imax,dolby_atmos,4dx),
  halls 11-14 lounge (2d,dolby_atmos,hearing_loop,audio_description,closed_caption), hall 15 club (2d,3d,dbox),
  halls 2-6/10 standard (2d,hearing_loop). DescriptionDe/En per hall. Compatibility guard in 05 §5.

## 6. Verification (counts)
- php dev_and_test/tes_seed/seed_rev85.php --dry-run then real; SQL COUNT checks per band (08 matrix).
- ldapsearch -b ou=people count=253; each emp 2-4 role groups; re-run idempotent (0 dup).
- SVG manifest determinism: sha256 identical on re-run; poster count>=400.
