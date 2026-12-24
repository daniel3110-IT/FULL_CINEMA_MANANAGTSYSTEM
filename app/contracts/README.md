# app/contracts — FE↔BE contract fixtures (G8-01)

JSON fixtures für Contract-Tests; Grundlage:
`docs/02_architecture_and_design/10_frontend_backend_contract.md`.

| Datei | Inhalt |
|---|---|
| `module_envelope.json` | Internes Modul-Envelope `{ok, data, error}` (Erfolg + Fehler) |
| `api_v1_error.json` | HTTP-API-v1 Fehler-Envelope `{"error":{"code","message"},"fehler","code"}` (Rev. 46, H-5) |
| `ai_endpoint.json` | Shapes für `api/ai.php` und `chat_*` (Erfolg + Fehler) |

Regeln: keine Secrets, nur Beispieldaten; Fixtures werden in G8-03/G8-04
für Contract-/Mock-Tests genutzt.
