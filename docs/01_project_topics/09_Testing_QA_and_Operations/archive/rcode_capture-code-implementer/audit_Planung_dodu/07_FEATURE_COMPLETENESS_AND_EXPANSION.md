# 07 — FEATURE COMPLETENESS & EXPANSION READINESS (Phase 7)

**Regel:** ERST bestehende Funktionen verbinden (Brücken schließen), DANN neue Features bauen.
**Status:** [ ] Todo — Freigabe Gate G6.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` (`blueprints/architecture/contract-first-design.md`, `finops/`, `workflows/02-architecture-incremental.md`).
> **Projekt-Tier: Tier 3 (Multi-Service).** Ergänzt: **FE↔BE-Contract je Brücke** + **Kostenstrategie** für neue Endpunkte.

## 1. Feature-Landkarte & isolierte Funktionen
| Feature | Existiert | Isoliert, weil … | Brücke (Soll) |
|---|---|---|---|
| Reservierung | `reservation*`, `seats` | Checkout/Zahlung/Beleg/Mail nicht überall verkettet | Reservierung → Zahlung → Rechnung → MailOutbox → Webhook |
| Zahlungen | `payments.php`, Simulatoren | Live/Offline/Sim umschaltbar, Status teils unklar | einheitliche `Zahlung`-Zustandsmaschine |
| Rechnungen/Belege | `receipt.php`, `pdf.php` | PDF nur bei bestimmtem Flow | automatischer Beleg nach bestätigter Zahlung |
| Gutscheine | `voucher.php` | nur im Checkout, nicht im Account sichtbar? | Gutschein-Übersicht im Konto + Einlöse-Historie |
| Mitgliedschaft | `members.php` | Rabatt/Vorteile/Deals nicht voll verbunden | Mitglied-Rabatt → Checkout + Deals + Account |
| Archiv/Reihen (Rev.44/45) | `archive.php`, `FilmReihe` | Filme im Archiv nicht mit Programm/Filmdetail verlinkt | Cross-Links Archiv↔Filmdetail, Programm |
| Rezensionen | `gaestebuch` (+Rev44 FKs) | Film-Rezensionen nicht auf Filmdetail angezeigt | Filmdetail zeigt `gaestebuch.ID_Film` |
| News/RSS/Saison | `news.php`, `rss.php`, `season.php` | RSS/News/Special-Saison unverbunden | News→Specials, Saison-Badges |
| IAM (LDAP/NC/Mailcow) | `ldap_client`, `nc-provision`, `iam_sync` | Sync manuell/CLI | ein „IAM-Sync“-Button/Task im Admin |
| KI/RAG | `ai.php`,`rag.php` | Wissen/Chat/Bild getrennt | ein KI-Dashboard (Admin/Employee) |
| Webhooks | `webhooks.php` | nur Cron | Status-/Retry-UI im Admin |
| Docker-Status | `admin_containers` | read-only, isoliert | Health-Widget auf Admin-Dashboard |

## 2. Notwendige API-Erweiterungen (v1 → v1.x)
- `POST`-Endpunkte für Checkout/Storno (heute GET-only) — mit Token + Idempotency-Key.
- `GET /archiv/{reihe}` (Reihen-Detail) ergänzen (Filter existieren).
- `GET /reservierung/{id}` (Detail inkl. Belege/Zahlungen).
- `GET /ki/status` (Provider/Modell/Health) — `api/ai.php` konsolidieren.
- OpenAPI (`kino/api/openapi.yaml`) nachziehen.

## 3. Notwendige DB-Migrationen
| ID | Migration | Zweck |
|---|---|---|
| F-01 | `Reservierung`-Statusmaschine konsolidieren (Enum/Übergänge) | saubere Stornos/Erstattungen |
| F-02 | `gaestebuch.ID_Film`-Index (vorhanden) + UI-Query | Rezensionen je Film |
| F-03 | `FilmReihe` + Archiv-Spalten (Rev. 44/45, vorhanden) | Classics/Reihen |
| F-04 | `ai_provider`-Konfig (JSON) | KI-Registry (Phase 6) |
| F-05 | neue Rechte (`ai.manage`,`knowledge.manage`,`api.manage`,`nextcloud.manage`,`containers.view`,`guestbook.moderate`) | RBAC vollständig (Phase 5) |
| F-06 | Idempotency-Key/Unique für API-POST | sichere Wiederholung |

## 4. Roadmap (vor neuen Features)
1. **Woche 1:** Doku-Gates (Phase 2) + Bug-/Removal-Liste (Phase 3).
2. **Woche 2:** Designsystem + Login (Phase 4).
3. **Woche 3:** RBAC-Matrix + Employee-Portal (Phase 5).
4. **Woche 4:** KI-Registry + UI (Phase 6).
5. **Woche 5:** Brücken (Checkout↔Beleg↔Mail↔Webhook), API/DB (Phase 7).
6. **Fortlaufend:** Tests/CI (Phase 8).

## 5. DoD (Phase 7)
- [ ] Checkout-Kette vollständig verkettet (Zahlung→Rechnung→Mail→Webhook).
- [ ] Mitglied-Rabatt/Vorteile durchgängig (Konto/Checkout/Deals).
- [ ] Archiv↔Filmdetail↔Programm verlinkt.
- [ ] Film-Rezensionen auf Filmdetail sichtbar.
- [ ] API v1.x dokumentiert + OpenAPI aktuell.

---

## 6. Frontend/Backend-Contract je Brücke (Entkopplung)

> Jede „Brücke“ wird als **Contract** spezifiziert (FE konsumiert, BE liefert), bevor sie gebaut wird.
> Referenz: `blueprints/architecture/contract-first-design.md`.

| Brücke | Backend (Contract) | Frontend (Consumer) | Test |
|---|---|---|---|
| Checkout-Kette | `POST /checkout` (+Idempotency-Key) → `{reservationId,status,beleg}` | Bestellübersicht / Beleg-Download | BE-Unit + FE-Mock |
| Zahlung / Storno | `POST /reservierung/{id}/storno` → `problem+json` | Storno-Button + Status-Badge | Contract-Test |
| Archiv ↔ Filmdetail | `GET /archiv/{reihe}`, `GET /film?id` | Filter + Cross-Links | Contract + Layout |
| Rezensionen je Film | `GET /film?id` inkl. `reviews[]` | Sterne/Liste | Contract + Layout |
| IAM-Sync | `POST /iam/sync` → `{ok,summary}` | Admin-Task-Button + Progress | BE-Unit + FE-Mock |

**State-Wahrheit:** Preise/Belegung/Rechte serverseitig; das FE zeigt nur an (kein Client-Trust).

## 7. Kostenstrategie für neue Endpunkte/Features (FinOps)

- Jeder neue `POST`-Endpunkt: **Rate-Limit + Idempotency-Key + Auth** (Runaway/Duplikate vermeiden).
- KI-/RAG-nahe Features: **lokal zuerst**, Budget-Ceiling, Cache (`finops/llm-token-optimization.md`).
- Listen/KPIs: **gezielte Joins statt N+1**; Indizes für neue Filter (`finops/infrastructure-cost-control.md` §3).
- Neue Hintergrundjobs: **Scheduler statt Always-on-Worker**, wenn Leerlauf dominiert (§2).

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
*Template-Alignment: `blueprints/architecture/contract-first-design.md`, `finops/*`, `tiers/scaling_matrix.md` (T3).*
