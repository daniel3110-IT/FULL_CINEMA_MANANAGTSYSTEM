# 00 — Chat-Handoff / Weiter-machen (KI_CINEHAUS, Phase 2)

> **Zweck:** Zustand für einen Chat-Neustart / neue Session — damit an genau dieser Stelle weitergearbeitet werden kann.
> **Stand:** 15.12.2026 (Endstand Batches 1 + A–P: 98 `[x]` · 0 `[~]` · 0 `[!]` · 0 offen) · **Ablage:** `docs/00_future_project/rcode_capture-code-implementer/doku/chat/00_CHAT_HANDOFF_WEITERMACHEN.md`
> **ROOT:** `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`
> **Erste Datei, die eine neue Session lesen soll:** diese Datei → dann `analyse_implementierung/03_step_by_step_implementierung.md`.

## 1. Wo alles liegt

| Pfad (relativ zu ROOT) | Inhalt |
|---|---|
| `docs/00_future_project/rcode_capture-code-implementer/analyse_implementierung/01_audit_und_fehleranalyse.md` | Befunde C-01…C-06, M-01…M-19, m-01…m-08 |
| `…/analyse_implementierung/02_architektur_und_design_plan.md` | Ziel-Architektur, Contracts, RBAC, KI, FinOps |
| `…/analyse_implementierung/03_step_by_step_implementierung.md` | **Checkliste G1–G10 + Abschluss (98 Einträge)** — SSOT für Status |
| `…/analyse_implementierung/04_doku_updates_ki_cinehaus.md` | Doku-Patches A–K |
| `…/audit_Planung_dodu/01–08_*.md` | Phase-1-Audit |
| `…/doku/` | Arbeitsergebnisse/Reports (siehe §3) |
| `…/doku/chat/` | Chat-Handoff, Briefing, Planungs-Bundle, Chat-Export |
| `…/_project_projekt_manahmet tempalet/` | Projekt-Template (FinOps/Rollen/Workflows) |

## 2. Aktueller Status (15.12.2026)

**Checkliste `03_step_by_step_implementierung.md`: 98 × `[x]` · 0 × `[~]` · 0 × `[!]` · 0 × `[ ]`** (98 gesamt; Batches 1 + A–P abgeschlossen; G3-09 Admin-i18n 21/21, G3-01 PDO-Migration, G3-15 DoD Phase 3 = `[x]`).
Legende: `[x]` umgesetzt · `[~]` teilweise · `[!]` blockiert/nicht umgesetzt (Begründung steht in derselben Zeile). Details: `doku/abnahme_protokoll.md`.

