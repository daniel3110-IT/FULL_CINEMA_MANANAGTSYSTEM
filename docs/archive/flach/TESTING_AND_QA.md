# Testing & QA

## 1. Current state (audit)

- Existing: shell e2e scripts (`dev_and_test/tests/smoke.sh`, `dev_and_test/tests/e2e_rev16.sh`,
  `dev_and_test/tests/e2e_rev23.sh`), PHP API smoke (`dev_and_test/tests/api_smoke.php`), Python
  seeders/probes (`dev_and_test/tests/seed_*.py`, `db_probe.py`, `db_diag.py`).
- Gaps: no automated unit tests, no CI, environment drift between the host
  LAMP stack and the Docker dev stack, multi-developer collisions on one
  Ubuntu notebook.

## 2. Test strategy

### 2.1 Unit tests (PHPUnit 10, target ≥ 60 % on `app/includes/`)

- Bootstrap loads `app/config.php` with test env vars (never the developer's
  real `.env`): `phpunit --bootstrap dev_and_test/tests/bootstrap.php dev_and_test/tests/unit/`.
- Priority units: `LlmBridge` (chain building, health, fallback with a mocked
  curl transport), booking number ranges (`K-######`, `B-YYYY-#####`),
  membership discount calculation, i18n `__t()`.

### 2.2 Integration tests

- Against the **Docker dev stack** (deterministic for all developers):
  `docker compose -f dev_and_test/docker_containers/docker-compose.yml up -d db`, then run
  `dev_and_test/tests/api_smoke.php` against `http://localhost:8081/api/` with the
  `.env` dev token.
- MariaDB auto-import guarantees an identical schema/seed state for everyone
  (`app/sql/cinehausdb.sql` on first boot).

### 2.3 E2E tests

- Reuse existing `dev_and_test/tests/e2e_rev*.sh` but parameterize the base URL:
  `BASE_URL=http://localhost:8081 ./tests/e2e_rev23.sh`.
- New flows to cover: MTZ location content in footer/PDF, AI concierge
  endpoint (with a stubbed provider), membership join → discount at checkout.
- **Delivered (Rev. 32):** `dev_and_test/tests/e2e_rev32.sh` – smoke test for the Docker
  stack, `api/ai.php` (401 without token, 200/503 with token), image tool
  `--list`, and the Docker proxy auth (401 without token):
  `BASE_URL=http://localhost:8081 API_TOKEN=*** bash dev_and_test/tests/e2e_rev32.sh`.

### 2.4 Multi-developer strategy on one Ubuntu notebook

| Concern | Solution |
|---------|----------|
| Port collisions (host LAMP :80 vs Docker :8081) | Docker publishes 8081/8082/8080/8083 only; LAMP vhost on :80 with `cinehaus.local` |
| DB collisions | LAMP uses host MariaDB (`cinehausdb`), Docker uses its own volume |
| Secret collisions | Each developer owns `dev_and_test/docker_containers/.env` + project `.env`; both gitignored; never global |
| Parallel feature work | One compose project name `cinehaus-dev`; branch-specific volumes via `COMPOSE_PROJECT_NAME=dev-<name>` |

### 2.5 Test separation (G8-03, Rev. 45)

Backend tests and frontend-facing checks are kept apart (`10_frontend_backend_contract.md`):

| Layer | Tests / artifacts | Needs running stack? |
|---|---|---|
| Backend static + unit (no UI) | `dev_and_test/tests/test_*.py` (unittest: SQL seeds, archive filter, price/state guard, stack model/executor), `dev_and_test/tools_dev/code_audit.py`, `php -l`, `phpcs`, `ruff` | no |
| Backend integration (API/HTTP) | `dev_and_test/tests/api_smoke.php`, `dev_and_test/tests/smoke.sh`, `dev_and_test/tests/e2e_core_only.sh`, `dev_and_test/tests/e2e_rbac.sh`, `dev_and_test/tests/e2e_admin_shell.sh`, `dev_and_test/tests/e2e_rev32.sh` | Docker dev stack |
| Frontend contract fixtures (mock API) | `app/contracts/{module_envelope,api_v1_error,ai_endpoint}.json` | no (fixtures only) |

