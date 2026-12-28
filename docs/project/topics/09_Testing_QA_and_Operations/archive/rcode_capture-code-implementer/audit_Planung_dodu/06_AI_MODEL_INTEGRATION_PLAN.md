# 06 — AI / MODEL INTEGRATION PLAN (Phase 6)

**Ziel:** KI/LLM sauber, einheitlich und sicher in Admin-/Employee-WebUI integrieren (Modelle, Prompts, Parameter, RAG, Bildgenerierung).
**Status:** [ ] Todo — Freigabe Gate G5.

> **Template-Alignment:** Template `_project_projekt_manahmet tempalet` (`finops/*`, `blueprints/architecture/contract-first-design.md`, `workflows/03-testing-verification.md`).
> **Projekt-Tier: Tier 3 (Multi-Service)** — KI-Subsystem nutzt Tier-3+-Gates. Ergänzt: **FinOps-Kostenoptimierung** + **FE↔BE-Contract**.

## 1. Ist-Stand (KI)
| Modul | Datei(en) | Funktion |
|---|---|---|
| KI-Kern | `includes/ai.php` | Provider-Config, `ki_chat`, `ki_embedding`, `ki_post`, `ki_log`, Verbindungstest |
| LLM-Bridge | `includes/llm_bridge.php` | Provider-Kette (lokal/extern/cloud), `chat`, `health` |
| Bild-Bridge | `includes/image_bridge.php` | A1111/ComfyUI/OpenAI-Images/Pollinations/SVG |
| RAG | `includes/rag.php` | Chunking, Embeddings (`KiChunk`), Suche |
| KI-Chat | `pages/chat_endpoint.php`, `includes/header.php` | Widget (chat_status/chat_send) |
| Admin-KI | `pages/admin_ai.php` | Provider, Endpoint, Modell, Key (verschlüsselt), Embedding, Bildgen |
| Admin-Wissen | `pages/admin_knowledge.php` | Wiki/RAG, `.md`-Upload, Re-Index |
| KI-API | `kino/api/ai.php` | separater KI-Endpunkt |
| Gespeicherte Keys | `Konfiguration` (`ki_api_key`, `comfyui_api_key`) | AES-256 via `secrets.php` |

## 2. Ziel-Architektur
```
Admin/Employee UI (admin_ai, employee-task-panel)
        │
        ▼
  AI-Provider-Registry (Konfiguration)
   ├─ Chat/LLM  (local LM Studio/Ollama, extern, cloud)
   ├─ Embeddings (RAG)
   └─ ImageGen   (ComfyUI/A1111/OpenAI/Pollinations)
        │
        ▼
 llm_bridge / image_bridge / rag  → ki_log (Audit) + MailOutbox? (nein)
```
**Felder im UI:** Provider-Typ, Base-URL, Modell, API-Key (maskiert), Timeout, Temperatur, Max-Tokens, Embedding-Modell, Bild-Provider, Bildgröße, Fallback-Kette, „Test“-Button.

## 3. Model-Auswahl & -Verwaltung
- **Registry** statt verstreuter Einzelfelder: ein `ai_provider`-Konfigobjekt (JSON) + Defaults.
- **Modelle auflisten** (GET `/models`) im UI, Auswahl-Dropdown, „als Standard“.
- **Employee-Sicht:** nur erlaubte Modelle/Features (RAG-Chat, Bild-Tools) je Recht (`ai.use`).
- **Audit:** jede KI-Nutzung → `KiLog` (Zweck, Modell, Tokens, Dauer, Fehler).

## 4. Prompt-/Parameter-Verwaltung
- System-Prompts (Chat, Employees, Admins) je Rolle editierbar (bereits `ki_chat_instructions_*`).
- Presets je Use-Case (Support, Filmtexte, Marketing, Übersetzung).
- Parameter-Profile (schnell/ausgewogen/qualitativ).

## 5. RAG / Knowledge
- `.md`-Import (Rev. 44) + Chunking + Embedding-Index.
- „Re-Index“-Fortschritt, Fehlerursachen sichtbar (bereits gehärtet).
- Suche mit Quellen-Chips im Chat.

## 6. Sicherheit & Betrieb
- Keys nur verschlüsselt in DB; Maskierung im UI; niemals Logs/Doku.
- Fallback: cloud → extern → lokal → keine; Offline-fähig (SVG-Bilder).
- Rate-/Kostenlimits, Timeout, Retry.

