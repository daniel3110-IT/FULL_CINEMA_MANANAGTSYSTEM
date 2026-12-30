# REST API v1 — Complete Documentation (Rev. 45)

> Implementation: `app/api/index.php` · Machine-readable spec:
> `app/api/openapi.yaml` (v1.5.0, Stand 15.12.2026) · Admin interface:
> Website → Administration → "API & Sync" (`admin_api.php`)
>
> **Versioning note (Rev. 45):** This document describes the **implemented v1** API
> (`app/api/openapi.yaml`). `docs/reference/openapi/cinehaus-api-v2.yaml` is the
> **target v2 specification — not implemented**.
>
> Rev. 44/45: endpoints `archiv`/`archive` (archive filters) and the remaining v1
> routes (`zahlungen`, `rechnungen`, `mitglieder`, `security`, `icons`,
> `ldap_gruppen`, `ldap_benutzer`, `nc_dateien`, `nc_kalender`) documented —
> 21 endpoints, verified against `app/api/index.php`.

## 1. Basics

| Property | Value |
|---|---|
| Base URL | Container-Root: `http://<host>/api/index.php` (Dev `http://localhost:8081/api/index.php`, Prod Port 8090) |
| Method | **GET** only (otherwise 405) |
| Call style | `?endpunkt=<name>` or PATH_INFO (`/v1/filme`) |
| Authentication | Header `X-API-Token: <token>` (production) or `?token=<token>` (tests only) |
| Token source | Env variable whose **name** is stored in configuration `api_token_env` (default `KINO_API_TOKEN`); the value is never stored in the DB |
| Rate limit | 300 requests/minute per IP (table `ApiZugriff`, every request is logged) |
| Response format | JSON (UTF-8), date-time fields as ISO-8601 |
| Error format | `{"fehler": "<message>", "code": <http-status>}` |

### Status codes

| Code | Meaning |
|---|---|
| 200 | OK |
| 400 | Parameter missing/invalid (e.g. `film` without `id`) |
| 401 | Token missing or invalid |
| 404 | Unknown endpoint / film not found |
| 405 | Non-GET method |
| 429 | Rate limit exceeded |
| 503 | API not configured (env variable missing) |

## 2. Endpoints (21 — Stand Rev. 45)

### 2.1 `health` — connection test
Parameters: none. Response: `{"status":"ok","version":"v1","Zeit":"…"}`.
Example: `curl -H "X-API-Token: $T" "$API?endpunkt=health"`

### 2.2 `filme` — active film program
All active films (ID, title, genre, FSK rating, runtime, prices, format, language,
premiere), sorted by title.

### 2.3a v1.x path variants *(Rev. 45, G7-06)*

Für Partner/Kassen sind drei Pfad-Varianten dazugekommen (Query-Form `?endpunkt=v1/…` und PATH_INFO):

| Aufruf | Verhalten |
|---|---|
| `GET /v1/archiv/{reihe}` (auch `archive`) | Archivfilme einer Filmreihe – Filter wie `?endpunkt=archiv&reihe={reihe}` |
| `GET /v1/reservierung/{id}` | Einzelreservierung, DSGVO-minimiert (Datum, Uhrzeit, Titel, Anzahl, Status, GesamtPreis, GeaendertAm); 404 wenn unbekannt |
| `GET /v1/ki/status` | KI-Status: `aktiv`, `modell`, `embedding_modell`, `endpoint_gesetzt`, `registry_bereiche`, `registry_quelle` (keine Secrets) |

Token-Pflicht/Opt-out und Logging (`ApiZugriff`) gelten unverändert.

### 2.3 `film` — film detail *(new, Rev. 15)*
Parameter: `id` (integer > 0, required). Delivers all fields incl.
`Beschreibung`, `Trailer`, `TrailerEnUrl`, `PosterUrl` **and**
`PosterAufgeloest` (resolved path/URL following the same logic as the
website: original → placeholder → coming-soon).
- 400 without/invalid `id`, 404 if the film does not exist or is inactive.
- Example: `…?endpunkt=film&id=11` → Dune: Part Three incl. trailer links.
- **Legacy fields (Rev. 24/45, G3-02):** `Trailer` and `TrailerEnUrl` are deprecated
  since the trailer UI was removed from the website (Rev. 24). The API still returns the
  stored legacy URLs for compatibility; no new values are written by the web app
  (only the legacy tool `app/tools/fetch_posters.php`). No column drop without a
  contract decision and data migration.

