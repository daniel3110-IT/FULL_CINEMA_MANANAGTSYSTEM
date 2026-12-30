# Rev. 85 — 05_API_ADAPTER_BLUEPRINT.md (Deliverable 6: Backend API & Multi-Instance Adapters)

> FE↔BE versioned contract only (AGENTS.md §2b). Server-side truth. Legacy v1 GET-only stays; writes via
> CSRF web flows + v2 write endpoints (session CINEHAUSSESS + X-CSRF-Token, ownership check). New routes
> registered in seiten_recht_map() (fail-closed). Clients return ['ok','data','error'], never throw.
> OpenAPI sync: app/api/openapi.yaml, v2_openapi.yaml, docs/reference/openapi/cinehaus-internal-api-v1.yaml.

## 1. API surface (api/index.php v1 split; api/v2.php; api/internal.php service-to-service)
| Method | Path (v2 ?pfad=) | Gate | Purpose |
|---|---|---|---|
| GET | movies/search&q=&lang= | public | instant live movie search (DB FTS + optional TMDB bridge) |
| GET | movies/{id}&lang= | public | bilingual movie detail + IMDb + versions |
| GET | movies/{id}/imdb | public | ImdbRecord (local dataset) |
| GET | editions&lang= | public | bilingual ShowtimeEdition list |
| GET | halls/{id}/tech | public | Saal.TechFeatures + descriptions |
| POST | bookings/validate-edition | pos.use | 4D/Atmos hall compatibility guard (server-side) |
| GET/POST/PATCH/DELETE | bookings[/{id}] | bookings.view / bookings.manage | booking CRUD/edit (CSRF+audit) |
| GET/POST/PATCH | invoices[/{id}] | accounting.view / accounting.manage | invoice CRUD/edit + locale template render |
| GET/POST/PATCH/DELETE | vouchers[/{id}] | vouchers.redeem / vouchers.manage | voucher CRUD/edit + redeem |
| GET/POST/PATCH/DELETE | templates[/{id}] | templates.manage | DocumentTemplate CRUD (locale variants) + live preview |
| GET | fanshop/catalog&lang= | public | bilingual fan-shop catalog |
| POST | fanshop/orders | fanshop.use | fan-shop order (server-side price recompute) |
| GET/POST/PATCH | services/instances[/{id}] | services.manage | ServiceIntegrationInstance CRUD + active toggle |
| POST | services/instances/{id}/sync | services.manage | trigger IntegrationOrchestrator push/pull |
| GET | services/instances/{id}/status | services.manage | health + ServiceSyncLog |
| GET/POST | organizations[/{id}] | organization.manage | B2B/school org CRUD |
| GET | iam/roles&lang= | iam.manage | bilingual 60-role registry + permission matrix |
| POST | iam/sync | iam.manage | LDAP pull/push (iam_sync_lib) |
DTO/validation: ids int>0; lang in {de,en}; locale in {de,en}; edition key in ShowtimeEdition; money decimal>=0;
qty int 1..99; search q len 1..80 (prepared LIKE/FULLTEXT); CSRF on all writes; ownership {id}===benutzer_id()
for member routes; 401 anonymous, 403 forbidden, 404 missing, 422 validation, error envelope {error:{code,message}}.

## 2. IntegrationOrchestrator + sync services (NEW, each <550 ln)
- app/includes/integration_orchestrator.php — orchestrator(): loads ACTIVE ServiceIntegrationInstance rows,
  resolves ServiceEndpoint (BaseUrl + SecretEnvVar via getenv), dispatches to the matching sync service,
  aggregates ServiceSyncLog. Guarded by integration_enabled(<serviceType>) + IsActive; OFF => skipped log.
- app/includes/sync/nextcloud_sync.php — NextcloudSyncService: department->Group Folder + Deck board +
  shared Calendar + Talk room; role->NC group; uses nextcloud_client ocs()/davPutDatei/caldavPut.
- app/includes/sync/dolibarr_sync.php — DolibarrSyncService: warehouse/procurement groups, product/BOM master
  data, B2B/school thirdparties; erp_client_request('dolibarr',...) DOLAPIKEY.
- app/includes/sync/invoiceninja_sync.php — InvoiceNinjaSyncService: clients/invoices/payments, DATEV export;
  erp_client_request('invoiceninja',...) X-API-TOKEN.
- app/includes/sync/mail_group_sync.php — MailGroupSyncService: Stalwart personal mailboxes + department
  mailing lists/shared mailboxes (management@/accounting@/marketing@/service@/gastro@/entertainment@/tech-facility@).
- app/includes/sync/teamchat_sync.php — TeamChatSyncService: NC Talk department channels + role rooms;
  talk_client.php (flag 'talk').
Contract: each service sync(instance, direction): array{ok,data,error}; idempotent; conflicts -> AenderungsLog
+ ServiceSyncLog; never throws; secrets ENV-only; per-instance active toggle respected.

## 3. ImdbLookupService (NEW app/includes/imdb_lookup.php)
- lookup(imdbId|title): query local ImdbRecord (prepared). NO invented IMDb API (D-85-07).
- Optional live enrichment via EXISTING app/includes/tmdb_client.php behind integration_enabled('imdb')
  (flag default OFF; external API = §2c cost gate). search(q): DB FULLTEXT on Film.Titel/TitelEn/OriginalTitle
  + ImdbRecord.TitleDe/TitleEn; returns bilingual DTO {id,titleDe,titleEn,year,rated,poster,rating,imdbId}.
- Instant search endpoint movies/search debounced client-side; server prepared statements; rate-limited.

## 4. SvgAssetGeneratorService (NEW app/includes/svg_asset_generator.php)
- generate(kind,ref): dispatch to app/tools generators (04 §4); returns {ok,data:{path,sha256},error}.
- Deterministic; merges asset_manifest.json; used by seeds + admin template live preview (brand logo SVG).

## 5. 4D / Dolby Atmos hall compatibility guard (NEW app/includes/hall_tech.php)
- edition_requires_hall_tech(editionKey): ?string (ShowtimeEdition.RequiresHallTech: 4d=>4dx|dbox, atmos=>dolby_atmos,
  imax=>imax, 3d=>3d, hoerfilm=>audio_description, cc=>closed_caption).
- hall_supports(hallId, techKey): bool via Saal.TechFeatures FIND_IN_SET.
- validate_edition_for_hall(editionKey, hallId): array{ok,error} — booking/POS/schedule MUST call before
  persisting Auffuehrung/Reservierung; mismatch => 422 (server-side truth, frontend renders only).

## 6. CRUD/edit endpoints — Bookings, Invoices, Vouchers, Document Templates
- Bookings: edit status/seats/showtime via seats_lock helpers (sitz_sperren/entsperren); price recompute
  dynamischen_preis_berechnen(); audit('aktion','objekt','detail'); RecordMode stamp.
- Invoices: render via DocumentTemplate(kind=invoice,locale) + tax_calculator ust_aufschluesselung();
  pdf.php/receipt.php; DATEV export accounting_timelog_export.php.
- Vouchers: Gutschein + TemplateKey(voucher); qr_ticket.php payload; redeem server-side balance check.
- Templates: CRUD per (TemplateKey,Locale); live preview renders placeholders with sample DTO; brand SVG;
  templates.manage gate; audit on save.
