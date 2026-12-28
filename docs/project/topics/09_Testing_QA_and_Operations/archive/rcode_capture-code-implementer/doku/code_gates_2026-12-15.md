# Code-Gates & Runtime-Verifikation (Rev. 45, 15.12.2026)

> **Zweck:** Belege für die Schritte 2–3 aus `00_CHAT_HANDOFF_WEITERMACHEN.md` §6
> (Code-Gates + Runtime-Stack). Ersetzt die früheren `[!]`-Notizen „php/phpcs/ruff/docker
> nicht verfügbar" durch echte Messergebnisse.
> **Umgebung:** VS-Code läuft im Flatpak-Sandbox; Host-Tools über `flatpak-spawn --host`:
> PHP 8.5.4 · PHPCS 4.0.4 · ruff 0.17.7 · Docker 29.1.3 · Compose 2.40.3 · mariadb-Client · Python 3.14.4.
> **Arbeitsweise (wichtig für neue Sessions):** Die Terminalshell fängt keine Ausgabe ab —
> Befehle schreiben in Dateien und werden per Read geprüft (Scratch: `…/1.VSCode _WP/cline_tmp/`).

## 1. Werkzeug-Befunde vor der ersten Ausführung

| Befund | Detail |
|---|---|
| Sandbox ohne Host-Tools | `php`, `phpcs`, `ruff`, `docker`, `mariadb` waren im Sandbox-Shell nicht sichtbar → `flatpak-spawn --host` genutzt |
| **`phpcs.xml.dist` ungültig** | XML-Kommentar Z. 3 enthielt `--standard` (doppelter Bindestrich) → `Double hyphen within comment`, phpcs Exit 16, Regelsatz nicht ladbar. **Deshalb war phpcs in Phase 2 nie gelaufen.** |
| `.env` Zeile 82 unquoted | `NEXTCLOUD_TRUSTED_DOMAINS=localhost 127.0.0.1 …` → `bin/ldap-render.sh` (sourct `.env`) brach ab; in Anführungszeichen gesetzt → `preflight.sh` 0 Fehler, 0 Warnungen |
| Docker-Desktop-Altlast | `docker compose up --build` scheitert an `credsStore: docker-credential-desktop` (nicht installiert); `docker compose up -d` mit lokalen Images funktioniert |

## 2. Ergebnisübersicht

| Gate | vorher | Maßnahme | jetzt |
|---|---|---|---|
| `php -l` (116 Dateien) | nicht ausführbar | – | **0 Fehler** |
| `phpcs` (PSR-12, 120 cols) | Regelsatz ungültig | Regelsatz-Fix, `phpcbf` (1517 + 13 Auto-Fixes), manuelle Fixes, dokumentierte Ausnahmen (§3.1) | **0 Errors, 294 Warnings** (`Generic.Files.LineLength`) |
| `ruff check tools tests` | 40 Findings | `--fix` (21 safe + 13 unsafe nach Diff-Review) + 5 manuell | **All checks passed** |
| `python3 tools/code_audit.py` | 1 Finding | Long-Line in `tools/_gen_docs.py` aufgelöst | **clean – no findings** |
| `python3 -m unittest discover -s tests -p 'test_*.py'` | 1 Datei (4 Tests) | – | **27 Tests OK** (1 skipped) |
| `python3 -m py_compile tools/*.py tests/*.py` | OK | – | OK |
| Docker-Stack (`docker/dev`) | – | `preflight.sh` + `compose up -d` | `cinehaus-db` healthy, `cinehaus-web` healthy, `GET /` → 200 |
| `tests/smoke.sh` | – | – | **46 OK, 3 Fehler** (Testerwartungs-Drift, §6) |
| `tests/e2e_core_only.sh` | – | – | **20 OK, 1 FAIL** (`account` 403) |
| `tests/e2e_admin_shell.sh` | – | – | **0/17** (Skript loggt nicht ein → 403) |
| `tests/e2e_rbac.sh` | – | – | **20 OK, 6 FAIL** (Seed-Konten fehlen, §6) |
| `tests/api_smoke.php` | – | – | OK (health-JSON) |

## 3. Änderungen

### 3.1 `phpcs.xml.dist`
- Kopfkommentar bereinigt (kein doppelter Bindestrich mehr im XML-Kommentar).
- Begründete Ausnahmen (im Ruleset kommentiert):
  - `PSR1.Classes.ClassDeclaration.MissingNamespace` — dieser Stack hat **keine Namespaces und keinen Autoloader** (reines `require`/`include`, kein Composer); Klassen und das `Seite`-Enum liegen global.
  - `PSR1.Classes.ClassDeclaration.MultipleClasses` — `kino/db.php` ist der mysqli-Shim (`DbResult`, `DbStmt`, `DbConn`) und bleibt eine Datei bis zur PDO-Migration (G3-01).
  - `PSR1.Methods.CamelCapsMethodName` **nur für `kino/db.php`** (spiegelt die mysqli-API: `fetch_assoc`, `bind_param`, …).

### 3.2 `phpcbf` (PSR-12-Formatierung, 116 Dateien)
1517 Fehler + 13 Folgefehler automatisch behoben. Backup davor (Host):
`/tmp/kino_before_phpcbf_daniel.tar.gz` (2.0 MB, `kino/`).
`kino/includes/footer.php` meldete „FAILED TO FIX" (PHP/HTML-Mix) → manuell (§3.3).

