# Schema Mapping — German → English (cinemagsys)

> Rev. 91 · Old-to-new identifier mapping for `app/sql/cinehausdb.sql`
> (100 % English `snake_case` tables, columns, keys, indexes, constraints).
> Database name: `cinodamenDB` → **`cinemagsys`**.
> All identifiers inside the schema file, the SQL queries in PHP, and the
> database seed files (`database/seeds/dev_test/sql/*.sql`) use the new names.

## 1. Table mapping (old → new)

| Old | New | Old | New |
|---|---|---|---|
| `Film` | `films` | `Saal` | `halls` |
| `Sitzklasse` | `seat_classes` | `Special` | `specials` |
| `Benutzer` | **`members`** | `LoginVersuch` | `login_attempts` |
| `AenderungsLog` | `audit_log` | `Konfiguration` | `configurations` |
| `KiLog` | `ai_logs` | `ChatNachricht` | `chat_messages` |
| `gaestebuch` | `reviews` | `Auffuehrung` | `screenings` |
| `Platz` | `seats` | `Reservierung` | `reservations` |
| `Gutschein` | `vouchers` | `Snack` | `snacks` |
| `Res_position` | `reservation_items` | `Res_beinh_Platz` | `reservation_seats` |
| `WikiArtikel` | `wiki_articles` | `KiChunk` | `ai_chunks` |
| `Webhook` | `webhooks` | `WebhookQueue` | `webhook_queue` |
| `WebhookLog` | `webhook_logs` | `ApiZugriff` | `api_access_logs` |
| `ApiIdempotenz` | `api_idempotency` | `KontaktAnfrage` | `contact_requests` |
| `News` | `news` | `Zahlung` | `payments` |
| `MailOutbox` | `mail_outbox` | `Rechnung` | `invoices` |
| `Mitarbeiter` | `employees` | `PersonalRolle` | `roles` |
| `RolleRecht` | `role_permissions` | `MitarbeiterRolle` | `member_roles` |
| `FilmReihe` | `film_series` | `CastCrew` | `cast_crew` |
| `FilmCastCrew` | `film_cast_crew` | `SpecialCastCrew` | `special_cast_crew` |
| `Sitzsperre` | `seat_locks` | `Preisregel` | `pricing_rules` |
| `TreuePunkte` | `loyalty_points` | `MitgliedAbo` | `subscriptions` |
| `MitgliedPraeferenz` | `member_preferences` | `TreueStufe` | `loyalty_tiers` |
| `TreuePraemie` | `loyalty_rewards` | `MitgliedPraemie` | `member_rewards` |
| `Merkliste` | `watchlist` | `Sitzpraeferenz` | `seat_preferences` |
| `FilmJournal` | `film_journal` | `GruppenBuchung` | `group_bookings` |
| `GruppenTeilnehmer` | `group_participants` | `GruppenSitz` | `group_seats` |
| `FilmKollektion` | `film_collections` | `KollektionFilm` | `collection_films` |
| `KassenSession` | `pos_sessions` | `KassenTransaktion` | `pos_transactions` |
| `KassenZahlung` | `pos_payments` | `ExternerLink` | `external_links` |
| `UStSatz` | `tax_rates` | `MitarbeiterZeiterfassung` | `time_entries` |
| `ZeiterfassungPause` | `time_breaks` | `KDM` | `kdm_keys` |
| `SaalSensor` | `hall_sensors` | `BetriebsUebergabe` | `shift_handovers` |
| `Schicht` | `shifts` | `MenuItem` | `menu_items` |
| `MenuPlan` | `menu_plans` | `DiningTable` | `dining_tables` |
| `TableReservation` | `table_reservations` | `BarDrink` | `bar_drinks` |
| `BarPreorder` | `bar_preorders` | `Holiday` | `holidays` |
| `TipPool` | `tip_pools` | `OpsZone` | `ops_zones` |
| `Department` | `departments` | `DepartmentRecht` | `department_permissions` |
| `ServiceIntegrationInstance` | `service_instances` | `ServiceEndpoint` | `service_endpoints` |
| `ServiceSyncLog` | `service_sync_logs` | `ImdbRecord` | `imdb_records` |
| `ShowtimeEdition` | `showtime_editions` | `FanShopItem` | `fanshop_items` |
| `FanShopOrder` | `fanshop_orders` | `FanShopOrderItem` | `fanshop_order_items` |
| `DocumentTemplate` | `document_templates` | `Organization` | `organizations` |
| `UrlaubsAntrag` | `leave_requests` | | |