## 7. Roadmap (Phase 6)
- [ ] **AI-01** Provider-Registry-Config + Migration (`Konfiguration`).
- [ ] **AI-02** `admin_ai` UI: Modellliste, Test, Presets, Fallback-Kette.
- [ ] **AI-03** Employee-Panel: KI-Tools je Recht (`ai.use`).
- [ ] **AI-04** Einheitliche Nutzung von `llm_bridge` (alte `ki_*`-Pfade konsolidieren).
- [ ] **AI-05** RAG-Index-Workflow + Fortschritt/Fehler.
- [ ] **AI-06** Bildgenerierung im UI (ComfyUI/A1111) + Fallback.
- [ ] **AI-07** `KiLog`-Dashboard (Tokens/Kosten/Fehler).
- [ ] **AI-08** `api/ai.php` dokumentieren + auth/limits.
- [ ] **AI-09** Tests: Provider-Mock, Embedding, Bild-Fallback.

## 8. DoD (Phase 6)
- [ ] Admin kann Provider/Modell/Parameter/Keys komplett im UI verwalten.
- [ ] Employee kann erlaubte KI-Funktionen nutzen.
- [ ] RAG/Bild-Fallbacks funktionieren offline.
- [ ] Keine Klartext-Keys in DB/Doku/Logs.

---

## 9. FinOps / Kostenoptimierung (Kern dieses Plans)

> Referenz: `finops/llm-token-optimization.md`, `finops/model-routing-table.md`, `finops/cost-tracking-template.md`.

**Modell-Routing (85 / 12 / 3):**

| Anteil | Aufgabe | Modellklasse |
|---|---|---|
| ~85 % | Chat-Antworten, Klassifikation, Übersetzung, Bulk-Text | **cheap/fast** (lokal zuerst) |
| ~12 % | Planung, längere Refactors, Audits | **medium/reasoning** |
| ~3 % | harte Edge-Cases (selten) | **frontier** |

**Konkrete Maßnahmen:**
- **Lokal zuerst:** LM Studio/Ollama = €0 marginal → Provider-Kette **lokal → extern → cloud** (`llm_bridge`).
- **Budget-Ceiling je Feature** + **Rate-Limit** pro Nutzer/Bucket (verhindert Runaway-Spend).
- **Prompt-Prefix-Cache:** System-Prompt/Instruktionen stabil halten → Input-Kosten −50 %…−90 %.
- **RAG-TTL-Cache** + Embedding-Reuse; **Health-Status cachen** (nicht je Page-Render).
- **Embedding-Modell zwingend** für Indexierung (sonst HTTP 400) → klarer Fehler statt stillem Chat-Modell-Fallback.
- **`KiLog` → Kosten-Dashboard:** Tokens × Preis, Fehlerquote, P95-Dauer; Ledger in `finops/cost-tracking-template.md`.
- **Retention/Prune** für `KiLog`/`ChatNachricht` (Infra-Kosten, `finops/infrastructure-cost-control.md`).

**AI-10 (neu):** Cost-Ledger + Modell-Routing-Tabelle befüllen/datieren; Budget-Alerts bei 50 / 80 / 100 %.

### Konkretes Modell-Routing & Cap $20,00 (Telemetrie 15.11.–15.12.2026)

| Anteil | Aufgabe | Konkretes Modell | ~$/1M eff. |
|---|---|---|---|
| ~85 % | Chat/Bulk/Klassifikation | DeepSeek V4.1 Flash 1017 (bzw. Qwen4 35B A3B lokal) | 0,0063–0,0071 |
| ~12 % | Planung/Audit/Refactor | DeepSeek V4 Pro 0423 | 0,2187 |
| ~3 % | harte Edge-Cases | Qwen3.6 Plus / Qwen4 Max (**nur nach Freigabe**) | 0,2620 / 1,4162 |

- **Cap $20,00:** Budget-Check je Phase (50/80/100 %); bei Überschreitung Modell downgraden, nicht Budget erhöhen.
- **Prompt-Caching zwingend** für Chat/RAG (Input −50…−90 %, Präfixe stabil).
- **Eskalation gesperrt:** kein Auto-Switch auf Qwen3.6 Plus/Qwen4 Max → stoppen + Nutzer benachrichtigen.
- **Frontier meiden:** Claude Opus 5.5 (>0,45 $/1M) verursachte 41,99 % des Alt-Spends.

## 10. FE↔BE-Contract der KI-Integration (Entkopplung)

- **Ein** Contract: UI → `api/ai.php`/`chat_*` (JSON) → Provider-Registry → Bridges. **Kein** UI-Code ruft Provider direkt.
- **Mock-Provider** für UI-/Integrationstests (kein echtes Modell nötig) — `llm_bridge`/`image_bridge` liefern `{ok,data,error}`.
- **Test-Trennung:** RAG-/Embedding-Logik unit-testbar **ohne** UI; Chat-Widget testbar gegen Mock-Antworten.

---
*Template-Alignment: `finops/*`, `blueprints/architecture/contract-first-design.md`, `workflows/03-testing-verification.md`, `tiers/scaling_matrix.md` (T3).*