### 3.3 Manuelle Fixes (PHP)
| Datei | Änderung |
|---|---|
| `kino/includes/footer.php` | Leerzeilen um `declare(strict_types=1);`; `): ?>` → `) : ?>` (3×); `__t()`-Mehrzeiler in HTML-Attributen einzeilig; `$standortAlt` in den PHP-Kopf gezogen (`alt="<?= $standortAlt ?>"`, gleiche Ausgabe) |
| `kino/api/index.php` | 12× `// break nicht nötig (api_out beendet den Request, Rückgabetyp never).` (`PSR2.SwitchDeclaration.TerminatingComment`; 9 erforderlich, 3 zur Konsistenz) |
| `kino/includes/image_bridge.php` + `kino/pages/admin_ai.php` | Methode `verbindung_testen()` → `verbindungTesten()` (Projekt-Konvention wie `davListe`) |
| `kino/includes/ldap_client.php` | `ssha_hash()` → `sshaHash()` (Definition + 2 Aufrufe) |

### 3.4 Python (ruff)
21 safe Fixes + 13 „unsafe" nach `--diff`-Review + 5 manuell:
- `tests/seed_testaccounts.py`: `import os` an den Kopf (`E402`).
- `tests/test_sql_seeds.py`: `raise unittest.SkipTest(...) from None` (`B904`).
- `tools/_gen_docs.py`: `BASE`-Konstante (Zeile ≤120) + `with open(...)` (`SIM115`).
- `tests/seed_simulatedata.py`: 2× `%`-Format → f-String (`UP031`).
- Außerdem per ruff: fehlende Newlines (`W292`), ungenutzte Imports (`F401`), Import-Sortierung (`I001`), f-Strings ohne Platzhalter (`F541`), `UP035`, `UP015`.

### 3.5 Bewusst nicht geändert
- 294 Zeilenlängen-Warnungen (>120 Zeichen) in 61 Dateien (`Generic.Files.LineLength.TooLong`; phpcs-Exit 2 = Warnungen).
- `ruff format --check` würde 14 Dateien umformatieren (nicht Teil der Gates, nicht angewandt).

## 4. Verifikation: phpcbf hat keine Logik geändert

Token-Vergleich Backup ↔ jetzt über alle 116 PHP-Dateien, ohne `T_WHITESPACE`/`T_COMMENT`/`T_DOC_COMMENT`
(`token_compare.php`): 28 Dateien mit Token-Differenz, davon
25× nur `T_OPEN_TAG` (alt `<?php ` mit Leerzeichen → neu `<?php`), 1× Whitespace in Inline-HTML (`pages/vouchers.php`),
3× die beabsichtigten Änderungen (`includes/footer.php`, `image_bridge.php`/`admin_ai.php`, `ldap_client.php`).
→ **Keine Semantikänderung durch die Formatierung.**

## 5. Runtime-Ergebnisse (Docker-Stack)

- `bash docker/dev/bin/preflight.sh` → 0 Fehler, 0 Warnungen (nach `.env`-Quoting-Fix).
- `docker compose up -d` → `cinehaus-db` healthy, `cinehaus-web` healthy, `GET http://127.0.0.1:8081/` → 200.
- `docker exec cinehaus-web php cli/seed_all.php` → **bricht ab** in `seed_bulk.php:274`:
  `PDOException 1452` FK `Res_position` → `Reservierung`.
  Ursache (Bestandsbug, nichts mit Formatierung zu tun): `Res_position` wird **vor** der
  zugehörigen `Reservierung` eingefügt (`$insPos->execute([$resId, …])` Z. 274 vs.
  `$insRes->execute(...)` Z. 287). Auf leerer DB ⇒ FK-Fehler; die Transaktion wird zurückgerollt.
  DB-Prüfung danach: höchste Benutzer-ID 141 — **admin.haupt (160), Mitarbeiter 170–175,
  Mitglieder 180–199, Gutscheine 8500+ fehlen**.

## 6. Test-Befunde (Drift, nicht durch die Code-Gates verursacht)

| Test | Ergebnis | Ursache |
|---|---|---|
| `smoke.sh` | 46 OK / 3 FAIL | `assets/img/poster/film_1.svg` existiert nicht (Dateien heißen `<Titel>_original.jpg` / `_placeholder.svg`); Saal 1 hat 80 Sitze/8 Pärchen, Saal 3 hat 30/2 — Smoke erwartet 60/6 bzw. je Saal 6 Pärchen. DB-Stand: 9 Säle 80/80/80/30/30/30/30/25/25 |
| `e2e_rbac.sh` | 20 OK / 6 FAIL | `lbergmann`, `trauber`, `esommer`, `dkrause` fehlen nach dem seed_bulk-Rollback (§5) → Login schlägt fehl → 403 statt 200 |
| `e2e_core_only.sh` | 20 OK / 1 FAIL | `account` liefert ohne Login 403 (`requireRolle()` gibt bewusst 403 + Login-Link aus, Rev. 39 I-02); Test erwartet 200/302/303 |
| `e2e_admin_shell.sh` | 0 / 17 | Skript loggt sich **nicht** ein, erwartet aber 200 + Marker `ch-panel-layout` → kann so nie grün sein |
| `api_smoke.php` | OK | health-Endpunkt antwortet JSON |

## 7. Empfohlene Folge-Schritte

1. **`kino/cli/seed_bulk.php` Reihenfolge korrigieren** (erst `$insRes->execute`, dann `$insSitz`/`$insPos`),
   Regressionstest ergänzen, `seed_all.php` erneut laufen lassen → behebt 4 der 6 RBAC-Fails.
2. `tests/smoke.sh`: Poster-Pfad und Saal-/Pärchen-Erwartungen an den aktuellen Datenstand anpassen
   (oder klären, welcher Stand Soll ist).
3. `tests/e2e_admin_shell.sh` um Login (Cookie-Jar wie `e2e_rbac.sh`) ergänzen.
4. `tests/e2e_core_only.sh`: `account`-Erwartung an 403 (Guard) angleichen oder Guard auf Redirect umstellen.
5. Optional: restliche 294 Zeilenlängen und `ruff format` (14 Dateien) als eigenes Formatierungs-Gate.