## 2. `members` table (was `Benutzer`)

| Old column | New column |
|---|---|
| `ID_Benutzer` (PK/FK) | `member_id` |
| `Email` / `Name` / `PassHash` | `email` / `name` / `password_hash` |
| `Rolle` / `Aktiv` / `CreatedAt` | `role` / `is_active` / `created_at` |
| `KundenNummer` | `customer_number` |
| `Telefon` / `Geburtsdatum` / `Strasse` / `Plz` / `Ort` | `phone` / `date_of_birth` / `street` / `postal_code` / `city` |
| `Mitgliedschaft` / `MitgliedSeit` / `MitgliedBis` | `membership_type` / `member_since` / `member_until` |
| `TreuePunkteGuthaben` | `loyalty_points_balance` |
| `LdapUid` / `AuthQuelle` / `LdapSyncOffen` | `ldap_uid` / `auth_source` / `ldap_sync_pending` |
| `Land` / `BevorzugterSaal` / `FavoritenGenres` | `country` / `preferred_hall_id` / `favorite_genres` |
| `SprachPraeferenz` / `Barrierefreiheit` | `language_preference` / `accessibility` |
| `NewsletterOptIn` / `PushOptIn` | `newsletter_opt_in` / `push_opt_in` |
| `MitgliederID` / `QrMitgliederCode` | `membership_id` / `qr_membership_code` |
| `LoyaltyTier` / `AccountMode` | `loyalty_tier` / `account_mode` |
| `ID_Organization` / `PreferredLocale` / `Zahlungsinfo` | `organization_id` / `preferred_locale` / `payment_info` |

Foreign key `ID_Benutzer` → `member_id` in 25+ tables (`reservations`,
`vouchers`, `reviews`, `watchlist`, `loyalty_points`, `group_bookings`,
`pos_sessions`, `pos_transactions`, `table_reservations`, `bar_preorders`,
`shifts`, `time_entries`, `leave_requests`, `fanshop_orders`, ...).
Indexes: `UQ_Benutzer_*` → `uq_member_*`, `FK_*_Benutzer` → `fk_*_member`.

## 3. Global id-token rules (all tables)

| Old pattern | New | Examples |
|---|---|---|
| `ID_Film` / `ID_Saal` / `ID_Special` | `film_id` / `hall_id` / `special_id` | FKs + PKs |
| `ID_Auffuehrung` / `ID_Reservierung` | `screening_id` / `reservation_id` | FKs + PKs |
| `ID_Gutschein` / `ID_Snack` / `ID_Klasse` | `voucher_id` / `snack_id` / `seat_class_id` | |
| `ID_Rolle` / `ID_Person` / `ID_Wiki` | `role_id` / `person_id` / `wiki_id` | |
| `ID_Gruppe` / `ID_Kollektion` / `ID_Department` | `group_id` / `collection_id` / `department_id` | |
| `ID_Instance` / `ID_Organization` / `ID_Edition` | `instance_id` / `organization_id` / `edition_id` | |
| `ID_KassenSession` / `ID_KassenTransaktion` | `pos_session_id` / `transaction_id` | |
| `ID_Zeiterfassung` / `ID_DiningTable` / `ID_Praemie` | `time_entry_id` / `dining_table_id` / `reward_id` | |
| `ID_Ersteller` / `ID_ErstelltVon` | `creator_member_id` / `created_by_member_id` | |
| single-table PK tokens (`ID_Zahlung`, `ID_Rechnung`, `ID_Mail`, `ID_Mitarbeiter`, `ID_Stufe`, `ID_Punkt`, `ID_Regel`, `ID_Sperre`, `ID_Abo`, `ID_Journal`, ...) | `id` | e.g. `payments.id` |
| bare `ID` PK (on `specials`, `snacks`, `vouchers`, `webhooks`, `webhook_queue`, `webhook_logs`, `api_access_logs`, `api_idempotency`, `contact_requests`, `news`, `mail_outbox`) | `id` | statement-scoped |

## 4. Column mapping — core tables (excerpt of the global token map)

