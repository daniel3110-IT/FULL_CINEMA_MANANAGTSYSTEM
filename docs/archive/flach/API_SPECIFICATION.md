# API Specification (v1 current · v2 target)

Base URL (dev): `http://localhost:8081/api/` · Auth: header `X-API-Token`
(env `KINO_API_TOKEN`) · Rate limit: 300 req/min/IP · Errors:
`{"error":{"message":"...","code":401}}` (v2) / `{"fehler":"...","code":401}` (v1 legacy).

## 1. Version policy

- **v1** (`app/api/index.php`): frozen, German query-style (`?endpunkt=`),
  kept for existing consumers; alias mapping in `docs/CHANGELOG_AND_MIGRATION.md`.
- **v2** (`app/api/v2/`): English REST, path-style, OpenAPI 3.1 spec:
  `docs/openapi/cinehaus-api-v2.yaml`.

## 2. v2 endpoints (target design)

### Program & showtimes
- `GET /v1/movies?format=imax&language=ov&day=2026-12-24`
- `GET /v1/movies/{id}`
- `GET /v1/showtimes?from=2026-12-24&to=2026-12-31&hall_type=lounge`

### Halls & live seating
- `GET /v1/halls` → 9 halls (IMAX, 2 lounges) with capacity & format
- `GET /v1/showings/{id}/seats` → seat grid + availability (ETag; poll 30–60 s)

### Bookings
- `POST /v1/bookings` – body `{"showing_id":42,"seats":["R3C5"],"snacks":[...],"member":true}`
  → `201 {"booking_no":"B-2026-00042","status":"held","expires_in":300}`
- `POST /v1/bookings/{id}/pay` – `{"provider":"paypal|stripe|credit_card|simulation"}`
- `GET /v1/bookings/{id}` – status, QR payload, invoice link

### Auth
- `POST /v1/auth/login` – `{"username_or_email":"...","password":"..."}` → session token
- `POST /v1/auth/refresh` · `GET /v1/users/me`

### AI concierge (new in Rev. 32)
- `POST /v1/ai/chat` (implemented now as `api/ai.php`)
  Request: `{"message":"What runs tonight in IMAX?","context":"movies","history":[]}`
  Response 200: `{"reply":"...","provider":"lmstudio","model":"..."}`
  Response 503: `{"error":{"message":"AI concierge unavailable...","code":503}}`
- `GET /v1/ai/health` → `{"ok":true,"provider":"lmstudio","base_url":"...","latency_ms":12}`
  (wraps `LlmBridge::health()`)

### Admin (mgmt token required)
- `GET /v1/admin/overview` · `GET /v1/admin/security`
- `POST /v1/admin/docker/containers/{name}/start|stop|restart` (Phase 4: via
  local socket proxy only, never the raw Docker socket)
- `GET /v1/admin/connections` → Nextcloud / LM Studio reachability (Rev. 49: Mailcow entfernt)

### Payments & invoices (v1 names → v2)
- `GET /v1/payments` · `GET /v1/invoices` · `GET /v1/members`

## 3. Request/Response examples

```jsonc
// GET /v1/showtimes?from=2026-12-24&to=2026-12-25
{
  "showings": [
    {"id": 42, "movie": "Dune Part Two", "hall": "Hall 1 (IMAX)",
     "format": "2D", "language": "OV", "start": "2026-12-24T19:30:00+01:00",
     "seats_total": 80, "seats_free": 34, "price_ticket": 13.50}
  ]
}
```

```jsonc
// POST /v1/ai/chat  (X-API-Token: ***)
{"message":"Table for 4 tonight, lounge preferred","context":"booking"}
// → 200
{"reply":"Tonight 19:30 and 22:05 in the luxury lounges...","provider":"ollama","model":"local-model"}
```

## 4. Rev. 33: IAM (OpenLDAP) & Groupware (Nextcloud) endpoints (v1)

Read-only additions to `app/api/index.php` (`?endpunkt=…` or PATH_INFO),
same auth (`X-API-Token`) and rate limit as v1. Backed by
`includes/ldap_client.php` / `includes/nextcloud_client.php`; both degrade to
HTTP 503 when the backing service/extension is unavailable.

### `GET ?endpunkt=ldap_gruppen`
Groups (Rollen) from `ou=groups` with member counts.
```json
{"gruppen": [
  {"cn": "projectionists", "beschreibung": "Vorspann / Projection & Technik", "mitglieder": 2}
]}
```

### `GET ?endpunkt=ldap_benutzer`
Employee accounts from `ou=people` (read attributes only, **never** passwords).
Optional: none (limit 200 hardcoded).
```json
{"benutzer": [
  {"uid": "tim.rauber", "cn": "Tim Rauber", "mail": "tim.rauber@cinehaus.local",
   "title": "Vorspann", "department": "Technik",
   "dn": "uid=tim.rauber,ou=people,dc=cinehaus,dc=local"}
]}
```

### `GET ?endpunkt=nc_dateien&pfad=Cinehaus/SOPs`
WebDAV directory listing (PROPFIND, Depth 1) under the service account's files.
Default `pfad=Cinehaus`.
```json
{"pfad": "Cinehaus/SOPs", "dateien": [
  {"href": "/remote.php/dav/files/admin/Cinehaus/SOPs/SOP_oeffnung_und_abschluss.md",
   "typ": "datei", "groesse": 512, "mtime": "Fri, 13 Dec 2026 12:00:00 GMT"}
]}
```

### `GET ?endpunkt=nc_kalender`
Calendars of the service account (CalDAV PROPFIND) – entry point for pushing
Sondervorstellungen/Events (VEVENT) and cinema tasks (VTODO) via CalDAV PUT
(see `NextcloudClient::caldavPut`).
```json
{"kalender": [
  {"href": "/remote.php/dav/calendars/admin/cinehaus-events/", "name": "cinehaus-events"}
]}
```

Error shape (503): `{"fehler": "LDAP nicht verfügbar: …", "code": 503}`.
Write operations (Konto anlegen, Gruppenzuweisung) happen via CLI
(`dev_and_test/tes_seed/iam_sync.php`) or directly in LDAP, deliberately **not** in the
read-only v1 API. The former `admin_ldap.php` page was removed in Rev. 41.

## 5. Non-goals

- No write endpoints for master data in v1 (read-only by design).
- Personal data (`/v1/users`) only with legal basis + mgmt token (GDPR).