Rule: frontend checks consume the JSON fixtures from `app/contracts/` instead of a live API;
backend unit tests never render UI. Documented per `10_frontend_backend_contract.md` §V1–V3.

## 3. Quality gates (definition of done)

1. `python3 dev_and_test/tools_dev/code_audit.py` exits 0 (Rev. 32.1 static analyzer:
   strict-types, long lines, injection/secret heuristics) AND `php -l`
   clean on all changed files (PHP 8.3).
2. `dev_and_test/tests/smoke.sh` + `dev_and_test/tests/api_smoke.php` pass on the Docker stack.
3. No secrets in diffs (`git diff | grep -i password` review).
4. Admin-visible changes covered by an e2e script or manual test log entry.
5. Docs updated (English) when behavior or API changes.

## 4. Running the suite (copy-paste)

```bash
cd FULL_CINEMA_MANANAGTSYSTEM/docker/dev
bash bin/preflight.sh            # .env + integrations.json + LDIF render (Rev. 39)
docker compose up -d db
docker compose up -d web
docker exec cinehaus-web php cli/seed_all.php   # runs INSIDE the container
                                                # (host path would be 2× ".." from dev_and_test/docker_containers)
bash ../../tests/smoke.sh http://localhost:8081
bash ../../tests/e2e_core_only.sh http://localhost:8081    # S0 gate (Rev. 39)
bash ../../tests/e2e_rbac.sh http://localhost:8081         # RBAC matrix (Rev. 39)
python3 ../../tools/code_audit.py                          # static audit
python3 -m unittest discover -s ../../tests -p 'test_stack_model.py'
```

## 5. Feature test matrix — archive & LDAP (Rev. 45)

Status as of 15.12.2026: no dedicated automated archive/LDAP cases exist in
`dev_and_test/tests/` (grep for `archive|archiv|ldap` in `dev_and_test/tests/` → none). The matrix below
defines the required cases (extend in G3-07/G3-08).

### 5.1 Film archive (Rev. 44/45)

| ID | Case | Expected | Kind / location | Status |
|---|---|---|---|---|
| A-ARCH-01 | `GET ?seite=archive` (public) | 200; only `Film.Aktiv = 0` films | manual / e2e | gap |
| A-ARCH-02 | Filter `suche` (Titel/TitelEn/Filmreihe) | matching rows; search `%` or `_` does not match all (LIKE escaped) | e2e (G3-08) | gap |
| A-ARCH-03 | Filter `typ` = `classic` / `serie` / `standard` | correct subsets per `is_classic` / `series_id` | e2e | gap |
| A-ARCH-04 | Filter `reihe` + `jahr` | series parts ordered by `series_order`; exact year matches | e2e | gap |
| A-ARCH-05 | API `archiv` / `archive` | `{"filter", "anzahl", "archiv"}`; same filters as page | `dev_and_test/tests/api_smoke.php` extension | gap |
| A-ARCH-06 | Seeds `04`–`07_archive_seed_*.sql` re-run | 0 duplicates / 0 errors (idempotent) | `dev_and_test/tests/test_sql_seeds.py` extension | gap |

### 5.2 LDAP authentication (Rev. 39/44)