Global tokens (identical target in every table): `Name→name`, `Titel→title`,
`Beschreibung→description`, `Aktiv→is_active`, `Status→status`, `Preis→price`,
`Typ→type`, `Kategorie→category`, `Sprache→language`, `Format→format`,
`Saison→season`, `Zielgruppe→target_group`, `Farbe→color_hex`,
`Formate→formats`, `Rolle→role`, `Reihe→seat_row`, `Spalte→seat_column`,
`Sitztyp→seat_type`, `PaarGruppe→pair_group`, `Anzahl→quantity`,
`Datum→date`, `Uhrzeit→screening_time`, `Wert→value`, `Schlüssel→key_name`,
`Erstellt`/`ErstelltAm`/`CreatedAt`/`Zeit` → `created_at`,
`GeaendertAm→updated_at`, `GueltigBis→valid_until`, `GueltigVon→valid_from`,
`StartDatum→start_date`, `EndDatum→end_date`, `Notiz→note`, `Code→code`,
`Email→email`, `IP→ip_address`, `Erfolg→success`, `Betrag→amount`,
`Waehrung→currency`, `Land→country`, `Bezeichnung→label`,
`Sortierung→sort_order`, `Recht→permission`, `Quelle→source`, `Modell→model`,
`Endpunkt→endpoint`, `Empfaenger→recipient`, `Betreff→subject`,
`RechnungsNummer→invoice_number`, `BuchungsNummer→booking_number`,
`KundenNummer→customer_number`, `PersonalNummer→employee_number`.

Table-specific tokens (excerpt):

| Table | Old → New |
|---|---|
| `films` | `TitelEn→title_en`, `BeschreibungEn→description_en`, `FSK→age_rating`, `Laenge→duration`, `LogenPreis→loge_price`, `Premiere→premiere_date`, `Trailer→trailer_url`, `TrailerEnUrl→trailer_en_url`, `PosterUrl→poster_url`, `Erscheinungsjahr→release_year`, `Regisseur→director`, `ImdbId→imdb_id`, `GenreEn→genre_en` |
| `screenings` | `ID_Auffuehrung→screening_id`, `Datum→date`, `Uhrzeit→screening_time`, `ID_Saal→hall_id`, `ID_Film→film_id`, `ID_Special→special_id`, `ID_Edition→edition_id` |
| `reservations` | `ID_Reservierung→id`, `ID_Auffuehrung→screening_id`, `ID_Benutzer→member_id`, `Anzahl→quantity`, `GesamtPreis→total_price`, `ID_Gutschein→voucher_id`, `BuchungsNummer→booking_number`, `QrHash→qr_hash`, `GeaendertAm→updated_at`, `RecordMode→record_mode` |
| `vouchers` | `EingeloestAm→redeemed_at`, `ErstelltAm→created_at`, `ID_Reservierung→reservation_id`, `TemplateKey→template_key` |
| `snacks` | `Groesse→size_label`, `VolumenMl→volume_ml`, `GewichtG→weight_grams`, `Allergene→allergens`, `Kombifaehig→combinable`, `NameEn→name_en`, `DescriptionDe/En→description_de/en` |
| `reviews` (gaestebuch) | `Bewertung→rating`, `Erstellt→created_at`, `ID_Film→film_id`, `ID_Benutzer→member_id` (cols `mail`, `text`, `name` stay — already English) |
| `configurations` | `Schlüssel→key_name`, `Wert→value`, `Beschreibung→description` |
| `pos_transactions` | `ID_KassenSession→pos_session_id`, `ID_KassenTransaktion→id`, `ID_Benutzer→member_id`, `BetragBrutto→gross_amount`, `BetragNetto→net_amount`, `BetragUst→tax_amount`, `UStProzent→tax_percent`, `Waehrung→currency`, `ErstelltAm→created_at` |
| `pos_payments` | `Zahlungsart→payment_method`, `Gegeben→amount_given`, `Rueckgeld→change_returned`, `TerminalRef→terminal_ref`, `Zeit→created_at` |
| `payments` | `ID_Zahlung→id`, `Anbieter→provider`, `Modus→mode`, `TransaktionId→transaction_id`, `Grund→reason`, `Zeit→created_at` |
| `invoices` | `ID_Rechnung→id`, `RechnungsNummer→invoice_number`, `BetragNetto→net_amount`, `BetragUst→tax_amount`, `BetragBrutto→gross_amount`, `PdfPfad→pdf_path`, `Datum→date`, `Erstellt→created_at` |
| `employees` | `ID_Mitarbeiter→id`, `ID_Benutzer→member_id`, `PersonalNummer→employee_number`, `Abteilung→department`, `ID_ErstelltVon→created_by_member_id`, `Erstellt→created_at` |
| `roles` / `role_permissions` / `member_roles` | `ID_Rolle→role_id`, `Schluessel→key_name`, `Bezeichnung→label`, `Sortierung→sort_order`, `Recht→permission`, `ID_Benutzer→member_id`, `Quelle→source`, `SeitAm→assigned_at` |
| Rev. 84/85 tables (PascalCase → snake_case) | `Category→category`, `Description→description`, `Allergens→allergens`, `InSeat→in_seat`, `Active→is_active`, `SortOrder→sort_order`, `GlassIcon→glass_icon`, `FilmPairing→film_pairing`, `TastingNotes→tasting_notes`, `PickupSlot→pickup_slot`, `ItemsJson→items_json`, `Total→total`, `GuestName→guest_name`, `PartySize→party_size`, `SlotStart→slot_start`, `SlotEnd→slot_end`, `RecordMode→record_mode`, `HolidayDate→holiday_date`, `ServiceDate→service_date`, `DistributedAt→distributed_at`, `LabelDe/LabelEn→label_de/label_en`, `RequiresHallTech→requires_hall_tech`, `EditionKey→edition_key`, `ServiceType→service_type`, `InstanceKey→instance_key`, `EndpointKey→endpoint_key`, `BaseUrl→base_url`, `AuthMethod→auth_method`, `SecretEnvVar→secret_env_var`, `TimeoutMs→timeout_ms`, `IsActive→is_active`, `IsDefault→is_default`, `ConfigJson→config_json`, `ImdbId→imdb_id`, `RuntimeMin→runtime_min`, `OriginalTitle→original_title`, `Sku→sku`, `Qty→qty`, `UnitPrice→unit_price`, `OrderNumber→order_number`, `CustomerNumber→customer_number`, `ContactEmail→contact_email`, `AddressJson→address_json`, `VatId→vat_id`, `TemplateKey→template_key`, `BodyHtml→body_html`, `BrandColor→brand_color`, `LogoSvgPath→logo_svg_path`, `PlaceholdersJson→placeholders_json`, `Von/Bis→date_from/date_to` |