- **Phase 1B** (Planungsdokumente): 4/4 `[x]`
- **Gate G1** (A-09…A-12): 4/4 `[x]` — Verifikationsbasis (Pages-Matrix, Konfig-Keys, Code-Audit, FK/Index)
- **Gate G2** (Doku-Fixes): 11/11 `[x]` — Links, Index, API, Datenmodell, current_state, neue Docs, Rev. 44a/45, Testmatrix, OpenAPI
- **Gate G3**: **15/15 `[x]`** — inkl. **G3-09 Admin-i18n `[x]`** (Shell + 21/21 Seiteninhalte, Belege §7i–§7q), **G3-01 PDO-Migration `[x]`** (Shim entfernt, 0 Reste, §7r), **G3-15 DoD Phase 3 `[x]`** (§7s) sowie G3-02 Trailer deprecated, G3-14 Code-Gates grün
- **Gate G4**: alle `[x]` (Tokens, A11y, Branding, Login-Tabs G4-03, G4-09 DoD mit ehrlicher Lighthouse-`[!]`-Notiz)
- **Gate G5**: alle `[x]` (G5-02 Rechte-Migration, G5-06 `e2e_rbac` 26/0 GRÜN, G5-03 Employee-Panel, G5-04 Breadcrumbs/Befehlspalette, G5-07 DoD)
- **Gate G6**: alle `[x]` (G6-01 Registry + `ai_provider`, G6-02 admin_ai Datalists/Fallback, G6-03 Employee-Tool `ai.use`, G6-04 KiLog-Konsolidierung, G6-07 Kennzahlen, G6-09 Mock-Tests 11/11, G6-10 DoD)
- **Gate G7**: alle `[x]` (G7-01 Checkout-Kette + `tests/checkout_chain_test.php`, G7-02 Rabatt, G7-03 Cross-Links, G7-04 Film-Rezensionen, G7-05 IAM-Button, G7-06 API v1.x + OpenAPI, G7-07 DoD)
- **Gate G8**: alle `[x]` (G8-01 Contract, G8-02 Pilot-Split 6 Seiten → `controllers/`+`views/`, G8-03 Test-Trennung, G8-04 Preis-Regressionstest, G8-05 e2e_rbac, G8-06 KI-Mock)
- **Gate G9**: alle `[x]` (G9-02 Routing-Anzeige, G9-03 Health-/RAG-Dateicache, G9-04 Rate-Limit 429 + Idempotency-Key/Tabelle `ApiIdempotenz`, G9-05 `cli/prune.php`, G9-06 KiLog-Kosten, G9-07 Limits verifiziert, G9-08 DoD)
- **Gate G10**: alle `[x]` (G10-01 alle Suiten grün: smoke 50/0, core_only 21/0, admin_shell 17/17, rbac 26/0, rev32 5/0, api_smoke OK; G10-02 SQL-Import 2× idempotent; G10-03 Code-Gates)
- **Abschluss-Checkliste:** 7 `[x]` (Core-only-Gate GRÜN: `e2e_core_only.sh` 21 OK / 0 FAIL)

## 3. Erstellte/geänderte Artefakte (Auszug)

**Neu in `…/doku/`:**
`pages_route_guard_matrix.md`, `konfiguration_keys.md`, `code_audit_findings.md`, `db_fk_index_report.md`, `csrf_audit.md`, `pdo_migration_inventory.md`, `performance_review.md`, `a11y_audit.md`, `abnahme_protokoll.md`, `chat_export_phase2_g1_2026-12-15.md`, **`code_gates_2026-12-15.md`** (Code-Gates + Runtime-Befunde)
(bereits vorhanden in `doku/chat/`: `00_CHAT_BRIEFING.md`, `01_PLANUNG_PHASE2_BUNDLE.md`; `03…`-Reports liegen in `…/doku/`)

**Neu in `docs/`:** `02_architecture_and_design/09_archive_feature.md`, `02_architecture_and_design/10_frontend_backend_contract.md`, `03_guides/LDAP_AUTH.md`, `finops/ledger.md`

**Chat-Export Abschluss (15.12.2026):** `chat/chat_export_phase2_abschluss_2026-12-15.md`; Audit-Kopien `chat/abnahme_protokoll.md`, `chat/a11y_audit.md`.

**Neu im Code/Repo:** `kino/contracts/{README.md,module_envelope.json,api_v1_error.json,ai_endpoint.json}`, `tests/test_archive_filter_static.py`, `.github/workflows/ci.yml`

**Geändert:** `docs/README.md` (108 Links, 0 broken), `AGENT.md`, `docs/02_architecture_and_design/{02_data_model,05_api_documentation}.md`, `docs/04_status_and_history/{current_state,rev44_bugfix_summary}.md`, `docs/05_openapi/cinehaus-api-v2.yaml`, `docs/flach/TESTING_AND_QA.md`, `docs/00_future_project/README.md`, `LDAP_AUTH_FIX.md`, `kino/includes/archive_filters.php`, `kino/includes/auth.php`, `kino/api/openapi.yaml`, `kino/sql/cinehausdb.sql`, `kino/assets/css/tokens.css`, `tests/e2e_rbac.sh`, `tests/rbac_matrix.csv`, `…/analyse_implementierung/03_step_by_step_implementierung.md`

## 4. Offene Punkte (Kurzliste)

