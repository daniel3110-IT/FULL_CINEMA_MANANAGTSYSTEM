# AI Integration Guide (LLM + Image Generation)

> **Rev. 35 — there are NO AI containers in the dev stack.** No Ollama,
> no ComfyUI, no GPU passthrough. AI services (LLMs and image generation) are
> attached **dynamically through the admin panel** — Verwaltung → KI.
> (Rev. 47: the former 2 vCPU / 6 GB per-container limits were removed — see README.)

Two abstraction layers power the CINEHAUS AI features. Both read their
connection data **at runtime**: the admin-panel configuration (`Konfiguration`
DB table) wins; `.env` values are only a fallback when nothing is configured
yet. No global OS `.env` is ever used.

| Layer | File | Purpose |
|-------|------|---------|
| `LlmBridge` | `app/includes/llm_bridge.php` | Chat: recommendations, booking help, FAQ |
| `ImageBridge` | `app/includes/image_bridge.php` | Posters/decorative art/icons (open source) |
| `ai.php` | `app/includes/ai.php` | OpenAI-compatible chat/embeddings (RAG, playground) |
| `secrets.php` | `app/includes/secrets.php` | AES-256 encryption of API keys stored in the DB |

## 1. Configuring AI providers (admin panel — step by step)

1. Start the dev stack (`cd dev_and_test/docker_containers && docker compose up -d --build`) and
   log into the admin area with a management account.
2. Open **Verwaltung → KI**.
3. Choose the **provider type**:
   - **Lokal** — an instance running on the host/dev machine (LM Studio,
     Ollama, llama.cpp, vLLM…). Inside Docker reach the host via
     `http://host.docker.internal:1234/v1` (LM Studio) or
     `http://host.docker.internal:11434/v1` (Ollama); the `web` and
     `nextcloud` containers already have `extra_hosts:
     host.docker.internal:host-gateway` configured.
   - **Extern** — any OpenAI-compatible server reachable in your network;
     enter its full base URL.
   - **Cloud** — any OpenAI-compatible cloud endpoint, e.g. OpenRouter
     (`https://openrouter.ai/api/v1`) or OpenAI (`https://api.openai.com/v1`);
     enter the API key.
4. **Nothing is preset (Rev. 48):** enter **Endpoint-URL** and **Modell**
   yourself; the preset dropdown is an optional helper only (it just fills the
   URL field; it stays editable).
5. **API key** (only needed for cloud/protected endpoints): type it into the
   key field. It is stored **encrypted** (AES-256-CBC, key derived from
   `KINO_SECRET_KEY` in `dev_and_test/docker_containers/.env`) and is only ever shown masked.
   Leave the field empty to keep an existing key. The legacy mechanism
   (environment variable *name* via `ki_api_key_env`) still works as a
   fallback.
6. Click **„Endpoint jetzt prüfen (/models)"** — the connection test probes
   the URL and reports latency/errors.
7. Click **„Einstellungen speichern"**. Changes take effect from the next
   request — no container restart, no code change.

### Host runtime (local): “HTTP 0 / Not reachable” (Rev. 58)

`HTTP 0` means curl received **no HTTP answer at all** — the runtime is not
listening on the probed address (loaded models in LM Studio ≠ running API
server). Since Rev. 58 the admin message shows the probed (normalised) URL and
the curl error text.

1. Start the API server: LM Studio → Developer → **Start Server** (or
   `lms server start --port 1234`). Check: `lms server status`.
2. LM Studio binds `127.0.0.1:1234` only, while containers reach the host via
   `host.docker.internal` (= Docker gateway, usually `172.17.0.1`). Bridge it
   without exposing the runtime to the LAN:
   `bash dev_and_test/tools_dev/lmstudio_bridge.sh` (starts the server + a
   `socat` forwarder `172.17.0.1:1234 → 127.0.0.1:1234`; `--status` / `--stop`).
3. Re-run **„Endpoint jetzt prüfen (/models)”** in Verwaltung → KI.


### Env fallback (only when the admin panel has no value)

```env
KINO_LLM_PROVIDER=auto          # auto|lmstudio|ollama|openai|none
KINO_LLM_BASE_URL=              # explicit endpoint override (optional)
KINO_LLM_MODEL=                 # model name the runtime serves (empty = Admin → AI ki_modell; Rev. 48: no preset)
KINO_LLM_TIMEOUT=60
OPENAI_API_KEY=                 # cloud fallback, only used when local fails
KINO_SECRET_KEY=                # Rev. 35: encryption key for admin-panel API keys
```

Without `KINO_SECRET_KEY` (or the openssl extension) the app still works —
keys are then stored base64-encoded instead of encrypted, with a server-log
warning. Set a long random value in `dev_and_test/docker_containers/.env` for real encryption.

### API usage

```bash
curl -X POST http://localhost:8081/api/ai.php \
  -H 'X-API-Token: <token>' -H 'Content-Type: application/json' \
  -d '{"message":"What runs tonight in IMAX?","context":"movies"}'
# → {"reply":"...","provider":"lmstudio","model":"..."}
# → 503 with stable error body when nothing is reachable
```

Health probe: `LlmBridge::health()` (used by admin connection tests, Phase 4).

## 2. Image generation (open source / free)

There is **no ComfyUI/A1111 container** in the stack. The generator is
configured under **Verwaltung → KI → "Bildgenerierung (ComfyUI / A1111 /
Pollinations)"**: provider (`auto|a1111|comfyui|pollinations|svg|none`),
endpoint URL (local `host.docker.internal`, external server or cloud) and an
optional encrypted API key. "Verbindung testen" probes the configured URL.

Auto chain (first success wins): **admin-configured URL → AUTOMATIC1111
(:7860) → ComfyUI/OpenAI-images (:8188) → Pollinations.ai (free, no setup) →
code-generated SVG placeholder.** The app never crashes when no generator is
reachable — it silently falls back to the SVG placeholder.

```bash
php app/tools/generate_ai_images.php --probe   # which provider wins?
php app/tools/generate_ai_images.php --run     # idempotent, offline-safe
php app/tools/generate_ai_images.php --list    # built-in jobs (hero, lounge, icons…)
```

- Every asset gets `<slug>_ai.png` + a `.license.txt` sidecar (provider,
  prompt, license note, timestamp) – documentation duty (Rev. 28 policy).
- An originality guard prefix prevents imitating real film posters.
- Icon artwork keeps the existing sprite contract
  (`app/tools/icon_generator.php`, `sprite/icons.json`).
- Model license check: SD-Open AI Public License (SD1.5/SDXL) vs. Flux.1 dev
  (non-commercial) – the sidecar records which model/provider produced the file.

## 3. Error policy

Provider failures are logged server-side only (`error_log`, `KiLog`);
visitors get friendly fallbacks (503 body, SVG placeholder). The admin kill
switch (Rev. 23/29) disables the public chat regardless of provider health.
With **no AI/ComfyUI instance configured at all** the application starts
normally — every AI feature degrades gracefully (structured error results,
placeholders) and nothing is required at boot time.

## 4. Hardware budget (Rev. 47: limits removed)

Since Rev. 47 the compose files carry **no** `deploy.resources.limits` — the
earlier Rev. 35 cap (< 5.2 GB RAM / 2 vCPU) was removed by client order;
containers use the host's resources as needed. Planning RAM estimates live in
`README.md` and in the Control Center budget guard (`stack_registry.json`).