# Rev. 85 — 02_SCHEMA_MIGRATION_DIFF.md (Deliverable 3: DB Schema & Migration Diff)

> All changes appended to the SINGLE guarded app/sql/cinehausdb.sql (CREATE TABLE IF NOT EXISTS +
> information_schema-guarded ALTER; root import; app user DML-only). New identifiers ENGLISH.
> Existing German columns stay (AGENT.md §9.1). Bilingual = additive *De/*En. Idempotent re-run = 0 changes.

## 1. NEW tables (English canonical)
### IAM / RBAC
- Department(ID_Department TINYINT UNSIGNED PK, Schluessel VARCHAR(60) UNIQUE [=LDAP cn],
  LabelDe VARCHAR(80), LabelEn VARCHAR(80), DescriptionDe VARCHAR(255), DescriptionEn VARCHAR(255),
  Sortierung TINYINT). 6 rows (the 6 area groups).
- DepartmentRecht(ID_Department TINYINT FK->Department ON DELETE CASCADE, Recht VARCHAR(60),
  PK(ID_Department,Recht)). Department-inherited permissions (union engine).
### Multi-instance integration hub
- ServiceIntegrationInstance(ID_Instance INT UNSIGNED PK AI, ServiceType ENUM('nextcloud','dolibarr',
  'invoiceninja','mail','teamchat','ldap','imdb'), InstanceKey VARCHAR(60) UNIQUE, LabelDe VARCHAR(80),
  LabelEn VARCHAR(80), Deployment ENUM('local','cloud') DEFAULT 'local', IsActive TINYINT(1) DEFAULT 1,
  IsDefault TINYINT(1) DEFAULT 0, ConfigJson TEXT, CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP).
- ServiceEndpoint(ID_Endpoint INT PK AI, ID_Instance INT FK->ServiceIntegrationInstance ON DELETE CASCADE,
  EndpointKey VARCHAR(60), BaseUrl VARCHAR(255), AuthMethod ENUM('none','api_key','bearer','basic','oauth2'),
  SecretEnvVar VARCHAR(80) [ENV NAME ONLY, never value], TimeoutMs INT DEFAULT 3000, IsActive TINYINT(1),
  UNIQUE(ID_Instance,EndpointKey)).
- ServiceSyncLog(ID_Log BIGINT PK AI, ID_Instance INT FK, Direction ENUM('pull','push'),
  Status ENUM('ok','error','skipped'), Detail TEXT, CreatedAt DATETIME).
### Catalog / content
- ImdbRecord(ID_Imdb INT PK AI, ImdbId VARCHAR(20) UNIQUE [tt...], TitleDe VARCHAR(160), TitleEn VARCHAR(160),
  OriginalTitle VARCHAR(160), Year SMALLINT, Rated VARCHAR(10), RuntimeMin SMALLINT, GenreDe JSON, GenreEn JSON,
  Director VARCHAR(120), CastJson JSON, PlotDe TEXT, PlotEn TEXT, PosterUrl VARCHAR(255),
  Rating DECIMAL(3,1), Metascore TINYINT, ID_Film BIGINT FK->Film NULL ON DELETE SET NULL).
- ShowtimeEdition(ID_Edition INT PK AI, EditionKey VARCHAR(20) UNIQUE [2d_de,ov,omu,omeu,hoerfilm,cc,3d,4d,imax,atmos],
  LabelDe VARCHAR(60), LabelEn VARCHAR(60), DescriptionDe VARCHAR(255), DescriptionEn VARCHAR(255),
  RequiresHallTech VARCHAR(40) NULL [compatibility guard], Sortierung TINYINT).
- FanShopItem(ID_Item INT PK AI, Sku VARCHAR(40) UNIQUE,
  Category ENUM('apparel','collectibles','posters','drinkware','toys','giftcards','accessories'),
  NameDe VARCHAR(160), NameEn VARCHAR(160), DescriptionDe TEXT, DescriptionEn TEXT, Price DECIMAL(8,2),
  Stock INT DEFAULT 0, ImageUrl VARCHAR(255), DietaryJson JSON NULL, IsActive TINYINT(1),
  ID_DolibarrProduct VARCHAR(40) NULL).
- FanShopOrder(ID_Order BIGINT PK AI, OrderNumber VARCHAR(30) UNIQUE, ID_Benutzer BIGINT FK->Benutzer,
  Status ENUM('open','paid','cancelled','fulfilled') DEFAULT 'open', Total DECIMAL(10,2),
  RecordMode ENUM('prod','dev','sim') DEFAULT 'prod', CreatedAt DATETIME).
- FanShopOrderItem(ID_Pos BIGINT PK AI, ID_Order BIGINT FK->FanShopOrder ON DELETE CASCADE,
  ID_Item INT FK->FanShopItem, Qty INT, UnitPrice DECIMAL(8,2)).
- DocumentTemplate(ID_Template INT PK AI, TemplateKey VARCHAR(60), Kind ENUM('booking','invoice','voucher',
  'receipt','email'), Locale ENUM('de','en'), Name VARCHAR(120), Subject VARCHAR(200), BodyHtml MEDIUMTEXT,
  BrandColor VARCHAR(7) DEFAULT '#FF2A5F', LogoSvgPath VARCHAR(255), PlaceholdersJson JSON, IsActive TINYINT(1),
  UNIQUE(TemplateKey,Locale)). Placeholders: {{customerName}},{{organizationName}},{{invoiceNumber}},
  {{voucherCode}},{{qrCode}},{{vatBreakdown}},{{bookingNumber}},{{showtime}},{{hall}},{{seats}},{{total}}.
- Organization(ID_Organization INT PK AI, CustomerNumber VARCHAR(20) UNIQUE, Name VARCHAR(160),
  Kind ENUM('b2b','school','private') DEFAULT 'b2b', ContactEmail VARCHAR(254), Phone VARCHAR(40),
  AddressJson JSON, VatId VARCHAR(40), ID_DolibarrThirdparty VARCHAR(40) NULL, IsActive TINYINT(1)).

## 2. ALTER existing tables (guarded)
- PersonalRolle: ADD ID_Department TINYINT UNSIGNED NULL FK->Department, ADD LabelDe VARCHAR(80),
  ADD LabelEn VARCHAR(80), ADD DescriptionDe VARCHAR(255), ADD DescriptionEn VARCHAR(255).
  (Keep ID_Rolle/Schluessel/Bezeichnung/Sortierung. Remap legacy IDs 1-8 into the 60-role set; seed 1-60.)
- Benutzer: ADD ID_Organization INT NULL FK->Organization ON DELETE SET NULL,
  ADD PreferredLocale ENUM('de','en') NULL DEFAULT 'de'. (LdapUid/AuthQuelle/AccountMode already exist.)
- Saal: ADD DescriptionDe VARCHAR(255), ADD DescriptionEn VARCHAR(255),
  ADD TechFeatures SET('2d','3d','imax','dolby_atmos','dolby_vision','4dx','dbox','hearing_loop',
  'audio_description','closed_caption') NULL. (Typ/Formate stay; halls 10-15 exist Rev84.)
- Auffuehrung: ADD ID_Edition INT NULL FK->ShowtimeEdition ON DELETE SET NULL, ADD INDEX IDX_Auffuehrung_Edition.
- Film: ADD ImdbId VARCHAR(20) NULL, ADD OriginalTitle VARCHAR(160) NULL, ADD Rated VARCHAR(10) NULL,
  ADD GenreEn JSON NULL. (TitelEn/BeschreibungEn/Sprache/Premiere exist.)
- Special: ADD NameEn VARCHAR(100) NULL, ADD BeschreibungEn TEXT NULL.
- Sitzklasse: ADD NameEn VARCHAR(30) NULL.
- Snack: ADD DescriptionDe VARCHAR(255) NULL, ADD DescriptionEn VARCHAR(255) NULL,
  ADD DietaryJson JSON NULL, ADD AllergenJson JSON NULL. (NameEn exists.)
- MenuItem: ADD DietaryJson JSON NULL, ADD AllergenJson JSON NULL. (NameEn/DescriptionEn exist.)
- BarDrink: ADD DietaryJson JSON NULL, ADD AllergenJson JSON NULL. (NameEn/TastingNotesEn exist.)
- Gutschein: ADD TemplateKey VARCHAR(60) NULL (links DocumentTemplate kind=voucher).
- Rechnung: ADD TemplateKey VARCHAR(60) NULL, ADD Locale ENUM('de','en') DEFAULT 'de'.
- Reservierung: ADD TemplateKey VARCHAR(60) NULL (booking confirmation template).

## 3. Permission union engine (Deliverable 3/4)
- rechte_laden() extended: SELECT DISTINCT Recht FROM (role permissions via MitarbeiterRolle->RolleRecht)
  UNION (department permissions via MitarbeiterRolle->PersonalRolle.ID_Department->DepartmentRecht).
- hat_recht(): mgmt short-circuit unchanged; super_admin maps to Rolle='mgmt' (D-85-05).
- New permission keys (English): iam.manage, services.manage, fanshop.manage, fanshop.use,
  templates.manage, imdb.manage, halltech.manage, organization.manage, edition.manage.
- seiten_recht_map() additions: admin_iam=>iam.manage, admin_services=>services.manage,
  admin_fanshop=>fanshop.manage, admin_templates=>templates.manage, admin_halltech=>halltech.manage,
  admin_organizations=>organization.manage, admin_imdb=>imdb.manage. route_guard fail-closed unchanged.

## 4. Seeds (guarded INSERT IGNORE, fixed ID bands — see 04)
- Department IDs 1-6; PersonalRolle IDs 1-60 (Schluessel = LDAP cn); DepartmentRecht + RolleRecht bindings.
- ShowtimeEdition IDs 1-10; DocumentTemplate (booking/invoice/voucher/receipt/email x de/en = 10 rows).
- ServiceIntegrationInstance default LOCAL rows (nextcloud/dolibarr/invoiceninja/mail/teamchat/ldap) +
  ServiceEndpoint (BaseUrl container DNS, SecretEnvVar names). Cloud rows = templates IsActive=0 (D-85-10).

## 5. REMOVE / purge (data + filesystem)
- UPDATE Benutzer SET PassHash='!ldap', AuthQuelle='ldap' WHERE Rolle IN('mgmt','mitarbeiter')
  AND LdapUid IS NOT NULL (zero local staff hashes; keep cinewebadmin + kunde local).
- Delete legacy local staff seed rows (bands) replaced by LDAP-only fixtures.
- Filesystem purge list in 01_AUDIT_AND_GAP.md §9 (legacy SQL migrations, credential stubs, stray dirs,
  runtime artifacts, superseded plans -> docs/archive/). NO drop of existing German columns (backward compat).

## 6. Migration safety
- Single file, guarded; re-import idempotent (AC: second import = 0 schema changes, 0 dup rows).
- FK order: Department before PersonalRolle ALTER; Organization before Benutzer ALTER; ShowtimeEdition
  before Auffuehrung ALTER; ServiceIntegrationInstance before ServiceEndpoint; Film before ImdbRecord FK.
- Rollback: dev_and_test/tes_seed/backup.php snapshot before import (S14 pattern); restore_cinehaus.sh checksum-verified.
