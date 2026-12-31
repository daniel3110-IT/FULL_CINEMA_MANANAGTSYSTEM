# AI Toolbox — Batch Config Schema (JSON / YAML)

Rev. 116 · Feature 3 — Parallel multi-media, multi-model, multi-format batch
execution. A batch config describes one or more generation *jobs*; the
`parallel_engine` expands them into atomic tasks (models × presets × formats
per media type) and runs them concurrently with bounded concurrency.

Run a batch config file:

```bash
python3 -m docs.toolbox.ai_toolbox generate-batch-config --file batch.json
python3 -m docs.toolbox.ai_toolbox generate-batch-config --file batch.yaml   # needs PyYAML
```

## Document shape

```json
{
  "parallel": true,
  "concurrency": 4,
  "jobs": [
    {
      "media_type": "image",
      "prompt": "Cinematic sci-fi movie poster, neon rain",
      "models": ["stabilityai/stable-diffusion-3.5-large", "fal-ai/flux/dev"],
      "presets": ["movie_poster", "display_landscape"],
      "formats": ["png", "webp"],
      "references": ["refs/hero_face.png", "refs/color_script.png"],
      "provider": "openrouter",
      "options": {"steps": 30},
      "count": 1
    },
    {
      "media_type": "music",
      "prompt": "Ambient theatre intro, warm synth pads",
      "models": ["eleven_multilingual_v2"],
      "presets": ["display_landscape"],
      "formats": ["wav", "mp3"],
      "references": ["refs/theme_sketch.wav"],
      "provider": "elevenlabs"
    }
  ]
}
```

## Field reference

| Field | Type | Required | Description |
|---|---|---|---|
| `parallel` | boolean | no (default `true`) | Parallel execution flag (echoed in the summary). |
| `concurrency` | integer 1–16 | no (default `4`) | Max concurrent atomic tasks. |
| `jobs` | array | **yes** | Non-empty list of job objects. |

### Job object

| Field | Type | Required | Description |
|---|---|---|---|
| `media_type` | string | yes (default `image`) | `image` · `video` · `audio` · `sound` · `music` |
| `prompt` | string | **yes** | Generation prompt (empty → validation error). |
| `models` | string[] (≤10) | no | Model ids — one task per model (empty → default model). |
| `presets` | string[] | no (default `movie_poster`) | Size presets or `WxH` specs (parallel multi-format). |
| `formats` | string[] | no | Output formats (`png`, `webp`, `jpg`, `mp4`, `webm`, `wav`, `mp3`). |
| `references` | string[] (≤10) | no | Reference files (validated per media type, see below). |
| `provider` | string | no (default `auto`) | Provider id or `auto`. |
| `options` | object | no | Advanced options (steps, cfg_scale, duration, sample_rate, …). |
| `count` | integer ≥1 | no (default `1`) | Variants per atomic task. |
| `asset_type` | string | no | Project asset-type id (informational). |

Lists may be given as JSON arrays or comma-separated strings
(`"models": "m1, m2"`).

## Validation rules (`batch_config.py`)

- `jobs` must be a non-empty list; every job needs a `prompt`.
- ≤ 10 models and ≤ 10 references per job (`validation.MAX_MODELS` /
  `MAX_REFERENCES`).
- References are validated per media type:

| Media family | Allowed reference extensions |
|---|---|
| `image` | `.png` `.jpg` `.jpeg` `.webp` `.gif` `.bmp` |
| `video` | `.mp4` `.webm` `.avi` `.mov` |
| `audio` (voice/sound/music) | `.wav` `.mp3` `.flac` `.ogg` `.aac` |

## Task expansion

One job with `models: [A, B]`, `presets: [P1, P2]`, `formats: [png, webp]`
expands to 2 × 2 × 2 = **8 atomic tasks**; an empty `formats` list yields one
task per model × preset with the provider default format. Each task carries
its own context, so a single failure never aborts the remaining batch
(see the `errors` array in the summary envelope).

## Summary envelope

`generate-batch-config` prints a JSON summary:

```json
{
  "ok": false,
  "total": 8,
  "succeeded": 7,
  "failed": 1,
  "files": ["output/image-…-0.png"],
  "errors": [{"task": "{…}", "error": "Daily budget cap exceeded"}],
  "results": [{"task": {"media_type": "image", "model": "A", "preset": "P1",
                "format": "png"}, "ok": true, "files": ["…"], "error": ""}],
  "parallel": true
}
```

## CLI parity

Everything a batch file can express is also reachable via flags (see
`README.md` → Command reference):

```bash
python3 -m docs.toolbox.ai_toolbox generate-parallel \
    --type image --prompt "Cinematic poster" \
    --models "m1,m2" --presets movie_poster,display_landscape \
    --formats png,webp --reference refs/hero.png --concurrency 4
```
