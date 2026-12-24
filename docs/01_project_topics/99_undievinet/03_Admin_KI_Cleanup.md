# 03 – Admin Interface: AI / Chatbot Cleanup (Rev. 68 / Slice 3)

## 1. Goal
Remove the unused **image-generation configuration
(ComfyUI / A1111 / Pollinations)** from the admin interface under
`Admin interface → AI / Chatbot` (`index.php?seite=admin_ai`).
The text-based AI/chat operation remains fully intact.

## 2. Removed UI (`app/views/admin_ai.php`)
- Entire `<details class="ch-card">` block **"Image generation (ComfyUI /
  A1111 / Pollinations)"** with:
  - description text (auto chain, SVG placeholder),
  - provider dropdown (`comfyui_provider`: auto / comfyui / a1111 / pollinations
    / svg / none),
  - endpoint URL field (`comfyui_url`),
  - API key field (`comfyui_api_key`, masked),
  - save button + connection test button (`bildTestForm`),
  - result display `$bildTest`.
- Replaced by a short comment note referring to this document.
- Fallback text in the connection section: `<code>comfyui_*</code>` removed.

## 3. Removed server logic (`app/controllers/admin_ai.php`)
- POST action **`bild_speichern`** (provider/URL/key persistence + audit
  `bild_generator_geaendert`).
- POST action **`bild_testen`** (`ImageBridge::verbindungTesten()`, audit
  `bild_generator_getestet`).
- Variable `$bildTest` and `require_once includes/image_bridge.php`.
- Docblock tidied to "dynamic AI connection"; cleanup note added.

Note: `app/includes/image_bridge.php` itself stays in the repository (used
as needed by poster generation); only the admin UI/controller binding was
removed.

## 4. Unchanged / still functional
- Connection & model (provider type, preset, endpoint, model, API key, temperature,
  max tokens, RAG top-K, embedding model, system prompt) + save.
- "Test connection" (`aktion=testen`).
- Playground (`aktion=playground`).
- Model routing table and KiLog consumption statistics.
- Chat widget endpoints (`chat_status`, `chat_send`, `chat_vorschlaege`,
  `chat_kontakt`) and knowledge base/RAG — untouched.

## 5. Changed files
- `app/views/admin_ai.php`
- `app/controllers/admin_ai.php`

## 6. Verification (smoke test)
- `GET seite=admin_ai` → HTTP 200; `grep -c`:
  - `Bildgenerierung` = 0
  - `comfyui` (case-insensitive) = 0
  - `pollinations` = 0
  - `a1111` = 0
  - `Playground` = 1 (text chat tool present)
- No PHP notices/warnings/deprecations in the HTML.