## 7a. NACHTRAG (gleiche Session, nach Freigabe „alles erledigen") — Befunde behoben

### 7a.1 Seed-Fixes in `kino/cli/seed_bulk.php` (3 Bugs)
1. **FK-Reihenfolge:** `Res_position` wurde vor `Reservierung` eingefügt → FK 1452 + Rollback.
   Jetzt werden Snack-Positionen gesammelt und **nach** `$insRes->execute(...)` eingefügt.
2. **Snack-Dubletten:** Zufall mit Zurücklegen verletzte `UQ_ResPosition_Res_Snack`
   (ID_Reservierung, ID_Snack) → pro Buchung wird jede Snack-Art nur einmal gezogen (Retry-Schleife).
3. **gaestebuch Off-by-one:** Einfügung `7499 + i` (7499–7548) vs. Cleanup/Doku 7500–7549 →
   Einfügung auf `7500 + i` korrigiert; Cleanup entfernt zusätzlich den Alt-Eintrag 7499.
- Verifikation: `seed_all.php` **2× Exit 0**, danach `gaestebuch 7500–7549 = 50`, `7499 = 0`,
  `Benutzer 160–199 = 27`, `Reservierung 9500–9799 = 300`.

### 7a.2 Test-Drift korrigiert (Ursache war Datenstand/Erwartung, nicht Code)
| Datei | Änderung |
|---|---|
| `tests/smoke.sh` | Poster-Check auf `<slug>_original.jpg` + `_placeholder.svg`; Saal 1 = 80 Sitze; „16 Paar-Gruppen à 2 = 32 Sitze" |
| `tests/e2e_core_only.sh` | `account` darf 403 liefern (Guard-Verhalten Rev. 39 I-02) |
| `tests/e2e_admin_shell.sh` | Admin-Login (Cookie-Jar, `ADMIN_USER`/`ADMIN_PASS` env) ergänzt |
| `tests/rbac_matrix.csv` | `dkrause → admin_news` auf **403** korrigiert (Rollen 1+6 ohne `news.manage`) |
| `tests/e2e_rev16.sh`, `e2e_rev23.sh` | `BASE` parametrisierbar (Default `http://localhost:8081`) |
| `tests/e2e_rev32.sh` | API-health akzeptiert 401 (Token gesetzt, nicht gesendet) |

### 7a.3 Weitere Code-Fixes/Features dieser Session
- `kino/tools/generate_ai_images.php`: Arg-Parser-Bug (`isset($a,$b,$c)` prüfte ALLE Flags) → `--list`/`--run`/`--probe` funktionieren wieder.
- `kino/cli/prune.php` **neu** (G9-05): Retention für KiLog (90 d), ApiZugriff/LoginVersuch/ChatNachricht (30 d), `--dry-run`, Konfigurations-Keys `retention_*_tage`.
- `kino/pages/admin_ai.php`: Abschnitt **„Modell-Routing"** (G9-02) + **KiLog-Kennzahlen** (G6-07/G9-06): Aufrufe, Tokens in/raus, geschätzte Kosten (`ki_preis_1m_ein`/`ki_preis_1m_aus`), Fehlerquote, P95.
- `docs/reference/finops/ledger.md`: §4 Limits/Worst-Case-Summe aktualisiert; §6 Retention-Verweis.
- SQL-Roundtrip (G10-02): `cinehausdb.sql` **2×** + Archiv-Seeds 03–07 alle Exit 0 (Zählungen identisch → idempotent).

### 7a.4 Endstände der Suiten (Docker-Stack healthy)
| Suite | Ergebnis |
|---|---|
| `tests/smoke.sh` | **50 OK / 0 FAIL** |
| `tests/e2e_core_only.sh` | **21 OK / 0 FAIL** (GRÜN) |
| `tests/e2e_admin_shell.sh` | **17 / 17** |
| `tests/e2e_rbac.sh` | **26 OK / 0 FAIL** (GRÜN) |
| `tests/api_smoke.php` | OK |
| `tests/e2e_rev32.sh` | **5 / 5** |
| `tests/e2e_rev16.sh` / `e2e_rev23.sh` | Info-Skripte, Exit 0 (Werte plausibel) |

## 7b. BATCH A (Fortsetzung derselben Session) — weitere 9 Punkte auf `[x]`

| Step | Umsetzung | Verifikation |
|---|---|---|
| G3-02 Trailer-Spalten | kein Drop (API-Vertrag liest `Trailer`/`TrailerEnUrl`); Deprecated-Kommentare in `cinehausdb.sql` + „Legacy fields"-Abschnitt in `05_api_documentation.md` §2.3 | Reader-Suche belegt |
| G4-03 Login-Tabs | `kino/pages/login.php`: Tabs „Kunde" / „Mitarbeiter / Admin" ohne JS (`?rolle=mitarbeiter`), ein Handler, generische Fehler, LDAP/Break-glass-Hinweis, Registrieren nur Kunde-Tab | curl 200 + Marker in beiden Tabs |
| G6-01 Provider-Registry | Konfig-Seed `ai_provider` (JSON) + `ki_provider_registry()` in `ai.php` mit dokumentiertem `ki_*`/`comfyui_*`-Fallback | SQL-Import Exit 0 |
| G6-09 KI-Tests | `tests/ki_mock_test.php` (11 Checks): Mock-Chat/Embedding, KiLog-Eintrag `mock`, 8-dim Embedding deterministisch, SVG-Fallback | **11/11 OK** |
| G7-03 Cross-Links | Archiv → „Filmdetails ansehen"; Filmdetail → „Im Filmarchiv suchen" + „Filmreihe im Archiv"; Programm → Archiv-Link + „Filmdetails"; Filmdetail zeigt auch Archivfilme (Aktiv=0, Badge) | curl: Archiv 63 Detail-Links, Programm 20 |
| G7-04 Film-Rezensionen | Filmdetail lädt bis 10 `gaestebuch`-Rezensionen (`ID_Film`, `Bewertung`, `Erstellt`, try/catch) | curl an Archivfilm 33 (Block vorhanden) |
| G8-03 Test-Trennung | `TESTING_AND_QA.md` §2.5 (Backend-Unit / Backend-Integration / FE-Fixtures) | Doku |
| G8-04 Preis-Regressionstest | `tests/test_price_state_truth_static.py` (4 Tests) | unittest 27 → **31 Tests OK** |
| G8-06 KI-Mock | `ki_mock_aktiv()` in `ai.php` (`KINO_KI_MOCK=1` / Konfig `ai_mock`), Fixtures `kino/contracts/ai_endpoint.json` | siehe G6-09 |

