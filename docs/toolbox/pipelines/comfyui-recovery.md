# ComfyUI — Abort, Recovery & Fast Settings (Rev. 99)

> **Companions:** [`asset-pipeline-overview.md`](README.md) ·
> [`comfyui-pipeline.md`](comfyui-pipeline.md) §6 (memory budget)
> **Date:** 2026-12-27 — all numbers measured on this workstation (`ComfyUI 0.47.3`, launch argv
> `main.py --cpu`, host RAM 61 GiB, no dedicated GPU slot) · **Back to:** [`generators.md`](../generators/README.md)

---

## 1. Panic button — stop everything

```bash
# 1) stop the pipeline generator
pkill -f '^python3 scripts/generate_cinema_assets.py'

# 2) interrupt the running prompt + clear the queue + unload the model from RAM
python3 - <<'EOF'
import json, urllib.request
def post(path, payload):
    req = urllib.request.Request("http://127.0.0.1:8188" + path,
                                 data=json.dumps(payload).encode(),
                                 headers={"Content-Type": "application/json"})
    print(path, urllib.request.urlopen(req, timeout=5).status)
post("/interrupt", {})
post("/queue", {"clear": True})
post("/free", {"unload_models": True, "free_memory": True})
EOF

# 3) verify: queue empty + RAM free again
python3 -c "import json,urllib.request; q=json.load(urllib.request.urlopen('http://127.0.0.1:8188/queue')); print(len(q['queue_running']), len(q['queue_pending']))"
grep MemAvailable /proc/meminfo
```

- `/interrupt` takes effect at the **next step boundary** — with Flux ~220 s per step, expect
  up to ~4 min delay before the queue shows `0 0`.
- Measured after this abort (15:10 CET): `running 0 · pending 0`, MemAvailable **1.8 GB → 48.3 GB**.
- An interrupted prompt stays in `/history` with `status_str: "error"` and
  `execution_interrupted` at the KSampler node — no output image is written.

## 2. Observed failure modes (2026-12-27)

| Symptom | Evidence | Handling |
|---|---|---|
| `execution_interrupted` at KSampler | popcorn (SD1.5) interrupted after ~9.8 min; drinks after >10 min | pipeline logs `[fail] … no images in the ComfyUI history …` and continues; re-run `--only <id>` |
| ComfyUI restarted | `/history` empty + queue empty at ~14:56; generator died (connection error mid-poll) | re-check `/queue`, restart the pipeline with the remaining `--only` CSV list |
| Flux RAM blow-up | `loaded completely; 45361.25 MB loaded` → MemAvailable 41 GB → **1.3 GB**; footprint ≈ 39 GB > 25–30 GB window | avoid Flux on `--cpu`; `/free` unloads after every task (memory guard) |
| Flux is slow | progress `1/8` at 04:08 (248 s), `2/8` at 07:30 (221 s/it) ⇒ **~30 min/image** | use SDXL-turbo or Flux 4 steps / lower resolution |

## 3. Fast settings — quick results on this CPU box

**Switch an entry from Flux back to SDXL-turbo** (fastest verified route, ~150 s per 1024×512):
in `scripts/assets_manifest.json` replace the three lines

```json
      "unet": "flux/flux1-schnell-fp8.safetensors",
      "clip_l": "clip_l.safetensors", "t5": "t5xxl_fp8_e4m3fn_scaled.safetensors", "vae": "flux_vae.safetensors",
      "steps": 8, "cfg": 1.0, "sampler": "euler", "scheduler": "simple",
```

with

```json
      "model": "sd_image/sd_xl_turbo_1.0_fp16.safetensors",
      "steps": 4, "cfg": 1.5, "sampler": "euler", "scheduler": "normal",
```

then run (CSV `--only` = ids or tool names):

```bash
python3 scripts/generate_cinema_assets.py --only concession_popcorn,concession_drinks,concession_combo,concession_cocktails,ticket_vip_artwork,empty_state_no_screenings,empty_state_no_reservations
python3 scripts/generate_cinema_assets.py --dry-run      # plan only, no changes
```

Other levers: Flux steps `8 → 4` (schnell is distilled for 1–4) or halve the resolution;
SD1.5 `realisticVisionV60B1` only with `steps 12–16` at `512–640 px` (28 steps / 768 px
never finished in 10+ min); `sdxl_lcm_lora.safetensors` exists as an SDXL speed LoRA.

## 4. Restart ComfyUI via Pinokio

| Fact | Value |
|---|---|
| Pinokio control plane | `http://127.0.0.1:42000` (reachable) |
| `pterm` binary | `GET /pinokio/path/pterm` → `/home/daniel/pinokio/bin/npm/bin/pterm` |
| ComfyUI app folder | `/home/daniel/pinokio/api/comfy/app` (model root: `app/models/`) |
| Health probe | `GET http://127.0.0.1:8188/system_stats` → `comfyui_version 0.47.3` |

Lifecycle via `pterm` (see the Pinokio skill for the exact selectors):
`pterm search comfy` → `pterm status <ref>` → `pterm run <ref> --default run.js --default install.js`.
After a restart: `/history` is empty, `/queue` is empty — wait for `/system_stats`,
then restart the pipeline with the remaining `--only` list (see §2).

## 5. Day-to-day checks (copy-paste)

```bash
# what runs right now? (prompt id, loader, steps, cfg, sampler)
python3 - <<'EOF'
import json, urllib.request
q = json.load(urllib.request.urlopen("http://127.0.0.1:8188/queue"))
for it in q["queue_running"]:
    g = it[2]
    print(it[1][:8], g.get("1", {}).get("inputs", {}).get("unet_name")
          or g.get("4", {}).get("inputs", {}).get("ckpt_name"),
          g.get("3", {}).get("inputs", {}))
print("pending:", len(q["queue_pending"]))
EOF

python3 -c "import json,urllib.request; print(len(json.load(urllib.request.urlopen('http://127.0.0.1:8188/history?max_items=20'))))"
grep MemAvailable /proc/meminfo           # watch the 25–30 GB generation window
pgrep -af generate_cinema                 # is the pipeline alive?
```

Observed ComfyUI output locations: `…/pinokio/drive/drives/peers/d1762879399788/output` and
`…/outputs` (prompt images additionally downloadable via `GET /view?filename=…&subfolder=…&type=output`;
the pipeline already routes them into `app/media/gallery/`).

