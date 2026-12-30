# 08 — STEP-BY-STEP EXECUTION TASKS (Atomic Checklist)

**Zweck:** Zero-Loss-Tracker. Jede Aufgabe ist atomar, prüfbar und mit Status versehen.
**Legende:** `- [ ]` Todo · `- [~]` In Progress · `- [x]` Done · `- [!]` Blocked
**Master:** siehe `MASTER_PROJECT_PLAN.md` (Status-Tabelle + Gates).

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` — jede Aufgabe folgt dem
> **Vertical-Slice-Loop** (`workflows/05-vertical-slice-protocol.md`) inkl. DoD (`AGENTS.md` §5).
> **Projekt-Tier: Tier 3 (Multi-Service)** (`tiers/scaling_matrix.md`). Neue Gates: **G8 = FE/BE-Entkopplung**, **G9 = FinOps**, **G10 = Budget-Pacing**. Kontext-Budgets: `TEMPLATE_INDEX.md` §2.
> **Budget-Cap: $20,00** · Modell-Routing: Plan = `deepseek-v4-pro`, Act = `deepseek-v4.1-flash-1017`; Eskalation (Qwen3.6 Plus/Max) **nur nach Freigabe**. Prompt-Caching + Kontext-Pruning. Details: `finops/`.

---

## Gate G0 — Setup
- [x] **S-01** `MASTER_PROJECT_PLAN.md` erstellt.
- [x] **S-02** Ordner `docs/00_future_project/Vorbereitung_Phase/` erstellt.
- [x] **S-03** 8 Sub-Dokumente (01–08) erstellt.
- [x] **S-04** Status-Tabelle/Gates im Master angelegt.

## Gate G1 — Phase 1 (Audit) + Phase 2 (Gap)
### Audit (`01`)
- [x] **A-01** Repo-Scan (541 Pfade) durchgeführt.
- [x] **A-02** 49 Routen inventarisiert.
- [x] **A-03** 21 API-Endpunkte inventarisiert.
- [x] **A-04** 33 DB-Tabellen (Basis) inventarisiert.
- [x] **A-05** ~150 Includes-Funktionen inventarisiert.
- [x] **A-06** 23 CLI + 15 Tests + Tools/Sims inventarisiert.
- [x] **A-07** 4 Nutzer-Journeys dokumentiert.
- [x] **A-08** Integrationspunkte + Risiko-Register angelegt.
- [ ] **A-09** Jede `pages/*.php` gegen Route/Guard/RBAC mappen (Feinmatrix).
- [ ] **A-10** Alle `Konfiguration`-Keys inventarisieren.
- [ ] **A-11** `code_audit.py`/PHPCS/Ruff-Lauf + Findings einpflegen.
- [ ] **A-12** FK-/Index-Integrität (34 Tabellen mit FilmReihe) bestätigen.

### Gap (`02`)
- [x] **G-01** API-Doku 11→21 Endpunkte markiert.
- [x] **G-02** Veraltete Base-URL markiert.
- [x] **G-03** README-Kennzahlen (Rev. 39) markiert.
- [x] **G-04** Tabellenzahl 33→34 markiert.
- [x] **G-05** fehlende Index-Einträge markiert.
- [x] **G-06** `current_state`-Veraltung markiert.
- [x] **G-07** OpenAPI v1/v2-Mismatch markiert.
- [x] **G-08** Broken Links (`docs/architecture/guidelines/`) markiert.
- [x] **G-09** Revisions-Kollision „Rev. 44“ markiert.
- [x] **G-10** Undokumentierte Features (U-01…U-10) gelistet.
- [ ] **G-11** Link-/Zeilen-Vollabgleich (alle docs) abschließen.
- [ ] **G-12** **STOP → Kundenfreigabe Gate G1**.

## Gate G2 — Phase 3 (Bugs/Removals/Refactor)
- [ ] **B-01** `mysqli`-Shim migrieren/entfernen.
- [ ] **B-02** `Trailer`-Spalten prüfen/entfernen.
- [ ] **B-03** `kino/backups/*.sql` aus Repo.
- [ ] **B-04** `generated.nfs-orphan-*`, `__pycache__`, `logs/*.log` entfernen + `.gitignore`.
- [ ] **B-05** OpenAPI v1/v2 trennen.
- [ ] **B-06** Login/Break-glass-Verhalten dokumentieren/testen.
- [ ] **B-07** LDAP-Provisionierung Adopt/Neu testen.
- [ ] **B-08** Archiv-Filter `LIKE`-ESCAPE + Test.
- [ ] **B-09** i18n-Admin-Seiten via `__t()`.
- [ ] **B-10** Lounge-/Sitz-Guards testen.
- [ ] **B-11** CSRF-Audit aller POST-Formulare.
- [ ] **B-12** Secret-/Doku-Policy-Check automatisieren.
- [ ] **B-13** Performance-Indizes/N+1 prüfen.
- [ ] **B-14** PHPCS/Ruff/`code_audit.py` grün.
- [ ] **B-15** DoD Phase 3 verifiziert.

## Gate G3 — Phase 4 (UI/UX/Branding)
- [ ] **U-01** Design-Tokens (Farben/Typo/Spacing/Radius) definieren.
- [ ] **U-02** Komponentenbibliothek (Buttons/Inputs/Cards/Badges/…) konsolidieren.
- [ ] **U-03** Einheitliches Login-/Auth-Erlebnis (Kunde/Personal).
- [ ] **U-04** `KI_CINEHAUS`-Logo + Favicon + Social-Preview.
- [ ] **U-05** Header/Nav/IA konsolidieren.
- [ ] **U-06** Admin-/Employee-Navigation angleichen.
- [ ] **U-07** Responsive/A11y-Audit (Kontrast, Fokus, Touch).
- [ ] **U-08** Dark/Light + `prefers-reduced-motion`.
- [ ] **U-09** DoD Phase 4 verifiziert.

## Gate G4 — Phase 5 (Rollen/Admin)
- [ ] **R-01** Route→Recht→Rolle-Matrix vollständig.
- [ ] **R-02** Fehlende Rechte migrieren (`RolleRecht`,`seiten_recht_map`).
- [ ] **R-03** Employee-Panel task-orientiert.
- [ ] **R-04** Admin-Panel gruppierte IA + Command-Palette.
- [ ] **R-05** Audit-/Health-Widgets.
- [ ] **R-06** `rbac_matrix.csv` erweitern, `e2e_rbac.sh` grün.
- [ ] **R-07** DoD Phase 5 verifiziert.

## Gate G5 — Phase 6 (KI)
- [ ] **AI-01** Provider-Registry + Migration.
- [ ] **AI-02** Admin-KI-UI (Modelle, Test, Presets, Fallback).
- [ ] **AI-03** Employee-KI-Tools je Recht (`ai.use`).
- [ ] **AI-04** `ki_*`/`llm_bridge` konsolidieren.
- [ ] **AI-05** RAG-Workflow (Index/Fortschritt/Fehler).
- [ ] **AI-06** Bildgenerierung im UI + Offline-Fallback.
- [ ] **AI-07** `KiLog`-Dashboard.
- [ ] **AI-08** `api/ai.php` dokumentieren + Limits.
- [ ] **AI-09** Tests (Provider-Mock/Embedding/Bild).
- [ ] **AI-10** DoD Phase 6 verifiziert.

## Gate G6 — Phase 7 (Feature-Brücken)
- [ ] **F-01** Checkout-Kette (Zahlung→Rechnung→Mail→Webhook).
- [ ] **F-02** Mitglied-Rabatt/Vorteile durchgängig.
- [ ] **F-03** Archiv↔Filmdetail↔Programm.
- [ ] **F-04** Film-Rezensionen auf Filmdetail.
- [ ] **F-05** IAM-Sync-Button/Task im Admin.
- [ ] **F-06** API v1.x + OpenAPI.
- [ ] **F-07** DoD Phase 7 verifiziert.

## Gate G7 — Phase 8 (Umsetzung/QA)
- [ ] **Q-01** Alle Tests grün (`smoke`, `api_smoke`, `e2e_*`, `rbac`).
- [ ] **Q-02** SQL-Roundtrip (Import ×2, 0 Duplikate).
- [ ] **Q-03** `php -l`/PHPCS/Ruff/`code_audit.py` grün.
- [ ] **Q-04** Doku final (Index, API, Datenmodell, Guides).
- [ ] **Q-05** Regressions-/Abnahme-Protokoll.

## Gate G8 — Frontend/Backend-Entkopplung (neu, Template-Alignment)
- [ ] **F-FE-01** Contract-Dokument View↔Logik (`{ok,data,error}`/JSON) anlegen.
- [ ] **F-FE-02** `pages/*` in View + dünnen Controller aufteilen; HTML-freie `includes/*` (B-FE-01/02).
- [ ] **F-FE-03** Backend-Unit-Tests **ohne** UI; FE-Tests gegen **Mock-API**.
- [ ] **F-FE-04** State-Wahrheit (Preis/Belegung/Rechte) im Contract fixieren + Regressionstest.
- [ ] **F-FE-05** RBAC: FE-Visibility (Hide) vs. BE-Enforcement (403) trennen + `e2e_rbac.sh` (ohne UI).
- [ ] **F-FE-06** KI-Contract (UI → `api/ai.php`) + Mock-Provider für Tests.

## Gate G9 — FinOps / Kostenoptimierung (neu, Template-Alignment)
- [ ] **C-01** Cost-Ledger (`finops/cost-tracking-template.md`) anlegen + Budget-Ceiling je Feature.
- [ ] **C-02** Modell-Routing 85/12/3 (`finops/model-routing-table.md`) + `admin_ai`-Routing.
- [ ] **C-03** Prompt-Prefix-Cache + RAG-TTL + Health-Status-Cache (`finops/llm-token-optimization.md`).
- [ ] **C-04** Rate-Limit + Idempotency-Key für KI-/POST-Endpunkte.
- [ ] **C-05** Retention/Prune für `KiLog`/`ApiZugriff`/`LoginVersuch`/`ChatNachricht`.
- [ ] **C-06** `KiLog`-Kosten-Dashboard (Tokens × Preis, Fehler, P95).
- [ ] **C-07** Container-CPU/RAM-Limits + Healthchecks + Worst-Case-Budget (`finops/infrastructure-cost-control.md`).
- [ ] **C-08** DoD: Ledger aktuell, Alerts (50/80/100 %), keine ungebremste Kostenquelle.

## Gate G10 — Budget-Pacing & Modell-Routing (FinOps, Cap $20,00)
- [ ] **BUD-01** Modell-Routing je Aufgabe fixiert (Plan = DeepSeek V4 Pro, Act = DeepSeek V4.1 Flash).
- [ ] **BUD-02** Prompt-Caching aktiv (stabile Präfixe) + Kontext-Pruning (Zeilenspannen statt Voll-Dumps).
- [ ] **BUD-03** Eskalations-Sperre: kein Auto-Switch auf Qwen3.6 Plus/Qwen4 Max (nur mit Nutzer-Freigabe).
- [ ] **BUD-04** Budget-Checkpoints 50/80/100 % je Phase; bei Überschreitung Modell downgraden.
- [ ] **BUD-05** Frischer Thread/Handoff-Summary je Aufgabenwechsel (keine 250K-Historie erneut senden).
- [ ] **BUD-06** Ledger (`finops/cost-tracking-template.md`) mit tatsächlichem Spend pflegen.
- [ ] **BUD-07** DoD: Spend ≤ $20,00; Frontier-Modelle (Claude Opus 5.5) nicht verwendet.

---
*Template-Alignment: `AGENTS.md` (Vertical-Slice/DoD), `TEMPLATE_INDEX.md`, `tiers/scaling_matrix.md` (T3), `workflows/05-vertical-slice-protocol.md`, `finops/*`. Jede Aufgabe folgt dem Vertical-Slice-Loop (analyze→…→regression-check) vor der nächsten.*