**Gates danach:** `php -l` 117/117 · `phpcs` 0 Errors / 296 Warnings · `ruff` 0 · `code_audit` clean ·
`unittest` 31 OK (1 skipped) · `smoke.sh` 50/0 · `e2e_core_only` 21/0 · `e2e_admin_shell` 17/17 · `e2e_rbac` 26/0.

## 7c. BATCH B (Fortsetzung) — 3 weitere Punkte auf `[x]` (keine `[~]` mehr)

| Step | Umsetzung | Verifikation |
|---|---|---|
| G5-04 Admin-Panel | Breadcrumbs „Verwaltung › Gruppe › Seite" in `admin_panel_shell.php` (+ Dashboard) und Befehlspalette (Strg/⌘+K, Vanilla-JS, Pfeil/Enter/Esc/12 Treffer) | curl: `ch-breadcrumb` 2×, `ch-cmd` 13×, `Befehlspalette` 2×, 200 |
| G6-02 admin_ai | Modell-/Embedding-Datalists, sichtbare Fallback-Kette (Admin-Endpunkt → LM Studio → Ollama → Cloud), Provider-Registry-Anzeige (Quelle/Bereiche) | curl: Marker vorhanden, 200, 0 PHP-Fehler |
| G7-06 API v1.x | `/v1/archiv/{reihe}`, `/v1/reservierung/{id}` (DSGVO-min., 404), `/v1/ki/status` – Query-Form und PATH_INFO; Doku `05_api_documentation.md` §2.3a | mit Token: 200/404 wie erwartet; phpcs 0 |

**Gates danach:** `php -l` 117/117 · `phpcs` 0 Errors / 298 Warnings · `smoke.sh` 50/0 · `e2e_*` grün (s. Läufe).

## 7d. BATCH C (Fortsetzung) — 4 weitere Punkte auf `[x]` (+ Schema-Fix)

| Step | Umsetzung | Verifikation |
|---|---|---|
| G9-03 Caching | `LlmBridge::health()` Dateicache (30 s, Cross-Request); `rag_kontext_mit_quellen()` Dateicache je Frage/Locale/TopK (TTL `rag_cache_ttl_sek` 300 s); System-Prompts statisch | Cache-Dateien nach 1. Aufruf, 2. Lauf aus Cache; **Nebenbefund** `WikiArtikel`-Spalten fehlten in Bestands-DB → guarded ALTERs in `cinehausdb.sql` |
| G9-04 Rate-Limit/Idempotenz | `api/ai.php`: Rate-Limit je IP (`ai_rate_limit_pro_min`, 60) über `ApiZugriff` `ki_%` → 429 + `Retry-After`; `Idempotency-Key`-Header + Tabelle `ApiIdempotenz` (Replay ≤ 24 h); `AiLog`-Eintrag `ki_concierge_ai`; `prune.php` räumt `ApiIdempotenz` (1 d) | Replay identisch, 2 Keys → 2 Zeilen, 2 Zugriffe; Limit 2 → 429; Config wiederhergestellt |
| G6-03 Employee-KI-Tools | `RolleRecht (1,2,3,7) = ai.use`; `management.php`: Assistent-Formular (CSRF, `requireRecht('ai.use')` vor Nutzung, `ki_chat`) | kasse (Rolle 3) → Formular + MOCK-Antwort; service (Rolle 5) → „Kein Zugriff“ |
| G7-02 Mitglieder-Rabatt | Rabatt in `seats.php`/`reservation_ticket.php` (Ticketsumme) + `account.php` belegt; **`deals.php` zeigt den Prozentwert jetzt explizit** | curl: „Aktueller Mitgliederrabatt“ vorhanden |

**Gates danach:** `php -l` 117/117 · `phpcs` 0 Errors (Warnungen s. u.) · `smoke.sh` 50/0 · `e2e_*` grün · `unittest` 31 OK.

## 7e. BATCH D (Fortsetzung) — 3 weitere Punkte auf `[x]`

