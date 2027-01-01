# Rev. 108 — Media Studio (Wave Register)

> **Scope:** `app/media/studio/` — media generation, editing and post-processing pipeline
> on top of the local ComfyUI backend · **Date:** 2026-12-28 · **Language:** English
> **Spec:** [`../../../../toolbox/pipelines/media-studio.md`](../../../../toolbox/pipelines/media-studio.md)
> **Module guide:** `app/media/studio/README.md`

## 1. Activated template artefacts

| Artefact | Used for |
|---|---|
| `skills/workflow-json-handling` + `blueprints/automation/node-workflow-integration` | ComfyUI API JSON templates, token resolver, validation, sanitisation |
| `skills/local-inference-routing` + `engineering/local-ai-runtime-engineer` | 25–30 GB VRAM window, endpoint policy, health probe |
| `skills/photocraft-prompt-engineering` + `design-ux/brand-media-designer` | photoreal / luxury cinema styles, lighting vocabulary, prompt field order |
| `skills/vectorcraft-svg-generation` + `design-ux/visual-architect` | comic / vector SVG tools, sanitisation, layer discipline |
| `workflows/05-vertical-slice-protocol`, `AGENTS.md` §2d | slice gates, ≤ 350-line files, diff-only edits |

## 2. Slices

| # | Slice | Files | State |
|---|---|---|---|
| S1 | Style / lighting / format presets + composer | `presets/*.json`, `MediaPresetLibrary`, `MediaPromptComposer` | ✅ |
| S2 | VRAM profile + workflow templates + graph resolver | `MediaVramProfile`, `MediaComfyGraphs`, `workflows/*.api.json` | ✅ |
| S3 | ComfyUI client, job store, runner | `MediaComfyClient`, `MediaJobStore`, `MediaComfyRunner` | ✅ |
| S4 | Plan facade + reference plans (ControlNet, IP-Adapter) | `MediaStudio`, `MediaStudioReferences` | ✅ |
| S5 | Custom asset library + masks / inpainting | `MediaAssetLibrary`, `MediaMaskCanvas`, `MediaMaskRenderer` | ✅ |
| S6 | Comic toolkit + vector/Inkscape pipeline | `MediaComicToolkit`, `MediaVectorPipeline` | ✅ |
| S7 | Layered export + external tool bridge | `MediaLayeredExport`, `MediaExternalBridge` | ✅ |
| S8 | CLI, module docs, static gate, docs sync | `cli.php`, `cli/*`, `README.md`, `test_media_studio_static.py` | ✅ |

## 3. Gates

| Gate | Expected | State |
|---|---|---|
| `php -l app/media/studio/**/*.php` | clean | ⚠ UNVERIFIED (no PHP CLI on the audit host) |
| `python3 -m unittest dev_and_test/tests/test_media_studio_static.py` | green | ⚠ UNVERIFIED (terminal shell unavailable in the session; run on the Dev host) |
| `python3 dev_and_test/tools_dev/code_audit.py` | exit 0 | ⚠ UNVERIFIED — new files stay inside the audited style rules (strict types, ≤ 120 cols, no `curl_close`, no TODO markers) |
| `php app/media/studio/cli.php health` | ComfyUI reachable + VRAM verdict | ⚠ UNVERIFIED (needs running ComfyUI) |
| ComfyUI queue round-trip (`generate --dry-run`, then live) | output + sidecar under `app/media/` | ⚠ UNVERIFIED |
| Krita/GIMP round-trip (`.kra`/`.ora`), Inkscape/potrace argv | manual host step | ⚠ UNVERIFIED |

## 4. Open points

1. Admin UI wiring (`?seite=admin_media_studio`) is not part of this wave — the module is
   library + CLI; a controller/view trio would need a new `Seite` enum case and
   `seiten_recht_map()` entry.
2. `ipadapter` template requires `ComfyUI_IPAdapter_plus`; model file names are supplied
   per request (`ipadapter_model`) because none exists in the measured inventory.
3. `.kra` export is layer-only (no nested transparency masks) until a Krita round-trip
   proves the mask node layout on the Dev host.
