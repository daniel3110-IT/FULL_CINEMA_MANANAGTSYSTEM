# CODE_METRICS — Measured inventory (Rev. 56, 20 Dec 2026)

> **Status:** measured · **Method:** python glob/regex over the working tree (no `.git`), 20.12.2026.

## 1. Code and content

| Metric | Value |
|---|---:|
| PHP files (`kino/**/*.php`) | 241 (Rev. 57) |
| PHP lines (`kino/**/*.php`) | 30 206 + Rev. 57 removals (17 files deleted) |
| Routes (`enum Seite` cases, `kino/index.php`) | 58 (Rev. 57) |
| REST API endpoint cases (`kino/api/index.php`) | 26 |
| Database tables (`CREATE TABLE IF NOT EXISTS`, unique) | 42 (Rev. 57) |
| Controllers (`kino/controllers/*.php`) | 54 (Rev. 57) |
| Views (`kino/views/*.php`) | 53 (Rev. 57) |
| Pages (`kino/pages/*.php`) | 55 (Rev. 57) |
| Includes (`kino/includes/*.php`) | 42 (Rev. 57) |
| CLI scripts (`kino/cli/*.php`) | 24 (Rev. 57) |
| Tools (`kino/tools/*.php`) | 6 |
| Test assets (`dev_and_test/tests/*`) | 37 |
| Markdown docs (`docs/**/*.md`) | 399 |
| Guideline docs (`docs/architecture/guidelines/*.md`) | 10 |

## 2. Tables (42 — Rev. 57)

AenderungsLog, ApiIdempotenz, ApiZugriff, Auffuehrung, Benutzer, CastCrew, ChatNachricht, Film, FilmCastCrew, FilmReihe, Gutschein, KiChunk, KiLog, Konfiguration, KontaktAnfrage, LoginVersuch, MailOutbox, Mitarbeiter, MitarbeiterRolle, MitgliedAbo, News, PersonalRolle, Platz, Preisregel, Rechnung, Res_beinh_Platz, Res_position, Reservierung, RolleRecht, Saal, Sitzklasse, Sitzsperre, Snack, Special, SpecialCastCrew, TreuePunkte, Webhook, WebhookLog, WebhookQueue, WikiArtikel, Zahlung, gaestebuch

## 3. Routes (58 — Rev. 57)

home, program, archive, seating_chart, reservation, screening, seats, reservation_ticket, write_review, reviews, imprint, privacy, register, login, logout, account, specials, deals, vouchers, snacks, combo, film, accessibility, gallery, admin_films_archiv, admin_snacks, admin_specials, admin_vouchers, admin_films, admin_schedule, admin_reservations, admin_users, admin_guestbook, admin_employees, management, admin_nextcloud, admin_api_view, admin_containers, admin_pos, admin_statistics, news, admin_news, admin_ai, admin_knowledge, admin_api, admin_panel, admin_timeline, admin_gallery, admin_pricing_rules, admin_loyalty, admin_webhooks, admin_scan, admin_receipts, admin_system, chat_status, chat_send, chat_vorschlaege, chat_kontakt

## 4. Rev. 53-56 increments (delta)

| Rev. | Added tables | Added routes | Added includes |
|---|---|---|---|
| 53 | Sitzsperre, Preisregel, TreuePunkte | admin_pricing_rules, admin_loyalty, admin_webhooks | seats_lock, pricing_rules, loyalty, qr_ticket |
| 54 | - (index only) | admin_scan | - |
| 55 | TagesKPI, Prognose | admin_analytics, admin_forecasting | analytics, forecasting |
| 56 | ~~Mandant, Schicht~~ (removed Rev. 57) | ~~admin_tenant, admin_shifts~~ (removed Rev. 57) | ~~tenant, shifts~~ (removed Rev. 57) |
| 57 | −Mandant, −Schicht, −Prognose, −TagesKPI | −admin_tenant, −admin_shifts, −admin_forecasting, −admin_analytics | −tenant, −shifts, −analytics, −forecasting (single-tenant cleanup) |