**0 × `[~]` · 0 × `[!]` · 0 × `[ ]` — alle 98 Einträge `[x]`** (Stand 15.12.2026).
- **G3-09 Admin-i18n** abgeschlossen (21/21; Belege §7i–§7q).
- **G3-01 PDO-Migration** abgeschlossen: 66 Dateien + `kino/db.php`, Shim `db()/DbConn/DbStmt/DbResult` entfernt,
  0 Reste; Details `doku/pdo_migration_inventory.md`, Belege §7r.
- **G3-15 DoD Phase 3** abgeschlossen: Backup aus Git-Index entfernt, `__pycache__`/Logs/LDAP-Orphan entfernt,
  Regressionstests grün; Belege §7s.

**Batch H (15.12.2026):** G3-09 Seiteninhalte Teil 1 — 5/21 Admin-Seiten umgestellt
(`admin_api_view`, `admin_receipts`, `admin_containers`, `admin_panel`, `admin_guestbook`); Belege: §7i.
**Batch I (15.12.2026):** G3-09 Seiteninhalte Teil 2 — 3 weitere Seiten
(`admin_timeline`, `admin_users`, `views/admin_films`) → 8/21; Belege: §7j.
**Batch J (15.12.2026):** G3-09 Seiteninhalte Teil 3 — `admin_api`, `admin_nextcloud` → 10/21; Belege: §7k.
**Batch K (15.12.2026):** G3-09 Seiteninhalte Teil 4 — `admin_schedule`, `admin_snacks` (+`_snack_form_fields`),
`admin_reservations`, `admin_vouchers` → 14/21; Belege: §7l.
**Batch L (15.12.2026):** G3-09 Seiteninhalte Teil 5 — `admin_statistics`, `admin_specials`, `admin_news` → 17/21; Belege: §7m.
**Schlussprüfung (15.12.2026):** php -l 130/130 · phpcs 0 Errors/458 Warnings · ruff 0 · code_audit clean ·
unittest 31 OK · smoke 50/0 · core_only 21/0 · admin_shell 17/17 · rbac 26/0 · api_smoke OK; Belege: §7n.
**Batch M (15.12.2026):** G3-09 Seiteninhalte Teil 6 — `admin_employees`, `admin_knowledge` → 19/21; Belege: §7o.
**Batch N (15.12.2026):** G3-09 abgeschlossen — `admin_ai` (116 Ersetzungen) + `admin_system` (132) → **21/21**;
Belege: §7p/§7q. Schlussprüfung: php -l 130/130 · phpcs 0 Errors/438 Warnings · ruff 0 · code_audit clean ·
unittest 31 OK · smoke 50/0 · core_only 21/0 · admin_shell 17/17 · rbac 26/0 · api_smoke OK.
**Batch O (15.12.2026):** **G3-01 abgeschlossen** — PDO-Migration aller 267 `db()->`-Aufrufe/Aliase in 66 Dateien,
5 Sonderfälle manuell, Shim `db()/DbConn/DbStmt/DbResult` aus `kino/db.php` entfernt, `pdo()` direkt;
`checkout_chain_test` GRÜN, `ki_mock_test` 11/11 (temporär `comfyui_provider=none`), Extra-HTTP-Checks 11 Seiten grün;
Belege §7r, Details `doku/pdo_migration_inventory.md`.
**Batch P (15.12.2026):** **G3-15 abgeschlossen** — `git rm --cached kino/backups/cinehaus_20261212_133640.sql`,
`__pycache__`/Logs/LDAP-Orphan entfernt, Nebenbefund `admin_reservations` `e((string)$idSaal)` gefixt;
Checkliste **98 `[x]` · 0 `[~]` · 0 `[!]`**; Belege §7s.

**Batch F (15.12.2026):** G8-02 Pilot-Split — 6 Seiten (`home`, `program`, `archive`, `film`, `seats`, `admin_films`)
nach `kino/controllers/` + `kino/views/` gesplittet; `kino/pages/*.php` = Delegation. Belege: §7g.
**Batch G (15.12.2026):** G3-09 begonnen — i18n-Shell (Nav/Titel/Topbar) auf `__t()`, DE/EN per Cookie verifiziert. Belege: §7h.
Frühere Batches (1, A–E) in `doku/code_gates_2026-12-15.md` §7a–§7f.