| ID | Case | Expected | Kind / location | Status |
|---|---|---|---|---|
| A-LDAP-01 | LDAP flag OFF (`CINEHAUS_INTEGRATION_LDAP` unset/0) | local password path works; `ldap_authentifizieren()` → `null` | manual / unit | gap |
| A-LDAP-02 | LDAP-first login via `uid` / `flastname` / mail | bind OK → JIT provisioning: `AuthQuelle='ldap'`, `PassHash='!ldap'`, roles from groups | docker + manual (see `LDAP_AUTH.md`) | gap |
| A-LDAP-03 | Wrong LDAP password for an LDAP account | definitive rejection, **no** local fallback | manual / unit (G3-06) | gap |
| A-LDAP-04 | Break-glass: local `mgmt` account (`AuthQuelle='lokal'`) | local login works even with LDAP ON/OFF | manual | gap |
| A-LDAP-05 | Role mapping: group `admins` vs others | `mgmt` if `admins`, otherwise `mitarbeiter`; `MitarbeiterRolle` `Quelle='ldap'` | docker + manual | gap |
| A-LDAP-06 | ACL apply + write test | `uid=admin` bind, read + write on `cn=admins` | `dev_and_test/docker_containers/bin/apply-ldap-acl.sh --yes` | scripted |
| A-LDAP-07 | Nextcloud LDAP login filter | accepts `uid`, full mail, `flastname@domain` | `occ ldap:test-config s01` via `nc-provision.sh` | scripted |
| A-LDAP-08 | CLI probes | `cli/ldap_probe.php` reports AN/AUS; `cli/iam_sync.php` guarded when flag OFF | CLI | existing |

### 5.3a Checkout-Kette (G7-01, Rev. 45)

Kette nach der Reservierungs-Transaktion (`seats.php` / `reservation_ticket.php` → `beleg_nach_buchung()`):

1. `Reservierung` (+) wird committet, Buchungsnummer `B-YYYY-#####` gesetzt (`buchungs_nummer_erzeugen`).
2. `zahlung_ausfuehren()`: offline-Zeile (`offen`) wenn `zahlung_anbieter=offline` oder Simulator-Flag AUS;
   sonst Simulator/Live (paypal/stripe/kreditkarte); bei `keine` bewusst `uebersprungen`.
3. USt-Aufteilung + `Rechnung` (`RE-YYYY-#####`) + PDF-Bestätigung/Rechnung (`receipts/`).
4. `mail_versenden()`: SMTP → Simulation → **`MailOutbox`** (Fallback, nie blockierend).
5. Webhook entkoppelt: `php dev_and_test/tes_seed/webhook_cron.php` (Cron, 5 min) sendet `reservierung_geaendert` mit
   HMAC-Signatur an aktive Ziele und schreibt `WebhookLog`.

Test (ohne UI, im Container):

```bash
docker cp dev_and_test/tests/checkout_chain_test.php cinehaus-web:/tmp/checkout_chain_test.php
docker exec -e KINO_ROOT=/var/www/html cinehaus-web php /tmp/checkout_chain_test.php
# Optional Zahlungs-Variante: Konfiguration zahlung_anbieter=offline (sonst keine → übersprungen)
```

### 5.3 Provisioning, guards (G3-07 / G3-10)

| ID | Case | Expected | Kind / location | Status |
|---|---|---|---|---|
| A-LDAP-09 | Adopt existing seed account (match by `LdapUid` / `Email` / `Name`=uid without dot) | existing row updated, no duplicate (`UQ_Benutzer_Email` respected); local argon2 hash kept → `AuthQuelle='lokal'` | unit / docker (`auth_ldap.php` lookup order) | described (G3-07) |
| A-LDAP-10 | New LDAP user provisioning | new `Benutzer` with `AuthQuelle='ldap'`, `PassHash='!ldap'`, `LdapUid`; `MitarbeiterRolle` inserted with `Quelle='ldap'`; role `mgmt` only for group `admins` | unit / docker (G3-07) | described (G3-07) |
| A-LDAP-11 | Re-login duplicate protection | repeated logins keep exactly one row per `LdapUid`; LDAP-sourced roles replaced, local roles untouched (`Quelle='ldap'` delete) | docker | described (G3-07) |
| A-SEAT-01 | Lounge hall without `ID_Special` | seat booking blocked server-side (`$loungeGesperrt`, `seats.php` Z.57–58/Z.80) | e2e/manual (G3-10) | described (G3-10) |
| A-SEAT-02 | Lounge hall with `ID_Special` (event) | booking allowed; combo/screening list only shows lounge screenings with special | e2e/manual (G3-10) | described (G3-10) |
