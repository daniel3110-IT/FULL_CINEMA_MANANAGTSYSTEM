# Rev. 85 — 06_FRONTEND_FILE_SPLIT.md (Deliverable 7: Frontend Components & File-Split, <550 ln/file)

> FE renders server truth; no business logic/DB in frontend (AGENTS.md §2b). Vanilla JS, no framework/CDN.
> Every file <550 lines. Bilingual: static __t(DE,EN) + dynamic localized_field(); JS L(de,en)/dictionary.

## 1. Global DE/EN language switcher architecture
- PHP: app/includes/i18n.php (extend, <550): i18n_sprache() session>cookie>de; add localized_field(array $row,
  string $base, ?string $locale=null): string -> returns {$base.'En'} when locale=en && non-empty else DE.
- NEW app/includes/i18n_dictionary.php (<550): const DIETARY_LABELS, ALLERGEN_LABELS, EDITION_LABELS,
  STATUS_LABELS, ROLE_FALLBACK => ['de'=>..,'en'=>..]; t_dict(string $group,string $key): string.
- NEW app/views/_lang_switcher.php (<120): DE/EN flag buttons (i18n_flagge SVG), ?sprache= PRG; included in
  header.php (public) AND admin_panel_shell.php (management) -> 100% surfaces.
- JS: NEW app/assets/js/i18n.js (<200): window.CineI18n={locale,t(key),setLocale(l)}; reads <html lang>;
  dictionary mirror app/assets/js/i18n_dict.js (<300, generated from PHP dictionary); persists cookie;
  re-renders [data-i18n] nodes; no fetch of business data.
- State contract: server sets <html lang="de|en"> + window.CINEHAUS_LOCALE; switcher updates cookie+session
  via ?sprache= (PRG) then reload; dynamic DB content already localized server-side via localized_field().

## 2. Accordion Management sidebar (stateful, active-route auto-expand)
- app/includes/admin_panel_shell.php (refactor <550): render <details class="ch-acc" data-acc-group> per group;
  open attribute when group contains active route ($panelAktiv); persist state localStorage.
- app/includes/management_nav.php + admin_nav.php (refactor <550 each): regroup into the 10 spec accordion
  groups: Identity & Staff · Connected Services & Workspace · Customers & B2B · Programming · Halls & Films ·
  Gastronomy · Shop & Dolibarr ERP · Bookings · Vouchers · Finance & Invoice Ninja · Operations & System.
  (11 labels incl. Start; map existing routes + new admin_iam/services/organizations/fanshop/templates/halltech/imdb.)
- NEW app/assets/js/accordion.js (<150): toggle + localStorage('ch_acc_state') + auto-expand active route;
  keyboard a11y (aria-expanded). NEW app/assets/css/components/accordion.css (<200).
- Prop contract: nav array group=>[route=>[label(__t),icon,permission]]; shell filters by hat_recht();
  active route from $GLOBALS['CINEHAUS_SEITE']; no client-side permission logic.

## 3. Management UI components (NEW views/controllers/pages trios, each <550 ln)
| Component | Files (pages|controllers|views) | Server DTO / state |
|---|---|---|
| IAM & Staff | admin_iam.php trio + views/admin_iam/{roles,departments,employees}.php | roles[60]{key,labelDe/En,dept,perms}, departments[6], employees{ldapUid,dn,status,lastSeenAt,roles[]} |
| Connected Services | admin_services.php trio + views/admin_services/{instances,endpoints,sync,workspace}.php | instances[]{type,key,deployment,isActive,endpoints[]}, syncLog[]; embedded NC workspace iframe/links |
| Customers & B2B | admin_organizations.php trio | organizations[]{customerNumber,name,kind,vatId,dolibarrId} |
| Fan-Shop | admin_fanshop.php trio + views/admin_fanshop/{items,orders}.php | items[]{sku,nameDe/En,price,stock,category}, orders[] |
| Document Templates | admin_templates.php trio + views/admin_templates/{editor,preview}.php | template{key,kind,locale,bodyHtml,placeholders,brandColor,logoSvg}; live preview DTO |
| Hall Tech | admin_halltech.php trio | halls[]{id,nameDe/En,typ,techFeatures[],descDe/En} |
| IMDb Catalog | admin_imdb.php trio | imdbRecords[]{imdbId,titleDe/En,year,rating,filmId} |
| Embedded Nextcloud | views/admin_services/workspace.php (<300) | NC files/Deck/Calendar/Talk deep-links via nextcloud_client; SSO handoff token |

## 4. Public UI components (extend existing trios, each <550 ln)
| Component | Files | Contract |
|---|---|---|
| Instant movie search | NEW app/assets/js/movie_search.js (<250) + views/_movie_search.php (<150) | debounced GET movies/search?q=&lang=; renders bilingual results; no client pricing |
| Film detail + editions | views/film.php (extend) + views/_film_editions.php (<150) | film{titleDe/En,plotDe/En,imdb,editions[]}; edition badges via EDITION_LABELS |
| Fan-shop public | NEW pages|controllers|views/fanshop.php + js/fanshop.js (<250) | catalog bilingual; cart client-state; POST orders server-recomputed |
| Gastronomy/Bar bilingual | views/gastronomie.php, bar.php (extend) + _dietary_pills.php (<120) | items localized_field; dietary/allergen pills via dictionary |
| News/Events bilingual | views/news.php, specials.php (extend) | TitelDE/EN, TextDE/EN by locale |
| Booking edition guard | controllers/reservation.php, seats.php (extend) | server validate_edition_for_hall(); UI shows incompatible-edition message (422) |

## 5. File-split plan for existing >550-line files (Deliverable 7)
| File (lines) | Split into (each <550) |
|---|---|
| assets/css/components.css (1081) | css/components/{base,buttons,cards,forms,tables,modals,accordion,badges}.css + components.css @import chain |
| views/admin_system.php (853) | views/admin_system/{general,services,ldap,erp,mail,security}.php partials; view = loader |
| cli/seed_synthetic.php (801) | cli/seed_synthetic/{users,bookings,catalog,ledger}.php; main = orchestrator |
| includes/auth.php (715) | includes/auth/{session,rbac,roles,permissions,guards,membership}.php; auth.php = require loader (keep function names) |
| api/index.php (683) | api/v1/{router,films,bookings,snacks,news,vouchers,misc}.php; index.php = bootstrap+dispatch |
| views/admin_ai.php (565) | views/admin_ai/{chat,rag,knowledge,settings}.php partials |
NOTE: cinehausdb.sql (3218) EXEMPT (single mandated schema, D-85-01). Split preserves all symbols/routes;
update every reference + index (AGENT.md §10). Tests pin new partial paths (Rev84 precedent).

## 6. Layout / a11y verification
- blueprints/testing/layout-regression.md: render public + management at 360/768/1280; accordion keyboard;
  language switch persists across public↔management; no German-only static strings (grep gate, 06 §1 dictionary).
- CSS chain tokens.css→luxury.css→cinehouse.css→components/* (Rev84 brand). No new CDN/framework.
