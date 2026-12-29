# Free Generator Tools — Master Index

> **Purpose:** single entry point for every free, no-sign-up generator tool used by
> FULL_CINEMA_MANANAGTSYSTEM for visuals, icons, fonts, fake test data, legal pages
> and placeholder content.
> **Last updated:** 2026-12-28 · **Related:** [`../assets/README.md`](../../assets/README.md) ·
> [`../DOCS_REPORT.md`](../../reference/DOCS_REPORT.md) · [`README.md`](../README.md) (ENV_SETUP template)

---

## 1. Quick index — all 15 tools

### Visual & character assets (AI)
| Tool | URL | Doc |
|---|---|---|
| ThisPersonDoesNotExist | https://thispersondoesnotexist.com/ | [`avatars-realistic.md`](avatars-realistic.md) |
| Perchance AI Character Generator | https://perchance.org/ai-character-generator | [`characters-stylized.md`](characters-stylized.md) |

### Icons & favicons
| Tool | URL | Doc |
|---|---|---|
| Favicon.io | https://favicon.io/ | [`icons-favicons.md`](icons-favicons.md) |
| Flaticon | https://www.flaticon.com/ | [`icons-favicons.md`](icons-favicons.md) |
| Noun Project | https://thenounproject.com/ | [`icons-favicons.md`](icons-favicons.md) |

### Typography & photography
| Tool | URL | Doc |
|---|---|---|
| Font Squirrel | https://www.fontsquirrel.com/ | [`typography-fonts.md`](typography-fonts.md) |
| Unsplash (DE) | https://unsplash.com/de | [`photography-stock.md`](photography-stock.md) |

### Fake data & identity (Dev/Test only)
| Tool | URL | Doc |
|---|---|---|
| DERKAUFMANN Fake-Daten-Generator | https://derkaufmann.at/tools/fake-daten-generator/ | [`fake-identities.md`](fake-identities.md) |
| Fake Name Generator | https://www.fakenamegenerator.com/ | [`fake-identities.md`](fake-identities.md) |
| Onlinewahn Urzeug | https://www.onlinewahn.de/generator/urzeug.htm | [`fake-identities.md`](fake-identities.md) |
| Onlinewahn hub | https://www.onlinewahn.de/ | [`fake-identities.md`](fake-identities.md) |
| Arbeitszeugnis Generator | https://www.arbeitszeugnisgenerator.de/ | [`employment-certificates.md`](employment-certificates.md) |

### Test-data simulation recipes (local scripts, not a website)

| Recipe | Output | Doc |
|---|---|---|
| Nextcloud company simulation | Word · Excel (real formulas) · PowerPoint · .eml threads | [`nextcloud-test-data.md`](nextcloud-test-data.md) |
| Universal simulation — 1 data core + N adapters | `simulation_welt.json` → CSV · Nextcloud files · Dolibarr REST | [`universal-simulation.md`](universal-simulation.md) |
| All-in-one simulation — profiles · SQL/NoSQL · PNG · PDF+XML invoice · `--serve` API | SQLite+dump · data.json/ndjson · PNG icons · PDFs+XRechnung · docx/xlsx/eml · FastAPI REST | [`universal-all-in-one.md`](universal-all-in-one.md) |

### Legal pages & placeholder content
| Tool | URL | Doc |
|---|---|---|
| Impressum Generator | https://impressum-generator.de/ | [`legal-pages.md`](legal-pages.md) |
| Lorem Ipsum DE | https://www.loremipsum.de/ | [`placeholder-text.md`](placeholder-text.md) |

### API discovery
| Tool | URL | Doc |
|---|---|---|
| Public APIs Dev | https://publicapis.dev/ | [`public-apis.md`](public-apis.md) |

---

## 2. Asset generation pipelines (ComfyUI & fallbacks, Rev. 99)

| Route | Tool | Doc |
|---|---|---|
| **A** — ComfyUI (default) | `scripts/generate_cinema_assets.py` → `http://127.0.0.1:8188` | [`asset-pipeline-overview.md`](../pipelines/README.md) · [`comfyui-asset-spec.md`](../pipelines/comfyui-asset-spec.md) · [`comfyui-pipeline.md`](../pipelines/comfyui-pipeline.md) |
| **B** — PhotoCraft | flatpak `ai.storyteller.photocraft` | [`fallback-routes.md`](../pipelines/fallback-routes.md) |
| **C** — VectorCraft | flatpak `ai.storyteller.vectorcraft` | [`fallback-routes.md`](../pipelines/fallback-routes.md) |
| **D** — PDFCraft | flatpak `ai.storyteller.pdfcraft` | [`fallback-routes.md`](../pipelines/fallback-routes.md) |
| **E** — Code generation (Tier 1) | `app/tools/*.php`, asset_generator | [`fallback-routes.md`](../pipelines/fallback-routes.md) |

ComfyUI trouble? Jump straight to [`comfyui-recovery.md`](../pipelines/comfyui-recovery.md).

---

## 3. Where generated files go

All generated visual assets are stored under [`../assets/`](../../assets) with
deterministic naming — see [`../assets/README.md`](../../assets/README.md).

| Asset type | Storage path | Naming pattern |
|---|---|---|
| Staff / customer portraits | `assets/avatars/` | `avatar-<seq>-<description>.png` |
| Cinema mascots / personas | `assets/mascots/` | `mascot-<seq>-<description>.png` |
| Icons | `assets/icons/` | `icon-<name>.<svg\|png>` |
| Stock photos | `assets/photos/` | `photo-<seq>-<description>.jpg` |
| Web fonts | `assets/fonts/` | `<family>-<weight>.<woff2>` |

---

## 4. Rules for using free generators

1. **Dev/Test only** — generated faces, names and certificates are fictional test data; never use them as real customer or employee records (AGENT.md §10/§2e).
2. **No sign-up spam** — prefer no-sign-up tools (listed above). Free accounts at Flaticon/Noun Project are acceptable for icon downloads.
3. **License hygiene** — Unsplash license (free commercial use), Font Squirrel fonts are commercial-use; check attribution notes per tool doc.
4. **Document the origin** — state tool + date next to each stored asset in the asset folder README.
5. **No secrets in prompts** — never paste real customer data into any generator (AGENTS.md §2e).
6. **Tier 1 first** — deterministic code generation beats any AI tool for icons/diagrams (AGENT.md §12.2).
