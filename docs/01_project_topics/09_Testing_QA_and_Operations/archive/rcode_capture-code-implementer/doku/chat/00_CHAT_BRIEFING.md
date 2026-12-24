# 00 — Chat-Briefing: Externer Übergabe-Export (KI_CINEHAUS / Phase 2)

> **Für wen:** Externer Chat-Assistent (ohne Zugriff auf das lokale Repository).
> **Zweck:** Dieses Bundle enthält die abgeschlossene Planung (Phase 1 = Audit + Planung) als eigenständig lesbare Markdown-Dateien, damit die **Umsetzung (Phase 2)** extern durchgeführt oder geprüft werden kann.
> **Stand:** 15.12.2026 · **Quelle:** `docs/00_future_project/rcode_capture-code-implementer/`
> **Projektwurzel (ROOT)** = `/home/daniel/Schreibtisch/Dokumenet_Material/04Projekte/01ProgrammierungDaten/AI_CINEHAUS_Cinemasystem/`

## 1. Dateien in diesem Bundle

| Datei | Inhalt | Zuerst lesen? |
|---|---|---|
| `00_CHAT_BRIEFING.md` | Diese Einführung | ja |
| `01_PLANUNG_PHASE2_BUNDLE.md` | Gesamtbundle der 4 Planungsdokumente (verbatim, mit Trennmarkern): 01 Audit & Fehleranalyse · 02 Architektur- & Design-Plan · 03 Step-by-Step-Implementierung (Gates G1–G10, 87 Steps) · 04 Doku-Updates KI_CINEHAUS | danach: Teil 1 → 2 → 3 → 4 |

> Quellpfade im Original (ROOT-relativ):
> `docs/00_future_project/rcode_capture-code-implementer/analyse_implementierung/{01_audit_und_fehleranalyse.md,02_architektur_und_design_plan.md,03_step_by_step_implementierung.md,04_doku_updates_ki_cinehaus.md}`

## 2. Was bereits erledigt ist (Phase 1)

- **Phase 1A:** 4-Säulen-Audit (Logik/Lücken, Code-Struktur, Design/UX, Abgleich mit `KI_CINEHAUS/docs`).
- **Phase 1B:** 4 Planungsdokumente erstellt (liegen in diesem Bundle vor).
- Phase 1 ist **abgeschlossen** → es ist **keine** Neu-Auditierung nötig; extern beginnt Phase 2.

## 3. Was Phase 2 (extern) tun soll

1. **Teil 1** lesen: Befunde/IDs (C-xx / M-xx / m-xx) kennenlernen.
2. **Teil 2** lesen: Ziel-Architektur, Contracts, RBAC-Matrix, Design-/KI-/FinOps-Spezifikation.
3. **Teil 3** abarbeiten: **Gates G1 → G10, 87 Steps** in Reihenfolge; nach jedem Gate Regressions-Check.
   - Abhängigkeiten: G1 zuerst; danach G2; G8-01 (Contract-Dokument) und G9-01 (FinOps-Ledger) sind Querschnitts-Voraussetzungen.
   - Status: `[ ]` → `[~]` → `[x]`; Unmögliches ehrlich `[!]` mit Grund.
4. **Teil 4** anwenden: Doku-Updates in `KI_CINEHAUS/docs` (exakte Ersetzungen/Abschnitte A–K).

## 4. Arbeitsregeln (Kurzfassung u. a. aus `AGENTS.md`)

- **Plan vor Act:** erst kurzer Plan (Dateien / Vorgehen / Akzeptanz), dann ändern.
- Kleine, atomare Diffs; ein Step = ein Intent; keine unrelated Änderungen.
- **Vertical Slice:** Analyze → Specify → Plan → Implement → Tests → UI-Verify → Regression-Check; kein neuer Step bei rotem Vorgänger.
- **Never invent:** Pfade, Symbole, Endpunkte, Tabellen-/Spaltennamen, Flags und Ports werden vor der Änderung im Zieldatei-Kontext verifiziert (Read). Wenn nicht vorhanden: `[!]` + melden.
- Keine Secrets in Doku/Logs; Demo-Werte sind fiktiv.
- Keine Frameworks/Paket-Manager/CDN/Build-Step hinzufügen (Stack: PHP 8.5, MariaDB 11.4, Apache mod_php).
- Verifikation primär inhaltlich (Datei-/Code-Prüfung); Shell-Befehle nur „falls verfügbar"; nichts als bestanden melden, was nicht geprüft wurde.

## 5. Empfohlener Start-Prompt für den externen Chat

> „Lies zuerst `00_CHAT_BRIEFING.md`, dann `01_PLANUNG_PHASE2_BUNDLE.md`.
> Starte mit `03_step_by_step_implementierung.md` ab **Gate G1, Step G1-01**.
> Arbeite die Gates sequenziell ab (G1 → G10), jeweils mit Plan vor Act und Akzeptanzkontrolle.
> Dokumentiere erledigte Steps als `[x]`, Blockaden als `[!]` mit Begründung.
> Bei Unklarheiten: brich den Gate-Block ab und stelle eine kurze Rückfrage."

## 6. Grenzen dieses Exports

- Enthält **nur** die 4 Planungsdokumente (`analyse_implementierung/`) — **nicht** die 8 Quell-Auditdokumente (`audit_Planung_dodu/`) und **nicht** das Template-Verzeichnis `_project_projekt_manahmet tempalet/`.
- Der Code selbst (`kino/`, `tools/`, `tests/`, `docker/`, `docs/`) ist **nicht** Teil dieses Chat-Exports — der externe Chat kann nur planen/anleiten, nicht am Dateisystem ausführen. Für tatsächliche Änderungen muss der Plan in einer Arbeitsumgebung mit Repo-Zugriff (z. B. Cline in VS Code) ausgeführt werden.
- Zahlen/Metriken: Wo eine Zahl „zu messen" ist, steht das explizit im Plan — bitte nicht erfinden.
- Offene Verifikationspunkte bleiben gemäß `01` §7 / `04` §K markiert (z. B. `MASTER_PROJECT_PLAN.md`-Existenz, Pfad `kino/db.php`).