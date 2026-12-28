# Research: Cinema Benchmark & Flagship Location MTZ Sulzbach

Status: research snapshot, December 2026 · Sources: public product pages and
booking flows of UCI Kinowelt, CinemaxX, Cineplex, Cineplex Entertainment,
Kinopolis, Astor Film Lounge (functional analysis, no brand assets reused).

## 1. Competitive best practices

| Feature | Market standard | CINEHAUS plan |
|---------|-----------------|---------------|
| Live seat maps | UCI/Cineplex: real-time occupancy, seat hover states, hold-and-decline | Extend existing SVG seat charts with AJAX availability refresh (poll every 30 s on the map page) |
| Format filters | IMAX, Dolby Atmos/Cinema, 4DX, screenX, OV/OMU chips on program pages | Filter chips on `program` page: `2D/3D`, `IMAX`, `OV/OMU`, `LOUNGE`, `PREMIERE` |
| F&B pre-order | CinemaxX & UCI: snacks/bar ordered with ticket, pickup at dedicated counter | Combo builder exists (Rev. 11); add bar/lounge items (Rev. 26) + pickup-window selection at checkout |
| Loyalty | Cineplex Scene, UCI Bestenlist: points, tiers, member-only offers | Membership (Rev. 27) extended by points per booking + tier badge on account page |
| Ticket wallet | Mobile-first QR ticket in app/wallet | Booking confirmation page shows QR (dependency-free PHP QR generator) + "add to wallet" deep links |
| VIP/lounge | Astor Film Lounge: loungers, table service, lounge-only entrances | Luxury lounges (halls 8–9) with lounge packages; separate lounge booking flow |

## 2. Flagship location: Main-Taunus-Zentrum, Sulzbach (Taunus)

- **Address:** Main-Taunus-Zentrum 1, 65843 Sulzbach (Taunus) – Frankfurt am Main West.
- **Catchment:** Rhein-Main; direct A3/A66 access; shoppers/park-and-movie from
  Frankfurt West, Bad Homburg, Hochtaunuskreis.
- **Premium positioning inside the MTZ:** velvet loungers, bar counter with
  cocktails & finger food, VIP lounge halls, premiere events.
- **Parking:** free on-site parking at the MTZ; bike racks; U-Bahn/S-Bahn +
  bus links documented on the location page.
- **Content changes:** footer address & parking notice, `location_map`
  captions, booking PDF parking hint, FAQ knowledge base, imprint, deals copy.

## 3. Image & icon tooling research (open source / free)

| Option | License | Local? | Integration |
|--------|---------|--------|-------------|
| **ComfyUI** (Stable Diffusion / SDXL / Flux) | SD/Open rails licenses; Flux.1 dev = non-commercial | Yes, `host.docker.internal:8188` | OpenAI-compatible `/v1/images/generations` via sd-webui/comfy bridges |
| **AUTOMATIC1111 WebUI + API** | SD-Open AI Public License | Yes, `:7860` | `--api` flag exposes `/sdapi/v1/txt2img` |
| **Stable Horde** | Community, free | Networked | Simple HTTP API, no GPU needed locally |
| **Pollinations.ai** | Free, MIT-ish endpoints | Network only | `https://image.pollinations.ai/prompt/<text>` – zero-setup fallback |
| **Code-generated SVG** | Project-original | Yes | Existing `tools/generate_content_images.php`, `tools/icon_generator.php` (always-available fallback) |

**Decision (ADR-IMG-1):** the new `ImageBridge` uses a provider chain
(comfy bridge → A1111 → Stable Horde/Pollinations → code-generated SVG
placeholder), so poster/icon generation never hard-fails offline. All
generated assets are stored locally under `app/assets/img/` with a
`*_ai.svg/png` suffix and a sidecar `.license.txt` documenting the generator
and model (documentation duty per file, Rev. 28 policy).

## 4. Risks

- Third-party movie posters remain © rights holders (editorial use only);
  AI-generated images must NEVER imitate real posters of running films.
- SD license terms: commercial use of outputs requires checking the specific
  model license (SDXL/Flux differ) – recorded per asset in the sidecar file.