# workflows/ — ComfyUI API graphs (Rev. 108)

Sanitised **API variants** only (`<node-id>` → `class_type` + `inputs`). A ComfyUI
*UI* export (`nodes`, `links`, `extra`) is never stored here and never executed —
see `skills/workflow-json-handling` and `blueprints/automation/node-workflow-integration`.

## 1. Graph register

| File | Template name | Purpose | Tokens |
|---|---|---|---|
| `txt2img_sdxl.api.json` | `txt2img` | SDXL base text2img | model, positive, negative, width, height, seed, steps, cfg, sampler, scheduler, prefix |
| `txt2img_sdxl_hires.api.json` | `txt2img_hires` | base → latent hires → refiner pass | the above + refiner_model, refiner_steps, refiner_cfg, refiner_denoise, hires_width, hires_height |
| `img2img_sdxl.api.json` | `img2img` | iterative edit of an existing image | model, positive, negative, input_image, width, height, seed, steps, cfg, sampler, scheduler, denoise, prefix |
| `inpaint_sdxl.api.json` | `inpaint` | masked inpainting (mask PNG alpha channel) | model, positive, negative, input_image, mask_image, grow_mask_by, seed, steps, cfg, sampler, scheduler, denoise, prefix |
| `controlnet_union_sdxl.api.json` | `controlnet` | ControlNet union guided txt2img | model, positive, negative, controlnet_model, controlnet_image, strength, start_percent, end_percent, width, height, seed, steps, cfg, sampler, scheduler, prefix |
| `ipadapter_style_sdxl.api.json` | `ipadapter` | IP-Adapter style/face reference | model, ipadapter_model, reference_image, weight, weight_type, start_at, end_at, positive, negative, width, height, seed, steps, cfg, sampler, scheduler, prefix |
| `flux_txt2img.api.json` | `flux` | Flux schnell txt2img (UNET + dual CLIP) | unet, weight_dtype, clip_l, t5, vae, positive, width, height, seed, steps, cfg, sampler, scheduler, prefix |
| `upscale_esrgan.api.json` | `upscale` | ESRGAN post-upscale | input_image, upscale_model, prefix |

`MediaComfyGraphs::build($template, $params)` resolves every `{{token}}`, keeps numeric
types for whole-string tokens and refuses to queue a graph with missing parameters or
dangling node links (`MediaComfyGraphs::validate`).

## 2. Node requirements

| Family | Node classes | Source |
|---|---|---|
| Core | `CheckpointLoaderSimple`, `CLIPTextEncode`, `EmptyLatentImage`, `KSampler`, `LatentUpscale`, `VAEDecode`, `SaveImage`, `LoadImage`, `LoadImageMask`, `ImageScale`, `VAEEncode`, `VAEEncodeForInpaint`, `ControlNetLoader`, `ControlNetApplyAdvanced`, `UpscaleModelLoader`, `ImageUpscaleWithModel`, `UNETLoader`, `DualCLIPLoader`, `VAELoader` | ComfyUI core |
| Custom pack | `IPAdapterModelLoader`, `IPAdapterAdvanced` | `ComfyUI_IPAdapter_plus` — required only for the `ipadapter` template; UNVERIFIED on this workstation |

## 3. Editing rules

1. Change a graph with a key-level patch, then re-run `MediaComfyGraphs::validate()`.
2. No credential, URL, token or personal path inside a graph file — the endpoint comes
   from `COMFYUI_URL` / `KINO_IMG_BASE_URL` (`MediaComfyClient::default_base`).
3. Node ids stay stable; `validate()` rejects links that point at unknown ids.
4. Model file names mirror the measured inventory in
   `docs/toolbox/pipelines/comfyui-pipeline.md` §5 (`MediaVramProfile::models()`).

## 4. Quick checks

```bash
php -r "require 'app/media/studio/bootstrap.php';
        \$g = MediaComfyGraphs::build('txt2img', ['model'=>'m','positive'=>'p','negative'=>'n',
        'width'=>832,'height'=>1216,'seed'=>1,'steps'=>30,'cfg'=>5.0,'sampler'=>'dpmpp_2m',
        'scheduler'=>'karras','prefix'=>'test']); var_dump(\$g['ok'], count(\$g['data']));"
```

Full module contract: `docs/toolbox/pipelines/media-studio.md`.
