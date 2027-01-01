# Creating Media with ComfyUI and Google AI Studio

Web sources were read on 2027-01-01; names and functions of online models change often. Local
measurements come from `docs/toolbox/pipelines/comfyui-pipeline.md` (2026-12-27).

## 1. Which tool

| Task | Tool | Reason |
|---|---|---|
| Icons, plans, badges | SVG by hand or script | Sharp, small, brand colours |
| Draft pictures, backgrounds | ComfyUI with SDXL Turbo | Local, no cost per picture |
| Product and hall scenes in high quality | Gemini image model, or ComfyUI on a computer with a graphics card | The local computer runs ComfyUI on the processor only |
| Changes to an existing picture | Gemini image model | Works in a conversation, accepts reference pictures |
| Cut-out with transparency | Gemini Nano Banana 3 or ComfyUI with BiRefNet | Both support transparency |
| Larger version of a good picture | ComfyUI with an upscale model | `RealESRGAN_x4` and `4x-UltraSharp` are installed |
| Mascot in new poses | Any tool with reference pictures | The same character needs a reference |

Do not upload photos of guests or staff, internal plans or unpublished contracts to online tools.

## 2. ComfyUI on this computer

| Model | Settings | Measured | Use |
|---|---|---|---|
| `sd_xl_turbo_1.0_fp16` | 4 steps, cfg 1.5, euler, normal | about 150 s for 1024 x 512 with first load | Standard |
| `realisticVisionV60B1` | 12 to 16 steps, 512 to 640 px | Larger settings took over 10 minutes | Small motifs |
| `flux1-schnell-fp8` | 8 steps | about 30 minutes per picture, 45 GB memory | Avoid on the processor |

`comfyui-asset-spec.md` still calls Flux the fast default. The measurements contradict this; correct
the text when the document is next changed.

### Picture from text

1. Check that `http://127.0.0.1:8188/system_stats` answers.
2. Run `python3 scripts/generate_cinema_assets.py --dry-run` and read the plan.
3. Add one entry to `scripts/assets_manifest.json` with target, prompt, size and seed.
4. Run the script with `--only` and the entry name.
5. Check hands, text, symmetry and brand colours at full size.
6. Keep the seed and change one thing at a time.

### Node order

| Purpose | Order |
|---|---|
| Text to picture | Load checkpoint, two text prompts, empty latent, sampler, decode, save |
| Picture to picture | Load image, encode, sampler with denoise 0.3 to 0.6, decode, save |
| Repair an area | Load image and mask, encode for inpainting, sampler, decode, save |
| Enlarge | Load image, load upscale model, upscale with model, scale to target, save |
| Keep a layout | Add a ControlNet with a line or depth picture to text to picture |

Denoise values are starting points and must be tried per motif.

## 3. Google AI Studio

| Model | Good for |
|---|---|
| `gemini-nano-banana-3` | Creating and editing, transparency, splitting into layers, up to 8K |
| `gemini-3-pro-image` | Complex layouts, brand consistency, readable text |
| `gemini-3.1-flash-lite-image` | Fast drafts; not suited to several reference pictures |

All pictures contain the invisible SynthID watermark. Check prices, limits and terms in the account
before a larger batch.

Steps:

1. Choose the model and the aspect ratio.
2. Add up to a few reference pictures and say what each one is for.
3. Describe motif, place, light, camera, colours and free space for text.
4. Ask for one change per message and name what must stay the same.
5. Download the best version in the largest useful size.
6. Store model, prompt, date and reference files.

## 4. Prompt pattern

```text
[Motif], [place in the cinema], [light], [camera and distance],
dark background near #090a0f, accents in champagne gold #d4af37,
small highlights from crimson #ff2a5f to amber #ff8c00,
free space on the [left/right/top] for text, no text, no logos, no real people
```

| Motif | Prompt |
|---|---|
| Popcorn | Large striped popcorn bucket on a dark counter, cinema foyer at night, warm side light, close-up at eye level |
| Hall | Empty cinema hall with dark red seats, view from the middle row to a softly lit screen, wide angle |
| Cocktail | Amber cocktail in a crystal glass on a stone bar, blurred gold lights behind, close-up |
| Error page | Film reel rolling away on a dark floor, soft spotlight, wide picture with space on the right |
| Poster placeholder | Abstract beam of projector light in dust, dark background, portrait 2:3 |

Do not ask for real actors, film characters, film titles or known brands.

## 5. Sizes

| Use | Ratio | Size |
|---|---|---|
| Poster | 2:3 | 1080 x 1620 |
| Display wide | 16:9 | 1920 x 1080 |
| Display tall, story | 9:16 | 1080 x 1920 |
| Foyer wall | 21:9 | 2560 x 1097 |
| Product, post | 1:1 | 1024 x 1024 |

## 6. Mascot

1. Decide between lynx and owl first (MKT-055).
2. Create one sheet: front, side, back, three faces, colours.
3. Use the sheet as reference for every picture.
4. Change only pose, object and face in the prompt.
5. Compare ears, colours, clothing and proportions with the sheet.

## 7. Video

Use video only for displays and trailers of own events. Start with a good still picture, 4 to 8
seconds, slow camera movement and no cuts. ComfyUI offers frame interpolation (FILM, RIFE) and video
enlargement; both need a graphics card for practical use. No flashing above three times per second.

## 8. Check before use

- [ ] Correct size, no errors in hands, faces or objects
- [ ] Brand colours, no foreign logos or text
- [ ] Alternative text in German and English
- [ ] Source, model, prompt, seed and date stored
- [ ] Licence of the model allows commercial use
- [ ] Labelling duty for generated pictures checked
- [ ] Approved by a person

## 9. Sources

- <https://docs.comfy.org/basic-concepts/workflow.md>
- <https://docs.comfy.org/basic-concepts/models.md>
- <https://docs.comfy.org/tutorials/utility/remove-background-birefnet.md>
- <https://docs.comfy.org/tutorials/utility/frame-interpolation.md>
- <https://ai.google.dev/gemini-api/docs/image-generation>