### 2.4 `vorstellungen` — screening schedule
Parameters: `von`, `bis` (YYYY-MM-DD; default today to +14 days).
Rows: screening, date/time, hall (+type), film (+FSK).
Special screenings deliver an `ID_Special` reference via the specials module.

### 2.5 `reservierungen` — booking list
Parameters: `von`, `bis` (default last 30 days, limit 1000).
**Without person details** (GDPR minimization): ID, date, title, count,
status, total price, GeaendertAm.

### 2.6 `umsatz` — daily aggregate (accounting/ERP)
Parameters: `von`, `bis`. Per day: bookings, revenue sum, cancellations.

### 2.7 `lager` — snack inventory
Active + inactive inventory (ID, category, name, size, volume,
weight, price, Aktiv) — for goods management/POS.

### 2.8 `saele` — halls & capacity *(new, Rev. 15)*
Per hall: ID, name, type (gross/klein/imax/lounge), `Plaetze` (number
of seats), `Paarsitze`. Basis for utilization calculations in external systems.

### 2.9 `specials` — specials & deals *(new, Rev. 15)*
Active specials/deals (ID, name, description, category) +
`VorstellungenZukunft` (number of future screenings per special).

### 2.10 `vouchers` — voucher status *(new, Rev. 15, GDPR-safe)*
ID, type (amount/percent), value, status (open/redeemed/blocked),
EingeloestAm, ErstelltAm. **Deliberately without codes and customer references** —
whoever needs to export codes uses the customer export under a legal basis.

### 2.11 `benutzer` — customer export (GDPR)
Reduced export (ID, email, name, role, Aktiv, CreatedAt).
**Use only with a legal basis/processing agreement.**

### 2.12 `archiv` / `archive` — film archive with filters *(Rev. 44/45)*
Parameters: `suche`, `genre`, `typ` (e.g. `classic`), `reihe`, `jahr`.
Response: `{"filter": {…}, "anzahl": <n>, "archiv": [ … ]}`.
Data source: `Film` (+ `FilmReihe`) via `includes/archive_filters.php`
(`archiv_filter()`, `archiv_filme()`). `archive` is an alias of `archiv`.

### 2.13 `zahlungen` — payments *(Rev. 24)*
Parameters: `von`, `bis` (YYYY-MM-DD, default last 30 days).
Response `zahlungen`: `ID_Zahlung`, `ID_Reservierung`, `BuchungsNummer`,
`Anbieter`, `Modus`, `TransaktionId`, `Betrag`, `Waehrung`, `Status`, `Zeit`
(limit 1000). Source: `Zahlung` LEFT JOIN `Reservierung`.

### 2.14 `rechnungen` — invoices *(Rev. 24)*
Parameters: `von`, `bis` (default last 90 days).
Response `rechnungen`: `ID_Rechnung`, `RechnungsNummer`, `ID_Reservierung`,
`BuchungsNummer`, `KundenNummer`, `Typ`, `BetragNetto`, `BetragUst`,
`BetragBrutto`, `Datum`, `Status`, `PdfPfad` (limit 1000). Source: `Rechnung`.

### 2.15 `mitglieder` — memberships *(Rev. 27)*
Parameter: `status` (`aktiv` [default] | `gekuendigt` | `abgelaufen` | `alle`;
invalid → `alle`). Response: `status_filter`, `mitglieder` (`ID_Abo`,
`ID_Benutzer`, `KundenNummer`, `Typ`, `Status`, `StartDatum`, `GueltigBis`,
`Preis`, `TransaktionId`; limit 1000). Source: `MitgliedAbo` JOIN `Benutzer`.

### 2.16 `security` — security settings status *(Rev. 29)*
Parameters: none. Response: `version` (`rev29`), `headers_suite`
(`aktiv`/`aus`), `hsts` (bool), `csp` (bool), `fest_integriert` (list).
Reads `Konfiguration` keys `security_headers_aktiv`, `security_hsts_aktiv`,
`security_csp_aktiv` — no secrets.

### 2.17 `icons` — icon inventory *(Rev. 29)*
Parameters: none. Response: `anzahl`, `icons` (names from
`app/assets/img/icons/icons.json`).