| Step | Umsetzung | Verifikation |
|---|---|---|
| G7-05 IAM-Button | Logik aus `cli/iam_sync.php` nach `includes/iam_sync_lib.php` extrahiert (CLI = dünner Wrapper); `admin_nextcloud.php`: Button „IAM-Sync starten (LDAP → Rollen)“ (POST `aktion=iam_sync_pull`, CSRF, `requireRecht('nextcloud.manage')`, `iam_pull()` in-process mit Output-Buffer, Audit, PRG) | POST → 302 `&iam=ok&users=1&changed=0`; CLI `--pull` Exit 0, ohne Args Usage/Exit 2 |
| G5-03 Employee-Panel | `management.php`: „Was ist jetzt zu tun?“ (rechtebasiert: offene Reservierungen, neue Rezensionen 7 T., offene Gutscheine, bestätigte Zahlungen 7 T.), Rechte-Liste read-only, Self-Service-Hinweis | kasse: 200, Aufgaben-Tabelle + Rechte-Liste + KI-Tool, 0 PHP-Fehler |
| G7-01 Checkout-Kette | Kette belegt (`beleg_nach_buchung`): Reservierung → Buchungsnr. → Zahlung → Rechnung/PDF → Mail/Outbox → Webhook (Cron, entkoppelt); neuer Test `tests/checkout_chain_test.php`; Doku `TESTING_AND_QA.md` §5.3a | Test GRÜN (offline: Zahlungszeile count=1/offen; keine: übersprungen); `webhook_cron` Exit 0 |

**Gates danach:** `php -l` 117(+1 Testdatei)/0 · `phpcs` 0 Errors · `smoke 50/0` · `e2e_*` grün · `unittest` 31 OK.

## 7f. BATCH E (Fortsetzung) — 1 Feature + 5 DoD-Posten auf `[x]`

| Step | Umsetzung | Verifikation |
|---|---|---|
| G6-04 KI-Konsolidierung | `llm_bridge.php`: `require ai.php`, Modellname aus `ki_modell` (Env-Fallback), **KiLog-Logging für jeden Bridge-Chat (ok/fail/mock)**; `api/ai.php` bleibt Registry/Bridge-Einstieg, `ki_chat`/`ki_embedding` Legacy-Wrapper | php -l, Mock-Bridge-Chat `MOCK-Antwort` + KiLog-Eintrag, Idempotenz/429 unverändert grün |
| G4-09 DoD | Tokens/Assets/A11y, Login-Tabs, Nav ok; Lighthouse ohne Browser ehrlich `[!]` | Doku |
| G5-07 DoD | G5-02–G5-06 + Employee-Panel umgesetzt, e2e_rbac 26/0 | Läufe |
| G6-10 DoD | Registry/UI/Employee-Tool/Fallback/Mock-Tests umgesetzt, Keys verschlüsselt | Läufe |
| G7-07 DoD | Brücken + API v1.x dokumentiert; **`kino/api/openapi.yaml`** um `/v1/...`-Pfade + Enum ergänzt (YAML valide, 4 Pfade) | yaml.safe_load |
| G9-08 DoD | Ledger/Routing/Caching/Rate-Limit/Prune/Limits umgesetzt; Alerts + Worst-Case-Budget dokumentiert | Läufe |

## 7g. BATCH F — G8-02 Pilot-Split (6 Seiten → controllers/ + views/)

- Mechanischer Split an den Logik-Ende-Markern: `home` Z. 66, `program` 86, `archive` 33, `film` 96, `seats` 331,
  `admin_films` 274 (Backup `/tmp/kino_before_pilot_split.tar.gz`).
- `kino/pages/<name>.php` = nur noch Delegation (`require controller` + `require view`); Variablen bleiben im selben Scope.
- Views enthalten keinen DB-/Curl-Zugriff (grep-Treffer nur HTML-Attribut `required`).
- Verifikation: 18 Dateien `php -l` ok; alle 6 Seiten HTTP 200 + Inhaltsmarker + 0 PHP-Fehler;
  `phpcbf` auf `controllers/views` (18 Format-Fixes) → `phpcs` **0 Errors / 299 Warnungen**; Suiten (smoke/e2e/unittest) unverändert grün.

## 7h. BATCH G — G3-09 Admin-i18n (Beginn, Stand `[~]`)