**Batches A–E (15.12.2026):** G3-02, G4-03, G5-04, G6-01, G6-02, G6-03, G6-04, G6-07, G6-09, G7-01, G7-02,
G7-03, G7-04, G7-05, G7-06, G8-03, G8-04, G8-05, G8-06, G9-02, G9-03, G9-04, G9-05, G9-06, G9-07, G10-01, G10-02,
Core-only-Gate und die DoD-Posten G4-09/G5-07/G6-10/G7-07/G9-08 — Belege `doku/code_gates_2026-12-15.md` §7a–§7f.
Dabei behoben: 3 Bugs in `kino/cli/seed_bulk.php` (FK-Reihenfolge, Snack-Dubletten, gaestebuch-Off-by-one),
Arg-Parser-Bug `generate_ai_images.php`, Test-Drift (smoke/e2e_core_only/e2e_admin_shell/rbac_matrix/rev16/rev23/rev32),
fehlende `WikiArtikel`-Spalten in Bestands-DB (guarded ALTER); neu `kino/cli/prune.php`, `kino/includes/iam_sync_lib.php`,
`tests/ki_mock_test.php`, `tests/checkout_chain_test.php`, `tests/test_price_state_truth_static.py`.

## 5. Blocker / Tooling (wichtig für neue Session)

**Stand 15.12.2026 — funktioniert:** Die Agent-Shell läuft im Flatpak-Sandbox; Host-Tools sind über
`flatpak-spawn --host` erreichbar (Override gesetzt): PHP 8.5.4, PHPCS 4.0.4, ruff 0.17.7,
Docker 29.1.3 / Compose 2.40.3, mariadb-Client, Python 3.14.4, git 2.53.