### 2.18 `ldap_gruppen` — LDAP groups *(Rev. 33)*
Parameters: none. Uses `LdapClient::gruppen()`; 503 if LDAP is unreachable.
Response: `gruppen`.

### 2.19 `ldap_benutzer` — LDAP users *(Rev. 33)*
Parameters: none. Uses `LdapClient::benutzer('(objectClass=inetOrgPerson)', 200)`;
503 if LDAP is unreachable. Response: `benutzer`.

### 2.20 `nc_dateien` — Nextcloud files *(Rev. 33)*
Parameter: `pfad` (default `Cinehaus`). Uses `NextcloudClient::davListe($pfad)`;
503 if Nextcloud is unreachable. Response: `pfad`, `dateien`.

### 2.21 `nc_kalender` — Nextcloud calendars *(Rev. 33)*
Parameters: none. Uses `NextcloudClient::kalenderListe()`; 503 if Nextcloud is
unreachable. Response: `kalender`.

## 3. Examples (curl)

```bash
API="http://localhost:8081/api/index.php"
T="YOUR_TOKEN"

# Status
curl -s -H "X-API-Token: $T" "$API?endpunkt=health"

# Film detail with trailer/poster
curl -s -H "X-API-Token: $T" "$API?endpunkt=film&id=11"

# Screening schedule for the next 7 days
curl -s -H "X-API-Token: $T" "$API?endpunkt=vorstellungen&von=2026-12-12&bis=2026-12-19"

# Monthly revenue
curl -s -H "X-API-Token: $T" "$API?endpunkt=umsatz&von=2026-12-01&bis=2026-12-31"

# Halls/capacity
curl -s -H "X-API-Token: $T" "$API?endpunkt=saele"
```

## 4. CLI test without a running web server

```bash
php dev_and_test/tests/api_smoke.php health          # token is simulated internally
php dev_and_test/tests/api_smoke.php "film&id=11"
php dev_and_test/tests/api_smoke.php saele
```

## 5. Webhooks (write side, brief overview)

Signed status notifications (HMAC-SHA256) to registered targets,
event `reservierung_geaendert`; dispatch run: `php dev_and_test/tes_seed/webhook_cron.php`
(cron). Administration + test payload: Website → Administration → "API & Sync".
Details: `docs/archive/architecture_v2/01_system_overview.md` (API chapter)
and `app/includes/webhooks.php`.

## 6. Changes & versioning

| Spec version | Date | Change |
|---|---|---|
| 1.1.0 | Rev. 11.3 | First spec (health, filme, vorstellungen, reservierungen, umsatz, lager, benutzer) |
| **1.2.0** | **Rev. 15 (2026-12-12)** | **+ film, saele, specials, gutscheine**; parameters `id`/`von`/`bis` documented; status 400/404 added |

> **Spec status (15.12.2026):** `app/api/openapi.yaml` is at version `1.5.0`;
> the table above records the documented milestones (1.1.0 / 1.2.0).

**Maintenance rule:** every API change must be carried through in `app/api/index.php`,
`openapi.yaml`, this doc and the endpoint table in `admin_api.php`
(four places — see the checklist in `admin_api`).

## 7. AI endpoint — `app/api/ai.php` (separate router, v1)

The AI concierge is a **separate** POST-only JSON endpoint (not part of the
`api/index.php` router):

- **URL:** `POST api/ai.php` · **Auth:** header `X-API-Token` (or `?token=` for
  tests); token env var name from `KINO_API_TOKEN_ENV` (default `KINO_API_TOKEN`).
- **Request body (JSON):** `message` (required, 1..2000 chars),
  `history` (optional array of `{role, content}`, capped to last 10 turns),
  `context` (`movies` [default] | `booking` | `faq`).
- **Response 200:** `{"reply": "…", "provider": "…", "model": "…"}`.
- **Errors:** `400` invalid JSON / missing `message`; `401` invalid token;
  `405` non-POST; `503` no LLM provider reachable (LM Studio `:1234` /
  Ollama `:11434` on the host); error shape `{"error": {"message": "…", "code": …}}`.
- **Backend:** `includes/llm_bridge.php` (`LlmBridge::chat()`); error details
  are logged server-side only.