# 04 · Seed Data, Vouchers & Feature Defaults (fictional test data)

> Extracted from `test_credentials.md` §1–§12 (Rev. 60C).

## Seed commands (idempotent, fixed ID ranges)

```bash
php dev_and_test/tes_seed/seed_all.php      # users 100–105 (+ "Test"), staff/members via seed_personal.php,
                               # bookings 9001–9099, vouchers 8001–8003, guestbook, 150 dashboard
                               # records, news, catalog, knowledge base; chain also runs
                               # seed_bulk.php (admin ID 160, 6 named staff 170–175,
                               # 20 members 180–199, ~440 bulk records).
php dev_and_test/tes_seed/seed_sim_test_data.php   # optional payment + receipt sim records
php dev_and_test/tes_seed/seed_synthetic.php       # IDs 50000–79999 (password Synthetic#2026!)
```

SQL-only path (no PHP CLI): `app/sql/00_setup_db_und_benutzer.sql` →
`cinehausdb.sql` → `01_seed_konten.sql` → `02_seed_bulk.sql`.

## Test vouchers

| Code | Type |
|---|---|
| `CH-TEST01-BETRAG` | Fixed-amount voucher |
| `CH-TEST02-PROZENT` | Percentage voucher |
| `CH-TEST03-OFFEN` | Open/unredeemed |

## Payment simulator cards (Luhn-valid fakes)

| Card number | Scenario |
|---|---|
| `4242 4242 4242 4242` (or fresh 4242…/5555… numbers) | Payment succeeds |
| Ends on `0002` (e.g. `4000 0000 0000 0002`) | Declined — insufficient funds |

Mock services: PayPal 8181, Stripe 8182, credit card 8183 (Luhn), mail 8184 (SMTP 2525).

## Dynamic pricing rules (`Preisregel`) — seeded defaults

| Rule | Effect on Standard 8.50 € |
|---|---|
| Weekend surcharge Saturday (+20%) | 10.20 € |
| Weekend surcharge Sunday (+20%) | 10.20 € |
| Late-night surcharge (22:00–23:59, +10%) | 9.35 € |

Admin CRUD: `?seite=admin_pricing_rules` (`pricing.manage`).

## Loyalty points (`TreuePunkte`)

- Defaults: `loyalty_points_per_euro = 10`, `loyalty_euro_per_100_points = 5.00`
- Booking of 20.00 € grants 200 points; redemption at combo checkout (min. 100 pts).
- Admin: `?seite=admin_loyalty` (`loyalty.manage`).

## Seat hold (Sitzsperre)

- 5-minute pessimistic lock; table `Sitzsperre` (ID_Auffuehrung, Reihe, Spalte, ID_Benutzer, Erstellt).
- Helpers: `app/includes/seats_lock.php` — `sitz_sperren()`, `sitz_entsperren()`,
  `gesperrte_sitze_holen()`, `sitzsperren_bereinigen()`.
- Inspect: `SELECT * FROM Sitzsperre WHERE ID_Auffuehrung = <id>;`

## QR e-ticket (`Reservierung.QrHash`)

Signed JSON `{"p":"{…}","h":"<hmac-sha256>"}` — key `KINO_SECRET_KEY` (fail-closed without it),
validity 24 h. Scan page: `?seite=admin_scan` (`tickets.scan`).

## Rev. 55/56 test helpers

| Item | Command / route |
|---|---|
| KPI aggregation | `php dev_and_test/tes_seed/aggregate_kpi.php --all` (fills `TagesKPI`) |
| Analytics | `?seite=admin_analytics` (`analytics.view`) |
| Forecasting | `?seite=admin_forecasting` (`forecasting.view`) |
| Tenant admin | `?seite=admin_tenant` (`tenant.manage`); default tenant ID 1 `CINEHAUS` |
| Shifts | `?seite=admin_shifts` (`shifts.manage`); active check `SELECT * FROM Schicht WHERE Status = 'aktiv'` |
| Archive seed | `app/sql/05_archive_seed_users.sql`, `04_archive_seed_films.sql` |
| Media seed | `app/sql/08_seed_media_and_test.sql` (films 100–108, screenings 200–217) |

## API smoke snippets

```bash
curl -s -o /dev/null -w '%{http_code}\n' 'http://localhost:8081/app/api/index.php?endpunkt=health&token=xyz'  # 401
curl -s -H "X-API-Token: $KINO_API_TOKEN" 'http://localhost:8081/app/api/index.php?endpunkt=health'
```

## Rev. 63 — Expanded member & catalog seed data (fictional)

| Item | Value |
|---|---|
| Schema block | `app/sql/cinehausdb.sql` (Rev. 63: 12 tables, 10 `Benutzer` columns, tier/reward seeds) |
| Member seed (150+) | `php dev_and_test/tes_seed/seed_members_expanded.php` — IDs 2001–2150, password `Kunde#2026x` |
| Movie catalog (22) | `php dev_and_test/tes_seed/seed_movies_2026.php` — Film IDs 401–422 + showtimes |
| Archive/collections | `php dev_and_test/tes_seed/seed_archive_collections.php` — Film 501–530 + 8 collections |

Documented member logins (see root `test_credentials.md` §13): `standard.mitglied@example.org` ·
`vip.mitglied@example.org` · `platinum.mitglied@example.org` · `minor.mitglied@example.org` ·
`expired.mitglied@example.org` · `inactive.mitglied@example.org` — all password `Kunde#2026x`;
generic `mitglied2007@example.org` … `mitglied2150@example.org`.
Loyalty tiers: `SELECT * FROM TreueStufe;` · group codes: `SELECT Code, Status FROM GruppenBuchung;`
