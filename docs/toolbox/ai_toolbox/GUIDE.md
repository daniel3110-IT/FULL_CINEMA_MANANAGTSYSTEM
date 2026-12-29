# AI Media Toolbox — Operator Guide

Step-by-step manual covering provider setup, first generation, cinema import,
budget guardrails, custom providers and troubleshooting.

## 1. Prerequisites

| Requirement | Notes |
|---|---|
| Python ≥ 3.10 | stdlib-only fallback works without any pip package |
| `httpx` (optional) | enables HTTP/2 connection pooling → faster repeated calls |
| `Pillow` (optional) | required only for `optimize` / poster WebP conversion |
| `tkinter` (optional) | required for the graphical Config Popup (Linux: `python3-tk`) |

Install optional deps into a local venv (never into `app/`):

```bash
python3 -m venv .venv-ai-toolbox
source .venv-ai-toolbox/bin/activate
pip install httpx pillow
```

## 2. Configure your API keys (manual, security-first)

```bash
python -m docs.toolbox.ai_toolbox config-ui
```

**Tab 1 — Providers & Keys**

1. Pick a provider from the dropdown (OpenRouter, fal.ai, Replicate, OpenAI, Stability AI, or a custom one you added).
2. Paste your API key into the field. It is masked by default — use *Show key* to reveal while typing.
3. Press **Save Key**. The status line shows the masked confirmation, e.g. `Status: sk-…456`.
4. The key is stored in `.secrets.json` (owner-only, mode 0600).

> **Nothing is auto-imported.** The toolbox never reads `.env` or any external credential store.

**Tab 2 — Custom Providers**

Add any OpenAI-compatible endpoint (local ComfyUI `http://localhost:8188`, Ollama `http://localhost:11434`, vLLM, or a self-hosted gateway):

1. Name (e.g. `comfyui`)
2. Endpoint URL
3. Models (comma-separated, e.g. `flux-dev,sdxl`)

**Tab 3 — Budget Caps**

Set a per-provider daily and/or monthly USD limit. Every generation checks the
limit **before** the network call — expensive video jobs are blocked early if
the cap would be exceeded.

## 3. First generation

```bash
python -m docs.toolbox.ai_toolbox generate \
    --type image \
    --prompt "Stylized noir movie poster, rain-soaked street, 1950s" \
    --preset movie_poster \
    --provider openrouter
```

Output goes to `docs/toolbox/ai_toolbox/output/` as `image-<timestamp>-0.png`.
A history record is appended to `output/history.json`.

### Presets in one line each

```bash
python -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset movie_poster
python -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset display_landscape
python -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset display_portrait
python -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset marketing_banner
python -m docs.toolbox.ai_toolbox generate --type image --prompt "…" --preset 1280x720
```

## 4. Batch generation

Create a `prompts.txt` with one prompt per line, then:

```bash
python -m docs.toolbox.ai_toolbox generate-batch \
    --prompts-file prompts.txt --preset movie_poster --concurrency 4
```

The concurrency cap is bounded by the provider connection pool (8 max).

## 5. Import into the cinema media pool

```bash
python -m docs.toolbox.ai_toolbox generate \
    --type image --prompt "Foyer banner, warm lighting" \
    --preset marketing_banner \
    --publish-to-cinema \
    --api-base http://localhost:8098 \
    --api-token "$CINEHAUS_INTERNAL_TOKEN"
```

This posts the generated file to the Management Center internal API
(`/api/internal/v1/media/import`) and returns the registration id usable by
displays and campaigns immediately.

You can also import an existing local file:

```bash
python -m docs.toolbox.ai_toolbox import path/to/image.webp --kind image
```

## 6. Optimise images before display

```bash
python -m docs.toolbox.ai_toolbox optimize --input poster.png --output poster.webp
```

Downscale-only (max 1920 px), metadata stripped, WebP quality 85 — typical
poster shrinks from 2–5 MB to 200–800 kB for instant display loading.

## 7. Status dashboard & interactive menu

```bash
python -m docs.toolbox.ai_toolbox status          # human-readable table
python -m docs.toolbox.ai_toolbox status --json   # for scripting
python -m docs.toolbox.ai_toolbox menu            # interactive menu
```

The dashboard shows: configured providers (✓/✗), default models, budget
usage, output directory health and recent generation history — **never raw
secrets**.

## 8. Budget management

```bash
python -m docs.toolbox.ai_toolbox budget show
python -m docs.toolbox.ai_toolbox budget set daily openrouter 5.00
python -m docs.toolbox.ai_toolbox budget set monthly openrouter 50.00
```

## 9. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `{"error":"no_api_key"}` | No key configured for the provider | Run `config-ui` and enter the key |
| `Daily budget cap exceeded` | Budget guardrail blocked the call | Raise the cap via `budget set` or `config-ui` |
| `Provider request failed: HTTP 401` | Invalid/expired key | Re-enter the key in `config-ui` |
| `Pillow is required` | `optimize` without Pillow | `pip install pillow` in the venv |
| Config Popup does not open | No display (headless) | Console fallback appears automatically |
| `Unknown preset` | Typo in `--preset` | Use one of the 4 presets or `WxH` |

## 10. Security checklist

- [ ] Keys entered only via the Config Popup (never committed, never logged)
- [ ] `.secrets.json` stays gitignored (checked by `.gitignore`)
- [ ] Budget caps set before any expensive video job
- [ ] Dev/Test only — no production credential ever stored here

## 11. Related documentation

- [`README.md`](README.md) — quick start & command reference
- [`TOOL_MANIFEST.json`](TOOL_MANIFEST.json) — machine-readable manifest
- [`../README.md`](../README.md) — parent Dev/Test toolbox index
- `docs/processes/PIPELINE_SPEC.md` — cinema production pipeline (3-tier escalation)
- `docs/processes/API_ROUTING_MATRIX.md` — API routing & cost matrix
