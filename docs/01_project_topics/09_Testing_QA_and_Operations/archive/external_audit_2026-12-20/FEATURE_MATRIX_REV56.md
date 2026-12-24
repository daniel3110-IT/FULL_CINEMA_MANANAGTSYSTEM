# FEATURE_MATRIX_REV56 — Feature status after Rev. 56 (20 Dec 2026)

> **Status:** current · Companion to `../IMPLEMENTATION_STATUS.md` (sections 1-11).
> Legend: **DONE** · **DONE (core)** · **PARTIAL** · **OPEN**

## 1. Core platform (pre-Rev. 53, verified)

| # | Feature | Status | Note |
|---|---|---|---|
| F-01 | Film program | DONE | active films, premieres flagged |
| F-02 | Seat map and booking | DONE | raced fixed by Rev. 53 seat holds; UNIQUE remains DB guard |
| F-03 | Showtime scheduling / Gantt | DONE | conflict detection |
| F-04 | POS / concessions | DONE | 70+ snack items incl. bar/finger food |
| F-05 | Combo builder | DONE | `?modus=combo`, server-side validation |
| F-06 | Voucher engine | DONE | crypto codes, conditional UPDATE redeem |
| F-07 | Payment abstraction | DONE | paypal/stripe/kreditkarte/offline, simulation + live |
| F-08 | PDF invoices (par. 14 UStG) | DONE | pure-PHP PdfWriter |
| F-09 | E-mail layer | DONE | php/smtp/simulation + MailOutbox |
| F-10 | User accounts | DONE | argon2id, session hardening |
| F-11 | Membership program | DONE | monthly/yearly, default 15 % discount |
| F-12 | Admin dashboard and statistics | DONE | KPI cards + inline SVG |
| F-13 | Management interface | DONE | `verwaltung_bereiche` JSON |
| F-14 | RBAC | DONE | 8 roles + global admin, LDAP JIT |
| F-15 | AI chat / RAG widget | DONE | admin-configured endpoint |
| F-16 | News CMS | DONE | active flag, expiry, RSS |
| F-17 | Film archive | DONE | classic badge, franchises, filters |
| F-18 | Reviews / ratings | DONE | moderation workflow |
| F-19 | Photo gallery | DONE | admin CRUD + public gallery |
| F-20 | i18n DE/EN | DONE | `__t()` wrapper |
| F-21 | REST API v1 | DONE | 26 endpoint cases; header token only |
| F-22 | LDAP / Nextcloud | DONE | graceful degradation |
| F-23 | Security headers | DONE | HSTS/CSP optional |
| F-24 | POS window `admin_pos` | PARTIAL | read-only KPI window |
| F-27 | Webhook pipeline | DONE | cron worker + admin queue UI (Rev. 53) |
| F-32 | Opening hours footer | DONE | config text |
| F-33 | Seasonal specials | DONE | badges, target groups |
| F-36 | Accessibility page | DONE | skip-link, focus states |
| F-37 | Guest book | DONE | FK film/user |
| F-38 | Knowledge base (RAG) | DONE | WikiArtikel + KiChunk |
| F-40 | Image optimization | DONE | WebP sidecars |
| F-41 | Audit log | DONE | AenderungsLog |

## 2. SaaS extensions (Rev. 53-56)

| ID | Extension | Status | Implemented in | Notes |
|---|---|---|---|---|
| SF-1 | Dynamic pricing engine | DONE (core) | Rev. 53 | `Preisregel` + `includes/pricing_rules.php` + `admin_pricing_rules`; 3 seed rules; specificity ordering |
| SF-2 | QR e-ticket | DONE | Rev. 53 + 54 | signed payload `Reservierung.QrHash` (HMAC); scan page `admin_scan` (`tickets.scan`) manual paste |
| SF-3 | AI demand forecasting | REMOVED (Rev. 57) | — | removed in the single-tenant cleanup |
| SF-4 | Loyalty points engine | DONE | Rev. 53 + 55 | earn (`punkte_gutschrift`), redeem at checkout (`loyalty_redeem`, `punkte_abzug`), `admin_loyalty` |
| SF-5 | Multi-tenant white-label | REMOVED (Rev. 57) | — | single-tenant deployment; `Mandant`, `includes/tenant.php`, `admin_tenant` deleted |
| SF-6 | Analytics dashboard | REMOVED (Rev. 57) | — | removed in the single-tenant cleanup |
| SF-7 | Staff shift management | REMOVED (Rev. 57) | — | removed in the single-tenant cleanup |

## 3. Hardening / hygiene (Rev. 53-56)

| Item | Status | Note |
|---|---|---|
| Seat-hold race fix | DONE | Rev. 53 `Sitzsperre` 5 min |
| Money columns DECIMAL | DONE | Rev. 53 ALTERs + Rev. 54 base CREATE TABLE |
| API `?token=` rejection | DONE | Rev. 53 401 `query_token_deprecated` |
| Hot-path indexes | DONE | `IDX_Auffuehrung_Datum` (53), `IDX_Reservierung_Status_GeaendertAm` (54) |
| Guideline docs | DONE | Rev. 54: SECURITY_AUDIT, TESTING_AND_QA, LANGUAGE_AND_RBAC_GOVERNANCE |
| 404 branch design-system fix | DONE | Rev. 54 `ch-stack` |
| CSS breakpoints + print | DONE | Rev. 55 layout/cinehaus |
| components.css hex scan | DONE | 0 hardcoded hex colors |

## 4. Open items

| Item | Status | Note |
|---|---|---|
| WOFF2 font subset | OPEN | 520 KB TTF still served |
| POS sales / cash module | OPEN | POS window read-only |
| Tenant data isolation (`mandant_id` FKs, `tenant_scope()`) | REMOVED (Rev. 57) | multi-tenancy deleted; single-tenant only |
| POS shift selector / shift attribution in bookings | REMOVED (Rev. 57) | `Reservierung.ID_Schicht` and `Schicht` removed |
| Loyalty refund clawback | OPEN | earn/redeem only |
| Camera QR scanning | OPEN | manual payload paste only |
