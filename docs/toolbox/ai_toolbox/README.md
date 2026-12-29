# AI Media Generation Toolbox

> Universal, standalone Python CLI & package for AI-generated media assets
> (images, video, audio) with **cinema-ready presets**, **secure manual API-key
> configuration**, **budget guardrails**, and optional **direct import** into
> the CINEHAUS cinema media pool.
>
> **Dev/Test only.** No API key is ever harvested automatically.

## Quick start

```bash
cd FULL_CINEMA_MANANAGTSYSTEM

# 1) Show the help / command overview
python -m docs.toolbox.ai_toolbox --help

# 2) Configure your API keys (Configuration Settings Popup)
python -m docs.toolbox.ai_toolbox config-ui

# 3) Check status (configured providers, budget, output health)
python -m docs.toolbox.ai_toolbox status

# 4) Generate your first movie poster
python -m docs.toolbox.ai_toolbox generate \
    --type image \
    --prompt "A cinematic sci-fi movie poster with neon accents" \
    --preset movie_poster \
    --provider openrouter

# 5) Generate several variants concurrently
python -m docs.toolbox.ai_toolbox generate-batch \
    --prompts-file prompts.txt \
    --preset movie_poster --concurrency 4

# 6) Publish results directly into the cinema media pool
python -m docs.toolbox.ai_toolbox generate \
    --type image --prompt "Cinema foyer banner" \
    --preset marketing_banner --publish-to-cinema
```

## Command reference

| Command | Purpose |
|---|---|
| `generate` | Generate one image/video/audio asset |
| `generate-batch` | Generate several assets concurrently (bounded pool) |
| `config-ui` | Open the Configuration Settings Popup (tkinter, with console fallback) |
| `status [--json]` | Fast dashboard: providers ✓/✗, budget usage, output health, history |
| `menu` | Interactive terminal menu (mirrors Control Center UX) |
| `providers list\|add\|remove` | Manage custom providers (OpenAI-compatible, ComfyUI, Ollama, vLLM) |
| `budget show\|set` | Daily/monthly budget caps per provider |
| `optimize --input FILE` | Optimise image to WebP (downscale-only, metadata stripped) |
| `import FILE…` | Register generated file(s) into the cinema media pool |

## Cinema presets

| Preset | Ratio | Default px | Use case |
|---|---|---|---|
| `movie_poster` | 2:3 | 1080 × 1620 | Movie posters |
| `display_landscape` | 16:9 | 1920 × 1080 | Digital signage displays |
| `display_portrait` | 9:16 | 1080 × 1920 | Portrait touch / kiosk displays |
| `marketing_banner` | 21:9 | 2560 × 1097 | Ultra-wide marketing banners |

Custom sizes also accepted: `--preset 1280x720`.

## Security model

- **Manual-only keys:** the operator types every key into the Config Popup.
  Nothing is auto-read from parent `.env` or any external store.
- **Local store:** `.secrets.json` in this folder (gitignored), written
  atomically with owner-only permissions (0600).
- **Masked display:** keys are always shown as `sk-…456` — raw values never
  appear in CLI output or logs.
- **Budget guardrails:** every paid generation passes through the
  `BudgetTracker` before any network call.

## Performance notes

- Persistent HTTP connection pools per provider (httpx, HTTP/2 when available)
- 64 KB chunked streaming downloads (large videos never fully in RAM)
- 10-minute TTL model-list cache (no repeated metadata calls)
- Concurrent batch generation via `asyncio.gather`
- Default output format WebP for fast display delivery
- Lazy imports for fast CLI start-up

## See also

- `GUIDE.md` — step-by-step operator manual
- `TOOL_MANIFEST.json` — machine-readable manifest
- `../README.md` — parent Dev/Test toolbox index