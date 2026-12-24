# PDO-Migrations-Inventar (G3-01 / M-08 / B-01)

> **Stand:** 15.12.2026 · **Status:** `[x]` abgeschlossen — `db()`-Shim entfernt, alle Aufrufstellen auf PDO migriert.
> **Methode:** Grep-/Codemod-Inventar über `kino/` + `tests/ki_mock_test.php`, danach `php -l`, `phpcs`, Testsuiten.

## 1. Ist-Stand vorher (gemessen 15.12.2026)

| Metrik | Wert |
|---|---|
| `db()->`-Vorkommen in `kino/` | 275 (inkl. Kommentare/Shim-Definition; 267 Aufrufe in 64 Dateien) |
| Dateien mit `db()`/Shim-Nutzung | 66 (+ `tests/ki_mock_test.php`) |
| `bind_param(`-Vorkommen | 184 (183 Aufrufe + 1 Methodendefinition im Shim) |
| `get_result(`-Vorkommen | 87 |

- `kino/db.php` stellte `pdo()` (nativ) und `db()` (mysqli-Kompatibilitäts-Shim mit `DbConn`/`DbStmt`/`DbResult`) bereit.
- Zusätzlich existierten sechs `$mysqli = db()`-Aliase (Seiten/CLI/Controllers) und ein `$db = db()` (`seed_personal`).

## 2. Durchführung (Rev. 45, 15.12.2026)

1. **Expand:** Backup `kino/`/`tests/` (`/tmp/kino_before_pdo.tar.gz`), Muster-/Sonderfall-Inventar
   (bedingtes `bind_param`, Audit-Bind, `execute()` in `if`, `send_long_data`, `num_rows`-Loops,
   `affected_rows`, `insert_id`, `$mysqli`-Aliase).
2. **Migrate (Codemod + gezielte Patches):**
   - 66 Dateien geändert (inkl. `tests/ki_mock_test.php`).
   - 178 `bind_param`+`execute()`-Paare → `$stmt->execute([...])`; 5 Sonderkonstrukte manuell
     (`api/index.php` bedingt, `auth.php` Audit, `admin_knowledge.php`, `rag.php` Blob).
   - 56 `get_result()->fetch_assoc()`, 14 `get_result()->fetch_all(...)`, 2 `fetch_row()`,
     15 `$res = ->get_result()`-Zuweisungen; 41 `fetch_all`, 56 `fetch_assoc` übrig.
   - 11 `affected_rows` → `rowCount()`, 13+2 `insert_id` → `(int)pdo()->lastInsertId()`,
     6 `$mysqli = db()` + 1 `$db = db()` entfernt, Transaktionen auf
     `pdo()->beginTransaction()/commit()/rollBack()`.
   - Ergebnis-Loops mit `num_rows` auf Arrays (`fetchAll`) + `foreach`/`count` umgestellt
     (`reservation`, `reviews`, `combo`, `screening`, `account`, `admin_reservations`).
   - `includes/members.php`: dynamisches `UPDATE` → Prepared Statement.
3. **Contract:** `kino/db.php` neu geschrieben: nur noch `pdo()` (statische PDO-Verbindung, gleiche
   Optionen inkl. `EMULATE_PREPARES`); **Shim-Klassen und `db()` entfernt**; `konfiguration()` nutzt
   `pdo()->query()->fetchAll(PDO::FETCH_ASSOC)`. Kommentare in `cli/config_check.php`/`cli/seed_films.php`
   angepasst; `phpcs.xml.dist`-Ausnahme für `db.php` entfernt.

## 3. Ergebnis (gemessen 15.12.2026)

| Prüfung | Ergebnis |
|---|---|
| `db()->`/`$mysqli`/`bind_param`/`get_result`/`MYSQLI_`/`num_rows`/`affected_rows`/`insert_id` in `kino/` + `tests/` | **0 Treffer** |
| `php -l` | **130/130 OK** |
| `phpcs` (PSR-12, 120 cols) | **0 Errors / 438 Warnings** (nur LineLength) |
| `code_audit.py` | **clean** |
| `unittest` | **31 OK (1 skipped)** |
| `smoke.sh` | **50 OK / 0 FAIL** (inkl. `seed_all.php`) |
| `e2e_core_only.sh` | **21 OK / 0 FAIL** |
| `e2e_admin_shell.sh` | **17 / 17** |
| `e2e_rbac.sh` | **26 OK / 0 FAIL** |
| `api_smoke.php` | **OK** |
| `tests/checkout_chain_test.php` (Container) | **GRÜN** |
| `tests/ki_mock_test.php` (Container, `comfyui_provider=none` temporär) | **11/11 OK** |
| `tests/e2e_rev16.sh` / `e2e_rev23.sh` / `e2e_rev32.sh` | Exit 0 (rev32: 5/0) |

- **Nebenbefund (G3-15):** `admin_reservations.php` rief `e($idSaal)` mit `int` unter `strict_types` →
  TypeError bei `?screening=<id>`; auf `e((string)$idSaal)` korrigiert und per HTTP geprüft.

## 4. Verbleibende Muster

- `pdo()->query($statischesSql)` wird für feste, nicht parametrisierte Abfragen weiterverwendet
  (wie `cli/backup.php`); alle Eingaben/Parameter laufen über `pdo()->prepare(...)->execute([...])`.
  Neue DB-Zugriffe: siehe `docs/02_architecture_and_design/07_code_style_guide.md` §2.
