# 05 — ROLES, PERMISSIONS & ADMIN PORTAL (Phase 5)

**Ziel:** Klare Rollenhierarchie, lückenloses RBAC, überarbeitetes Admin- und Mitarbeiter-Portal.
**Status:** [ ] Todo — Freigabe Gate G4.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` (`blueprints/architecture/rbac-auth.md`, `workflows/03-testing-verification.md`, `finops/`).
> **Projekt-Tier: Tier 3 (Multi-Service).** Ergänzt: **FE-Visibility vs. BE-Enforcement** (unabhängig testbar) + Kostenhinweis.

## 1. Ist-Stand RBAC
- Hierarchie: `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`.
- 8 Rollen (`PersonalRolle`): theater_management, program_planning, box_office, admission, concessions_bar, projectionists, marketing_events, accounting.
- Rechte (`RolleRecht`, 31 Keys) + Mapping `seiten_recht_map()` (`admin_panel`, `admin_films`, `admin_schedule`, `admin_reservations`, `admin_news`, `admin_specials`, `admin_snacks`, `admin_vouchers`, `admin_receipts`, `admin_statistics`, `admin_timeline`, `admin_employees`, `admin_users`, `admin_guestbook`, `management`).
- LDAP-Gruppen = Rollen-Schlüssel = Nextcloud-Gruppen (JIT-Sync).

## 2. Ziel: Route → Recht → Rolle (vollständige Matrix)
| Admin-Route | Recht (Soll) | Mindest-Rolle |
|---|---|---|
| `admin_panel` | `dashboard.view` | personal |
| `management` | `management.view` | personal |
| `admin_films` | `films.manage` | program_planning |
| `admin_schedule` | `screenings.manage` | program_planning |
| `admin_timeline` | `planner.gantt` | program_planning |
| `admin_reservations` | `bookings.view` | box_office/admission |
| `admin_vouchers` | `vouchers.redeem` | box_office |
| `admin_receipts` | `receipts.preview` | accounting |
| `admin_snacks` | `snacks.manage` | concessions_bar |
| `admin_news` | `news.manage` | marketing_events |
| `admin_specials` | `specials.manage` | marketing_events |
| `admin_statistics` | `stats.view` | theater_management |
| `admin_users` | `employees.view` | theater_management |
| `admin_employees` | `employees.manage` | **mgmt only** |
| `admin_guestbook` | `guestbook.moderate` (neu) | marketing_events |
| `admin_system` | `system.manage` | **mgmt only** |
| `admin_ai` | `ai.manage` (neu) | **mgmt only** |
| `admin_knowledge` | `knowledge.manage` (neu) | **mgmt only** |
| `admin_api` / `admin_api_view` | `api.manage` (neu) | **mgmt only** |
| `admin_nextcloud` | `nextcloud.manage` (neu) | **mgmt only** |
| `admin_containers` | `containers.view` (neu) | **mgmt only** |

> **Lücke:** neue Rechte (`guestbook.moderate`, `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`) existieren im Code ggf. noch nicht in `RolleRecht`/`seiten_recht_map` → Phase-5-Migration.

## 3. Mitarbeiter-Portal (Redesign)
- Task-orientierte Startseite: „Was ist jetzt zu tun?“ (offene Stornos, heutige Vorstellungen, Kasse).
- Module nach Rolle: Kasse (POS), Reservierungen/Check-in, Snacks/Bar, Belege, News.
- Keine Admin-Klon-Oberfläche; nur zugewiesene Rechte sichtbar.
- Self-Service: Passwort ändern, Sitzungen, Rollenübersicht (read-only).

## 4. Admin-Portal (Overhaul)
- Gruppierte IA: Programm · Vertrieb · Katalog · Haus · Personal · System · KI.
- Globale Suche/Command-Palette; konsistente Breadcrumbs.
- Audit-/Health-Widgets (Container-Status, letzte Fehler, KI-Status).
- Klare „Break-glass“-Kennzeichnung (Admin 130 lokal).

## 5. Governance
- Neue Rolle ⇒ `PersonalRolle` + `RolleRecht` + `seiten_recht_map` + LDAP-Gruppe + NC-Gruppe.
- Revisionssichere Migration + `e2e_rbac.sh`-Matrix erweitern.

## 6. DoD (Phase 5)
- [ ] Jede Admin-Route hat ein Recht + Mindestrolle (Matrix vollständig).
- [ ] Fehlende Rechte migriert (`RolleRecht`/`seiten_recht_map`).
- [ ] Employee-Portal task-orientiert, RBAC-konform.
- [ ] `rbac_matrix.csv` erweitert und grün.

---

## 7. Frontend-Visibility vs. Backend-Enforcement (Entkopplung)

> Ziel: Das UI *zeigt/versteckt* nur; das Backend **erzwingt** Rechte. Beide Schichten unabhängig testbar.

| Aspekt | Frontend (UI) | Backend (Enforcement) |
|---|---|---|
| Rollen-Sichtbarkeit | blendet nicht erlaubte Module/CTAs aus | reine Anzeige-Hilfe, kein Sicherheitsanspruch |
| Zugriffs-Kontrolle | – | `requireRecht()` / `requireRolle()` bei **jedem** Request |
| Contract | erhält erlaubte Aktionen/Navigation als JSON | verweigert unerlaubte Aktion mit 403 |
| Test | UI-Test: Element sichtbar/unsichtbar (Mock-Nutzer) | RBAC-Matrix `e2e_rbac.sh` **ohne** UI |

**Constraint:** Kein Recht entfällt — die Matrix in §2 bleibt; das FE konsumiert nur die vom BE gelieferten Rechte (Server führt immer die Autorität).

## 8. Kostenhinweis (FinOps)
- RBAC-/Audit-Logtabellen (`AenderungsLog`, `ApiZugriff`) mit Retention prunen (`finops/infrastructure-cost-control.md`).
- Neue Rechte/Migrationen als **Contracted Change** (expand → migrate → contract) statt Big-Bang.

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
*Template-Alignment: `blueprints/architecture/rbac-auth.md`, `workflows/03-testing-verification.md`, `finops/infrastructure-cost-control.md`.*