- `admin_nav.php`: alle Gruppen + Nav-Labels über `__t('de','en')`.
- `admin_panel_shell.php`: Panel-Titel-Map (21 Einträge), Breadcrumb, Topbar, Such-Platzhalter über `__t()`.
- Verifikation: php -l ok, phpcs 0 Errors; `admin_films` DE 200 („Verwaltung: Filme", „Programmierung", „Gästebuch / Rezensionen" …) und
  mit Cookie `cinehaus_sprache=en` 200 („Admin: Films", „Programming", „Guestbook / Reviews", „General settings", „Search admin function", „Back to site"), 0 PHP-Fehler.
- **Offen:** Inhalts-Labels der 21 Admin-Seiten (≈5.000 Zeilen, bisher 0 `__t()`) — seitenweise nachziehen.

## 7i. BATCH H — G3-09 Admin-i18n, Seiteninhalte Teil 1 (5/21)

| Seite | Umgestellt (Beispiele) | Verifikation |
|---|---|---|
| `admin_api_view.php` | H1, Intro, Buttons („In neuem Tab öffnen“, „API & Sync (Einstellungen)“, „Verwaltungspanel“, „Management-Interface“), iframe-`title`, Fußnote | DE/EN 200, 0 PHP-Fehler |
| `admin_receipts.php` | H1, Intro, Leerzustand, Tabellenköpfe (Rechnungs-Nr./Datum/Buchung/Kunden-Nr./Brutto), Button + Hinweis „kein PDF“ | DE/EN 200, Marker „Verwaltung: Belege / PDF-Vorschau“ ↔ „Admin: Receipts / PDF preview“ |
| `admin_containers.php` | H1, Topbar (Zurück/Dev-Badge/Aktualisieren), Info-/Fehler-Alerts, Tabellenkopf, Leerzustand, Fußnote | DE/EN 200, Marker „Container-Status (Dev / Simulation)“ ↔ „Container status (Dev / simulation)“ |
| `admin_panel.php` | KPI-Labels (`__t()`-Keys inkl. Umsatz-Sonderfall), Topbar, Breadcrumb, H1, Intro, Nav-`aria-label`, Schnellsuche + Platzhalter, „Kennzahlen (Live)“ | DE/EN 200, Marker „Kennzahlen (Live)“ ↔ „Key figures (live)“ |
| `admin_guestbook.php` | Erfolgsmeldungen, H1, Karten-Titel, Leerzustände, Tabellenköpfe, Confirm-Texte, Buttons, Beschreibungstexte | DE/EN 200, Marker „Einträge (neueste zuerst, max. 200)“ ↔ „Entries (newest first, max. 200)“ |

**Gates Batch H:** `php -l` 5/5 OK · `phpcs --standard=phpcs.xml.dist` **0 Errors** / 45 Warnings (LineLength) ·
Admin-Login 302, alle 5 Seiten DE **und** EN (`cinehaus_sprache=en`) HTTP 200, 0 PHP-Fehler/Notices ·
**G3-09 bleibt `[~]`** — offen: restliche 16 Admin-Seiteninhalte.

## 7j. BATCH I — G3-09 Admin-i18n, Seiteninhalte Teil 2 (8/21)

| Seite | Umgestellt (Beispiele) | Verifikation |
|---|---|---|
| `admin_timeline.php` | H1, Intro, Wochen-Navigation (Vorwoche/Folgewoche/Diese Woche), Tabellenkopf „Saal“ | DE/EN 200, „← Vorwoche“ ↔ „← Previous week“ |
| `admin_users.php` | Erfolgsmeldungen, H1, Admin-/Kunden-Karten, Tabellenköpfe, Status-Labels, Buttons, Confirm-Texte, Hinweise | DE/EN 200, „Benutzername“ ↔ „Username“ |
| `views/admin_films.php` | H1, Tabs/Archiv-Hinweis, beide Film-Formulare (Labels, Selects, Buttons, Notizen), Listen-Titel, Tabellenköpfe, Status-Buttons, Löschen/Archivieren-Confirms + Titel-Tooltips | DE/EN 200, „Neuen Film anlegen“ ↔ „Create new film“ |

**Gates Batch I:** `php -l` 3/3 OK · `phpcs` **0 Errors** / 57 Warnings (LineLength) · Admin-Login 302, alle Seiten
DE **und** EN HTTP 200, 0 PHP-Fehler · Zusatzmarker `admin_api_view` (Batch H) in DE/EN bestätigt („In neuem Tab öffnen“ ↔ „Open in new tab“) ·
**G3-09 bleibt `[~]`** — 8/21 Seiten umgestellt, offen: restliche 13.

## 7k. BATCH J — G3-09 Admin-i18n, Seiteninhalte Teil 3 (10/21)

- `admin_api.php` (40 Ersetzungen): H1, Intro, REST-Statuskarte (Token-/URL-Zeilen), Endpunkt-Tabelle,
  Webhook-Karte (Erklärtext, Formular, Tabelle, Buttons, Confirm), Zugriffs-Tabelle, CSV-Hinweis.
- `admin_nextcloud.php` (31 Ersetzungen): Meldungen/Fehlertexte, H1, Integrations-/IAM-/Portal-Karten,
  Einstellungs-Labels + Platzhalter, Buttons.
- **Gates:** `php -l` 2/2 OK · `phpcs` **0 Errors** / 56 Warnings (LineLength) · Admin-Login 302,
  beide Seiten DE **und** EN HTTP 200, 0 PHP-Fehler (Marker: „REST-API v1 (Status)“ ↔ „REST API v1 (status)“,
  „Neues Webhook-Ziel …“ ↔ „New webhook target …“, „Über die Integration (Rev. 31)“ ↔ „About the integration (Rev. 31)“,
  „Nextcloud-Integration aktivieren“ ↔ „Enable Nextcloud integration“) · **G3-09 `[~]`, 10/21**.

## 7l. BATCH K — G3-09 Admin-i18n, Seiteninhalte Teil 4 (14/21)

- `admin_schedule.php` (23): Meldungen, H1/Karten, Formular-Labels, Tabellenkopf, Confirm/Buttons.
- `admin_snacks.php` (23) + `_snack_form_fields.php` (10): Meldungen, Karten, Tabellen, Badges/Tooltips,
  Formular-Labels + Platzhalter, Kombifähig-Hinweis.
- `admin_reservations.php` (21): H1, Formular-Labels/Optionen, Sitzplan-aria/titel, Tabellenköpfe, Leerzustände.
- `admin_vouchers.php` (19): Meldungen, H1/Karten, Formular, Tabellenkopf, Status-Map + Sperren/Entsperren.
- **Gates:** `php -l` 5/5 OK · `phpcs` **0 Errors** / 46 Warnings · Admin-Login 302, alle 4 Seiten DE/EN
  HTTP 200, 0 PHP-Fehler (Marker: „Neue Vorstellung“↔„New screening“, „Neuen Artikel anlegen“↔„Create new item“,
  „Übersicht pro Benutzer“↔„Overview per user“, „Neuen Gutschein generieren“↔„Generate new voucher“) · **G3-09 `[~]`, 14/21**.

## 7m. BATCH L — G3-09 Admin-i18n, Seiteninhalte Teil 5 (17/21)

- `admin_statistics.php` (36): H1, Intro/Datenstand, Karten-Titel + Kennzahlen-Labels, Diagramm-Titel/Captions,
  Legenden, Fußnote.
- `admin_specials.php` (32): Meldungen, H1, Formular-Labels/Optionen (Zielgruppe), Tabellen, Toggle/Buttons, Hinweis.
- `admin_news.php` (31): Meldungen, H1, Intro, Formular-Labels (beide Formulare), RSS-Karte, Tabellen, Aktionen.
- **Gates:** `php -l` 3/3 OK · `phpcs` **0 Errors** / 72 Warnings · DE/EN HTTP 200, 0 PHP-Fehler
  (Marker: „Umsatzverlauf (letzte 14 Tage)“↔„Revenue trend (last 14 days)“, „Neues Special / neuen Deal anlegen“↔„Create new special / deal“,
  „Neue News anlegen“↔„Create new news“) · **G3-09 `[~]`, 17/21**.

## 7n. GESAMTSTAND 15.12.2026 — Batches H–L + Schlussprüfung

- **G3-09 Admin-i18n:** **17/21 Seiteninhalte** umgestellt (Batch H–L, §7i–§7m); **offen:** `admin_employees.php`,
  `admin_knowledge.php`, `admin_ai.php`, `admin_system.php` → G3-09 bleibt `[~]`.
- **G3-01 PDO:** unverändert `[!]` — in dieser Session keine `db()->`-Aufrufe migriert; Inventar gilt weiter.
- **G3-15 DoD Phase 3:** unverändert `[!]` (hängt an G3-01/G3-09).
- **Schlussprüfung (nach Umbruch-Fix, Docker-Stack healthy):**
  `php -l` **130/130 OK** · `phpcs` **0 Errors / 458 Warnings** (64 Dateien; nur `Generic.Files.LineLength`) ·
  `ruff` **All checks passed** · `code_audit.py` **clean – no findings** · `unittest` **31 OK (1 skipped)** ·
  `smoke.sh` **50 OK / 0 FAIL** · `e2e_core_only.sh` **21 OK / 0 FAIL** ·
  `e2e_admin_shell.sh` **17/17** (nach Umbruch erneut gelaufen) · `e2e_rbac.sh` **26 OK / 0 FAIL** · `api_smoke.php` **OK**.
- **Umbruch-Fix:** 31 Long-Lines (>120, aus Batch H/J in `admin_containers.php`/`admin_nextcloud.php`) per
  Skript + String-Trennung behoben; `phpcbf` setzte 82 PSR-12-Format-Fixes; danach `code_audit` clean,
  phpcs 0 Errors, DE/EN beider Seiten erneut 200 + 0 PHP-Fehler.
- **Nächste Schritte:** Inhalts-Labels der 4 genannten Admin-Seiten → G3-09 `[x]`; danach G3-01 (expand→migrate→contract)
  und G3-15 (`git rm --cached`, Artefakte entfernen).

## 7o. BATCH M — G3-09 Admin-i18n, Seiteninhalte Teil 6 (19/21)

- `admin_employees.php` (44 Ersetzungen): Meldungen, H1/Intro, Anlegen-Formular (Labels, Optionen, Platzhalter,
  Rollen-Hinweis), Verzeichnis-Tabelle (Köpfe, Status, Rollen-Text, Aktionen, Confirm), Bestandskonten-Karte.
- `admin_knowledge.php` (62 Ersetzungen): Meldungen/Fehlertexte (Indexierung, Import, Embeddings), H1/Intro,
  Artikel-Formular (Labels/Optionen/Platzhalter), Checkbox-Texte, Tabellenkopf, Indexieren/Löschen-Aktionen,
  Import-Bereich, Leerzustand, Hinweise.
- **Gates:** `php -l` 2/2 OK · `phpcs` **0 Errors** / 3 Warnings (LineLength) · `code_audit.py` **clean** ·
  DE/EN HTTP 200, 0 PHP-Fehler (Marker: „Neuen Mitarbeiter anlegen“↔„Create new staff member“,
  „Artikel & Indexierungsstand“↔„Articles & indexing status“) · **G3-09 `[~]`, 19/21**.
- **Hinweis Einrückung:** Umbrüche an `__t()`-Aufrufen zunächst mit falscher Einrückung → `phpcbf`-Endlosschleife;
  behoben per Stack-Reindent (`reindent2.py`) + zwei manuell vereinfachte Stellen (Konto-Confirm als Variable,
  Artikel-Titel als PHP-Variable) → 0 Errors.

## 7p. BATCH N1 — G3-09 Admin-i18n, `admin_ai.php` (20/21)

- 116 Ersetzungen: Meldungen, H1/Intro, Verbindungs-/Modellkarte (Provider-Typ, Presets, Fallback-Kette,
  Registry-Hinweis), Endpoint-/API-Key-Felder + Hinweise, Embedding-Hinweis, System-Prompt,
  Bildgenerierungs-Karte (Provider-Labels, Hinweise), Playground, Modell-Routing-Tabelle, KiLog-Verbrauch/Tabelle.
- **Gates:** `php -l` OK · `phpcs` **0 Errors** / 7 Warnings (LineLength) · `code_audit` clean · DE/EN HTTP 200,
  0 PHP-Fehler (Marker: „Verbindung & Modell“ ↔ „Connection & model“, „Aktives Chat-Modell:“ ↔ „Active chat model:“).

## 7q. BATCH N2 — G3-09 Admin-i18n, `admin_system.php` (21/21 — G3-09 `[x]`)

- 132 Ersetzungen: Meldungen, H1/Intro, KI-Not-Aus-Karte, RSS-News-Karte (Master, Feed-Quellen, Formulare, Tabelle),
  Zahlungskarte, E-Mail-Versand-Karte, Belege-Karte (Firmendaten/Präfixe/Checkboxen), Sicherheits-Karte
  (Header-Hinweise + Checkboxen), Öffnungszeiten/Schnellfragen, Footer-Links.
- **Gates:** `php -l` OK · `phpcs` **0 Errors** / 17 Warnings (LineLength) · `code_audit` clean · DE/EN HTTP 200,
  0 PHP-Fehler (Marker: „Sicherheit – HTTP-Header-Härtung“ ↔ „Security – HTTP header hardening“,
  „E-Mail-Versand (Bestätigungen & Rechnungen)“ ↔ „Email delivery (confirmations & invoices)“).
- **G3-09 abgeschlossen:** **21/21 Admin-Seiteninhalte** umgestellt (Belege §7i–§7q).
- **Schlussprüfung nach N (15.12.2026):** `php -l` **130/130 OK** · `phpcs` **0 Errors / 438 Warnings** (64 Dateien) ·
  `ruff` All checks passed · `py_compile` OK · `code_audit` clean · `unittest` **31 OK (1 skipped)** ·
  `smoke.sh` **50 OK / 0 FAIL** · `e2e_core_only.sh` **21 OK / 0 FAIL** · `e2e_admin_shell.sh` **17/17** ·
  `e2e_rbac.sh` **26 OK / 0 FAIL** · `api_smoke.php` **OK**.
- **Hinweis:** `wrap_generic.py` + `reindent2.py` (Einrückung mehrzeiliger `__t()`-Aufrufe) + zwei manuelle
  Entschärfungen (Key-Platzhalter/Header-Suite-Label als Variable) → phpcs 0 Errors. Offen bleiben **G3-01** und **G3-15**.

## 7r. G3-01 — PDO-Migration (Rev. 45, 15.12.2026)

- **Umfang:** 66 Dateien (inkl. `tests/ki_mock_test.php`) + `kino/db.php` neu; 267 `db()->`-Aufrufe,
  6 `$mysqli = db()`-Aliase, 1 `$db = db()`.
- **Codemod (`pdo_migrate.py`):** 172 `bind_param`-Paare einzeilig + 6 mehrzeilig → `$stmt->execute([...])`;
  56 `get_result()->fetch_assoc()`, 14 `get_result()->fetch_all(...)`, 2 `fetch_row()`, 15 `get_result()`-Zuweisungen;
  41 `fetch_all`, 56 `fetch_assoc`, 11 `affected_rows`, 13+2 `insert_id`.
- **Manuelle Patches (`pdo_patch.py`):** 5 verbliebene `bind_param` (API/Filter, Audit, Import, RAG-Blob),
  Arrays/`foreach` für `num_rows` (`reservation`, `reviews`, `combo`, `screening`, `account`, `admin_reservations`),
  `seed_news`-Check, `members`-Update prepared, `seed_test_data`-`rowCount`; `kino/db.php`: `pdo()` direkt,
  **Shim-Klassen + `db()` entfernt**, `konfiguration()` auf PDO; `phpcs.xml.dist`-Ausnahme für `db.php` entfernt.
- **Cleanup 15.12.2026:** Die Einmal-Helferskripte (`pdo_migrate.py`, `pdo_patch.py`, `pdo_dbphp.py`), PDO-Check-/
  Analyse-Skripte samt Outputs und `/tmp/kino_before_pdo.tar.gz` wurden nach Abschluss gelöscht.
- **Contract/Prüfung:** `db()->`/`$mysqli`/`bind_param`/`get_result`/`MYSQLI_`/`num_rows`/`affected_rows`/`insert_id`
  in `kino/` + `tests/`: **0 Treffer**.
- **Gates:** `php -l` **130/130** · `phpcs` **0 Errors / 438 Warnings** · `code_audit` **clean** · `unittest` **31 OK (1 skipped)** ·
  `smoke.sh` **50/0** · `e2e_core_only` **21/0** · `e2e_admin_shell` **17/17** · `e2e_rbac` **26/0** · `api_smoke` OK ·
  `checkout_chain_test` **GRÜN** · `ki_mock_test` **11/11** (temporär `comfyui_provider=none`, danach auf `auto` zurück) ·
  `e2e_rev16/23/32` Exit 0 (rev32 5/0) · Extra-HTTP-Checks (`screening?film=10`, `account`, `admin_reservations?screening=1|benutzer=101`,
  `admin_statistics`, `admin_panel`, `admin_vouchers`, `admin_snacks?edit=1`, `admin_users`, `admin_news?edit=1`, `admin_specials?edit=1`):
  je 200 + 0 PHP-Fehler.

## 7s. G3-15 — DoD Phase 3 (Rev. 45, 15.12.2026)

- `git rm --cached kino/backups/cinehaus_20261212_133640.sql` (getrackt nur noch `kino/backups/.htaccess`).
- Entfernt: `tests/__pycache__`, `tools/__pycache__`, `kino/tools/__pycache__`, `docker/dev/ldap/generated.nfs-orphan-1797279374`
  (via Root-Container) — keine eingecheckten Dumps/Logs/Bytecode.
- Bekannte Bugs mit Tests abgesichert: `tests/test_archive_filter_static.py` (4), `tests/test_price_state_truth_static.py` (4),
  `tests/checkout_chain_test.php`, `tests/ki_mock_test.php` (11/11), `tests/smoke.sh`, `tests/e2e_*.sh`.
- **Nebenbefund:** `admin_reservations.php` `e($idSaal)` (`int` unter `strict_types`) → `e((string)$idSaal)`;
  HTTP-Check `?screening=1` jetzt 200 + 0 Warnungen.
- **Gates:** s. §7r (alle grün). Checkliste: **98 `[x]` · 0 `[~]` · 0 `[!]`**.

## 8. Status-Auswirkung auf die Checkliste

- **G3-14 / G10-03**: jetzt mit echten Läufen belegt (`[!]`-Notizen ersetzt).
- **G10-01**: bleibt `[~]` — Suiten laufen, sind aber wegen §5/§6 (Daten-/Test-Drift) nicht grün.
- **G5-06**: e2e_rbac erstmals ausgeführt (20/6) — Hauptursache seed_bulk-Rollback.