**Wichtig — die Terminalshell fängt keine Ausgabe ab:** Befehle werden ausgeführt, liefern aber keinen
Output zurück (Logs zeigen nur „Running command"). Arbeitsmuster: Skript in `…/1.VSCode _WP/cline_tmp/xyz.sh`
schreiben, per `flatpak-spawn --host bash <skript> <out-datei>` starten, Ergebnis per Read aus `<out-datei>`
holen. Sandbox-`/tmp` ≠ Host-`/tmp` → Austauschdateien im Workspace ablegen.

**Docker:** `docker compose up --build` scheitert an `credsStore: docker-credential-desktop`
(`~/.docker/config.json`, Docker-Desktop-Altlast) → `docker compose up -d` nutzt die lokalen Images.
DB hat keinen Host-Port (nur internes Netz): `MYSQL_HOST=<db-IP>` aus `docker inspect cinehaus-db` setzen
(Netz `cinehaus_integration`) oder `mariadb` per `docker exec`. `docker/dev/.env` ist gitignored;
`NEXTCLOUD_TRUSTED_DOMAINS` braucht Anführungszeichen (sonst bricht `bin/ldap-render.sh` beim Sourcen).

**Falls die Overrides neu gesetzt werden müssen:**
```bash
flatpak override --user --talk-name=org.freedesktop.Flatpak com.visualstudio.code
flatpak override --user --filesystem=/var/run/docker.sock com.visualstudio.code
# VS Code neu starten, dann testen:
flatpak-spawn --host php -v
flatpak-spawn --host phpcs --version
flatpak-spawn --host ruff --version
flatpak-spawn --host docker compose version
```
Alternativ: VS Code nicht als Flatpak nutzen oder Befehle in einem Host-Terminal ausführen.

**Host-Installation (Beispiel Ubuntu/Debian; andere Distros analog):**
```bash
sudo apt install -y php-cli php-mysql php-mbstring php-curl php-ldap php-xml php-zip php-codesniffer mariadb-client docker.io docker-compose-v2
python3 -m pip install --user ruff
sudo usermod -aG docker "$USER"   # danach neu anmelden
```
Fedora: `sudo dnf install -y php-cli php-mysqlnd php-mbstring php-curl php-ldap php-xml php-zip phpcs mariadb docker docker-compose` + `sudo systemctl enable --now docker`; openSUSE/Arch analog (Details in vorheriger Chat-Nachricht).

## 6. Nächste Arbeitsschritte (Reihenfolge)

Stand 15.12.2026: **Batches 1 + A–P erledigt** (**98 `[x]` · 0 `[~]` · 0 `[!]` · 0 offen**). Belege in
`doku/code_gates_2026-12-15.md` §7a–§7s; alle Suiten grün (smoke 50/0, core_only 21/0, admin_shell 17/17,
rbac 26/0, rev32 5/0, api_smoke OK, checkout_chain_test GRÜN, ki_mock_test 11/11, unittest 31 OK);
phpcs 0 Errors/438 Warnungen, ruff 0, code_audit clean, php -l 130/130.

**Keine offenen Phase-3-Blöcke mehr:**
1. **G3-09 `[x]` — Admin-i18n:** 21/21 Admin-Seiteninhalte (Belege §7i–§7q).
2. **G3-01 `[x]` — PDO-Migration:** 267 Aufrufe/Aliase in 66 Dateien migriert, Shim entfernt,
   0 `db()`-Reste (Belege §7r; `doku/pdo_migration_inventory.md`).
3. **G3-15 `[x]` — DoD Phase 3:** Cleanup + Regressionstests (Belege §7s).

Für kommende Aufgaben: Änderungen mit `php -l`, `phpcs`, `code_audit.py`, `unittest`, `smoke_run.sh`/`e2e_run.sh`
und Container-Tests absichern; Checkboxen/Doku/Handoff nach demselben Muster nachziehen.

## 7. Verbindliche Regeln (Kurzfassung)

- Stack: PHP 8.5, MariaDB 11.4, Apache mod_php, Vanilla JS/CSS — **kein Framework, kein Composer, kein npm/Build, keine CDNs**.
- `declare(strict_types=1);`, Output immer `e()`, POST-Formulare mit `csrf_token()`/`csrf_verify()`, Guards `requireRolle()`/`requireRecht()` vor Datenzugriff.
- interne Helper: `['ok'=>bool,'data'=>mixed,'error'=>string]`, kein HTML; DB-Spalten deutsch (eingefroren), neue UI-Labels englisch.
- Keine Secrets in Code/Doku (Demo-Passwörter = fiktiv); keine erfundenen Pfade/Symbole.
- Plan-vor-Act, atomare Diffs, Regressionscheck je Gate; Doku-Index `docs/README.md` = SSOT-Startseite.

## 8. Start-Prompt für die neue Chat-Session

> „Lies zuerst `docs/00_future_project/rcode_capture-code-implementer/doku/chat/00_CHAT_HANDOFF_WEITERMACHEN.md`,
> danach `doku/code_gates_2026-12-15.md` (§7a–§7s) und `analyse_implementierung/03_step_by_step_implementierung.md`.
> Stand: **98 `[x]` · 0 `[~]` · 0 `[!]` · 0 offen** — Phase 3 ist vollständig abgeschlossen (G3-01 PDO,
> G3-09 Admin-i18n, G3-15 DoD). Offen sind nur neue Aufgaben/Fixes.
> Die Host-Tools laufen über `flatpak-spawn --host`; die Terminalshell fängt keine Ausgabe ab — Befehle als Skript in
> `…/1.VSCode _WP/cline_tmp/` schreiben und Ergebnis per Read aus der Ausgabedatei holen.
> Docker-Stack läuft (healthy); Hilfsskripte: `…/1.VSCode _WP/cline_tmp/{smoke_run,e2e_run,gate_final,count_boxes}.sh`;
> PHP-Tests im Container: `tests/ki_mock_test.php`, `tests/checkout_chain_test.php` (docker cp + `KINO_ROOT=/var/www/html`).
> Prüfe neue Aufgaben gegen Checkliste/Doku und aktualisiere Checkboxen + Doku ehrlich nach jedem Batch."

