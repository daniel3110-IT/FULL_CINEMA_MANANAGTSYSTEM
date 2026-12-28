# 03 — BUGS, REMOVALS & REFACTORING (Phase 3)

**Ziel:** Dead Code/Altlasten entfernen, Bugs/Sicherheit/Qualität härten, Tech-Debt abbauen.
**Status:** [ ] Todo — Kandidaten gesammelt; Tiefenprüfung nach Gate G2.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` (`AGENTS.md`, `workflows/04-debugging-postmortem.md`, `blueprints/architecture/contract-first-design.md`, `finops/`).
> **Projekt-Tier: Tier 3 (Multi-Service).** Ergänzt: **Frontend/Backend-Entkopplung** und **FinOps-Kostenmaßnahmen**.

> Jede Zeile wird zu einer atomaren Aufgabe in `08_STEP_BY_STEP_EXECUTION_TASKS.md` (Präfix `B-`).

## 1. Dead Code / Altlasten (Removal-Kandidaten)
| ID | Artefakt | Befund | Aktion |
|---|---|---|---|
| B-01 | `kino/includes/db.php` Legacy-`mysqli`-Shim (`db()`) | gemischt mit nativem `pdo()`; 100+ Alt-Aufrufe | schrittweise auf `pdo()` migrieren, Shimon danach entfernen |
| B-02 | `Film.Trailer` / `Film.TrailerEnUrl` | seit Rev. 24 nicht mehr gelesen (nur Alt-Daten) | Spalten erst nach Datenprüfung entfernen (Migration) |
| B-03 | `kino/backups/cinehaus_*.sql` | eingechecktes DB-Dump im Webroot | aus Repo entfernen + `.gitignore` (nur `.htaccess` behalten) |
| B-04 | `docker/dev/ldap/generated.nfs-orphan-*` | NFS-Artefakt, nicht vom Build genutzt (`COPY generated/`) | löschen (sofern Permissions es erlauben) |
| B-05 | `*/__pycache__/` | Python-Bytecode eingecheckt | `.gitignore` + entfernen |
| B-06 | `logs/*.log` | Laufzeit-Logs im Repo | `.gitignore` + entfernen |
| B-07 | `docs/archive/legacy/*` | bewusst Alt (Schulprojekt) | behalten, aber nicht im Hauptindex verlinken |
| B-08 | `kino/api/openapi.yaml` vs. `docs/reference/openapi/…v2` | zwei Specs (v1/v2) | klar trennen (v1 implementiert, v2 Ziel) |

## 2. Bugs / Logikfehler (Kandidaten, zu verifizieren)
| ID | Ort | Symptom | Fix-Ansatz |
|---|---|---|---|
| B-09 | `pages/login.php` | bei aktivem LDAP + falschem LDAP-Passwort kein lokaler Break-glass-Fallback (by design) | dokumentieren + ggf. `mgmt`-Break-glass separat erlauben |
| B-10 | `auth_ldap.php` | Provisionierung adoptiert bestehende Seed-Konten (Name/PassHash) — Duplikat-Schutz | Tests für Adopt/Neu-Fälle |
| B-11 | `api/index.php` | 21 Endpunkte, Doku nennt 11 | Doku-Fix (Phase 2) + Route-Regressionstest |
| B-12 | `archive_filters.php` | LIKE-Wildcards nur teilweise escaped | ESCAPE-Klausel + Test |
| B-13 | `admin_*` Seiten | i18n teils DE-only | `__t()` konsequent (Phase 4) |
| B-14 | `pages/seats.php` | Lounge-Sperre nur bei `ID_Special` — Grenzfälle prüfen | Guard-Test |

## 3. Sicherheit
| ID | Thema | Status | Maßnahme |
|---|---|---|---|
| B-15 | CSRF auf allen POST-Formularen | überwiegend vorhanden | systematisch prüfen (alle `$_POST`) |
| B-16 | Secret-Handling | `.env`-only (gut) | `LDAP_AUTH_FIX.md` enthält Dev-Demo-Passwort → als „dev/fiktiv“ kennzeichnen |
| B-17 | `test_credentials.md` | fiktiv, committed | Policy-Check automatisieren (`code_audit.py`/Test) |
| B-18 | Rate-Limit/Login | vorhanden | Brute-Force-Tests ergänzen |
| B-19 | API-Token | Header/Query | Query-Token nur für Tests dokumentieren |

## 4. Performance / Qualität
| ID | Thema | Maßnahme |
|---|---|---|
| B-20 | Fehlende Indizes (Archiv/Filter) | Rev. 44 Indizes prüfen (`IDX_Film_classic/_serie/_jahr`) |
| B-21 | N+1-Queries in Listen | gezielte Joins statt Schleifen |
| B-22 | PHPCS/Ruff/`code_audit.py` | Findings einsammeln und abarbeiten |
| B-23 | Doppelte CSS/JS-Tokens | Designsystem konsolidieren (Phase 4) |

## 5. Refactorings (strukturell)
- **B-24** Einheitliche DB-Zugriffsstrategie (nur `pdo()`).
- **B-25** Admin-Shell/RBAC zentralisieren (jede Admin-Route in `seiten_recht_map`).
- **B-26** `pages/*` Controller/View-Trennung dokumentieren (kein Framework → Konvention festhalten).
- **B-27** Einheitlicher Fehler-/Flash-Mechanismus (`fehler`/`erfolg` konsistent).

## 6. Definition of Done (Phase 3)
- [ ] Keine eingecheckten Dumps/Logs/Bytecode.
- [ ] `php -l`/PHPCS/Ruff/`code_audit.py` grün (oder dokumentierte Ausnahmen).
- [ ] Bekannte Bugs mit Test abgesichert.
- [ ] Security-Checkliste (CSRF, Secrets, Rate-Limit) verifiziert.

---

## 7. Frontend/Backend-Entkopplung (Refactor, Fortsetzung von B-26)

> Ziel: `pages/*` (View) und `includes/*` (Logik) sauber trennen, damit UI und Backend **unabhängig testbar** sind.
> Referenz: `blueprints/architecture/contract-first-design.md`, `workflows/02-architecture-incremental.md`.

| ID | Refactor | Ist | Soll |
|---|---|---|---|
| B-FE-01 | View/Logik-Trennung | `pages/*` = Controller + HTML | `pages/*` = View + dünner Controller → `includes/*` |
| B-FE-02 | HTML-freie Logik | Helfer geben HTML aus (Badges/Widgets) | HTML nur im View; Helper liefern Daten |
| B-FE-03 | Contract-Grenze | direkte PHP-Calls aus der View | JSON/`{ok,data,error}` + dokumentierter Contract |
| B-FE-04 | Test-Trennung | keine Trennung | Backend-Unit **ohne** UI; FE-Tests gegen **Mock-API** |
| B-FE-05 | State-Wahrheit | Preise/Rechte im View verzweigt | serverseitige Neuberechnung, im Contract festgehalten |

**Constraint:** Kein Feature entfällt — der Refactor ist rein strukturell; Routen/Guards/Verhalten bleiben identisch (Regressions-Check via `workflows/05`).

## 8. Kostenoptimierung (FinOps)

> Referenz: `finops/llm-token-optimization.md`, `finops/infrastructure-cost-control.md`.

| ID | Maßnahme | Effekt |
|---|---|---|
| C-01 | Rate-Limit + Budget-Ceiling für KI-Concierge | verhindert Runaway-Spend |
| C-02 | Health-Status cachen (nicht je Page) + Prompt-Prefix-Cache | Token-/Latenz-Reduktion |
| C-03 | RAG: TTL-Cache + Vektor-Index statt Brute-Force (bei Skalierung) | Suchkosten senken |
| C-04 | Log-/Historientabellen (`KiLog`, `ApiZugriff`, `LoginVersuch`) prunen/retention | Storage-/Query-Kosten |
| C-05 | Container-CPU/RAM-Limits + Healthchecks | OOM-/Cost-Spikes verhindern |

### Budget- & Modell-Routing (FinOps, Cap $20,00)
> Telemetrie 15.11.–15.12.2026: 99,6 % der Tokens = Prompt-Kontext → **Kontextgröße** ist der Hauptkostenhebel.

| Modell | Rolle | ~$/1M eff. | Einsatz |
|---|---|---|---|
| DeepSeek V4.1 Flash 1017 | Act/Code | 0,0063 | Codegen, Boilerplate, iterative Edits |
| DeepSeek V4 Pro 0423 | Plan/Audit | 0,2187 | Planung, Architektur, Reverse Engineering |
| Qwen4 35B A3B | Bulk-Fallback | 0,0071 | Massenedits |
| Qwen3.6 Plus | Eskalation* | 0,2620 | nur nach Freigabe |
| Qwen4 Max | Eskalation* | 1,4162 | nur nach Freigabe |
| Frontier (z. B. Claude Opus 5.5) | meiden | >0,45 | war 41,99 % Alt-Spend |

**Regeln:** Cap **$20,00** · Prompt-Caching an (Input −50…−90 %, Präfixe stabil) · Kontext prunen + frischer Thread je Aufgabenwechsel · **kein Auto-Switch** auf Qwen3.6 Plus/Qwen4 Max (stoppen + Nutzer fragen) · Budget-Check bei 50/80/100 %.
*Eskalation nur nach ausdrücklicher Freigabe. Ref: `finops/llm-token-optimization.md`, `finops/model-routing-table.md`.*

---
*Template-Alignment: `workflows/04-debugging-postmortem.md`, `blueprints/architecture/contract-first-design.md`, `finops/*`, `tiers/scaling_matrix.md` (T3).*