## 5. Index & constraint renaming scheme

- Foreign keys: `FK_<OldTable>_<OldRef>` → `fk_<newtable>_<newref>`
  (e.g. `FK_Reservierung_Benutzer` → `fk_reservation_member`).
- Unique keys: `UQ_<Old>_<Cols>` → `uq_<new>_<cols>`
  (e.g. `UQ_Benutzer_Email` → `uq_member_email`).
- Indexes: `IDX_<Old>_<Cols>` → `idx_<new>_<cols>`
  (e.g. `IDX_Reservierung_Status_GeaendertAm` → `idx_reservation_status_updated_at`).
- All information_schema guards (`TABLE_SCHEMA`, `TABLE_NAME`,
  `COLUMN_NAME`, `CONSTRAINT_NAME`, `INDEX_NAME`) were updated to the new names;
  the guarded idempotent ALTER blocks stay fully functional.

## 6. Intentionally unchanged (data, not schema identifiers)

- **Enum values** (semantic data): `'kunde'`, `'mitarbeiter'`, `'mgmt'`,
  `'reserviert'`, `'getraenk'`, `'suesse'`, `'lokal'`, `'ldap'`, `'gross'`,
  `'klein'`, `'imax'`, `'lounge'`, `'club'`, `'DE'`, `'OV'`, weekdays `'mo'…'so'`.
- **`configurations.key_name` values** (e.g. `paar_zuschlag`, `ki_aktiv`,
  `mitglied_preis_monat`, `ust_land`): runtime configuration keys read by
  `konfiguration('<key>')` — only the *column* was renamed
  (`Schlüssel→key_name`, `Wert→value`, `Beschreibung→description`); the key
  strings are unchanged so existing config rows keep working.
- **German UI text** (via `__t('Deutsch','English')`), hall colour names
  (Rot, Blau, …) and seed content strings.

## 7. Verification notes

- `bash -n` clean on all touched shell scripts.
- `app/sql/cinehausdb.sql`: 0 residual German back-ticked identifiers;
  90 CREATE TABLE statements (unchanged count), 771 `;` delimiters (unchanged),
  guarded idempotent ALTER blocks preserved.
- `php -l` and `docker compose config` were NOT available in the migration
  environment (no PHP/Docker binaries on the workstation shell) — run them on
  the target host before starting the stack: `UNVERIFIED` locally.
- Recommended host-side gates: `php -l` sweep, `docker compose -f
  docker-compose.dev.yml config -q`, `bash dev_and_test/tests/quality_gate.sh`.
