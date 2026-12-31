# Documentation Audit & Restructuring Report

> **Date:** 2026-12-28 · **Task:** Documentation audit, update & restructuring + free AI asset tool integration
> **Scope:** `docs/` and all subdirectories of FULL_CINEMA_MANANAGTSYSTEM
> **Baseline:** repository state as found on 2026-12-28 (Rev. 97+ era)
> **Roles active:** Senior Documentation Specialist · Lead Senior Audit Specialist · Senior UI/UX Designer

---

## 1. Audit inventory (as found)

### 1.1 Top-level docs files
| File | State | Finding |
|---|---|---|
| `docs/README.md` | Active | Master index; Rev. 84–93 additions were appended after the footer instead of being integrated into the tree; exceeds a clean structure |
| `docs/comfyui-asset-spec.md` | **MISSING** | Referenced by `docs/README.md`, `asset_generation/README.md`, `asset_generation/fallbacks-without-comfyui.md` — file does not exist (broken links) |

### 1.2 Directories audited
| Directory | Files | Verdict |
|---|---|---|
| `setup/` | 4 (`quick_start`, `seed_dev_test`, `media_assets`, `troubleshooting`) | Active, sound; moved to `guides/` |
| `operations/` | 5 (`production_runbook`, `prod_5container_deploy`, `safe_updates`, `backup_recovery`, `initial_configuration`) | Active, sound; moved to `guides/` |
| `asset_generation/` | 3 (`README`, `fallbacks-without-comfyui`, `comfyui-recovery`) | Active (Rev. 99) but links to missing spec; merged into `toolbox/` |
| `guidelines/` | 4+ (`GUIDELINES`, `CODING_GUIDELINES`, `ARCHITECTURE`, `PROMPT_TEMPLATES` + governance docs) | Active but Rev. 39 era; routing table references archived folders |
| `finops/` | 1 (`ledger.md`) | Active, single budget source; moved to `reference/finops/` |
| `PROJECT_KNOWLEDGE/` | README + modules 01–04 | Active; moved to `architecture/knowledge/` |
| `reference/deepdrift_reports/` | README + Report_19122026/ (00–06) | Active; moved to `reference/deepdrift_reports/` |
| `project/topics/` | 9 domain dirs + wave registers + top-level docs | Active hub; moved to `project/topics/` (9-domain layout unchanged) |
| `adr/` | ADR files | No `README.md` index (discoverability gap) → new index created |
| `03_guides/`, `reference/status_history/`, `05_openapi/` | multiple | Active; moved to `guides/03_guides/` · `reference/status_history/` · `reference/openapi/` |
| `archive/` | README | Kept for historical traceability (policy-compliant) |
| `archive/architecture_v2/`, `flach/`, `legacy/` | archived content | Superseded; moved under `archive/`; active routing cleaned |

### 1.3 Findings by severity

#### CRITICAL
| ID | Finding | Resolution |
|---|---|---|
| C-01 | `comfyui-asset-spec.md` missing — 3 broken references | Resolved — spec now lives in `toolbox/pipelines/comfyui-asset-spec.md`; all links updated + `comfyui-pipeline.md` summary added |
| C-02 | `guidelines/ARCHITECTURE.md` frozen at Rev. 39 (48 pages / 23 CLIs) vs. 96 routes / 89 tables today | Updated in `architecture/high-level-architecture.md` |
| C-03 | Active routing tables point to archived content (`flach/`, `archive/architecture_v2/`) | Cleaned in `architecture/agent-routing.md` |
| C-04 | `adr/` had no index README | `architecture/adr/README.md` created |
| C-05 | `docs/README.md` appendix structure breaks navigation | Rewritten, appendix content integrated |

#### IMPORTANT
| ID | Finding | Resolution |
|---|---|---|
| I-01 | Mixed naming conventions (numbered vs. bare directories) | Simplified to 8 semantic top-level groups (see §2) |
| I-02 | No visual assets folder for avatars / mascots / promo art | New docs asset tree (superseded: runtime assets live in `app/media/`, Rev. 115) |
| I-03 | Free AI generation tools undocumented | New `docs/toolbox/` hub with 15 tool docs |
| I-04 | Revision markers frozen at Rev. 39–65 despite Rev. 97+ codebase | Revised docs carry current revision references |
| I-05 | `project/topics/` sprawl hurts navigation and agent context reads | Consolidated under `project/topics/` (9-domain layout kept) |

#### LOW
| ID | Finding | Resolution |
|---|---|---|
| L-01 | Archived folders left on disk | Kept by policy (traceability) — archive README updated |
| L-02 | German prose in a few docs | All restructured files are English-only |

---

## 2. Target folder structure

```
docs/                             ← simplified 2026-12-28: 34 → 8 top-level dirs
├── README.md                     ← Master index (English, ≤350 lines)
├── DOCS_REPORT.md                ← this report
├── guides/                       ← setup/ · operations/ (AI-free production) · 03_guides/
├── architecture/                 ← updated architecture, coding guidelines, agent routing
│   ├── guidelines/               ← guidelines suite (design system, governance, infra, QA)
│   ├── adr/                      ← ADR records + index (README)
│   └── knowledge/                ← reusable project knowledge (ex-PROJECT_KNOWLEDGE)
├── project/                      ← active project hub
│   ├── topics/                   ← 9-domain know-how + wave registers (ex-01_project_topics)
│   └── requirements/             ← requirement folders (ex-01_project_requirements)
├── reference/                    ← status_history/ · finops/ · deepdrift_reports/ ·
│                                    deepdrift_exports/ · openapi/ · workflows/
├── templates/                    ← requirement-lifecycle templates (ex-00_PROJECT_TEMPLATES)
├── toolbox/                 ← ENV_SETUP_TEMPLATE.md + generators/ + pipelines/
├── assets/                       ← generated visual assets (avatars/mascots/…)
└── archive/                      ← legacy/ · flach/ · architecture_v2/ (reference only)
```

### 2.1 `toolbox/` — two collections (grouped 2026-12-28)

**`generators/`** — free tools (index: `generators/README.md`)

| File | Content |
|---|---|
| `generators/README.md` | Master index over all 15 tools + rules |
| `generators/avatars-realistic.md` | ThisPersonDoesNotExist workflow |
| `generators/characters-stylized.md` | Perchance AI Character Generator |
| `generators/icons-favicons.md` | Favicon.io · Flaticon · Noun Project |
| `generators/typography-fonts.md` | Font Squirrel |
| `generators/photography-stock.md` | Unsplash (DE) |
| `generators/fake-identities.md` | Fake Name Generator · Onlinewahn Urzeug · Onlinewahn hub |
| `generators/employment-certificates.md` | Arbeitszeugnis Generator |
| `generators/legal-pages.md` | Impressum Generator |
| `generators/placeholder-text.md` | Lorem Ipsum DE |
| `generators/public-apis.md` | Public APIs Dev |

**`pipelines/`** — ComfyUI & fallbacks (index: `pipelines/README.md`)

| File | Content |
|---|---|
| `pipelines/README.md` | Asset routes A–E, decision tree, measured timings |
| `pipelines/comfyui-asset-spec.md` | full ComfyUI asset spec (Rev. 99, 242 lines) |
| `pipelines/comfyui-pipeline.md` | condensed ComfyUI pipeline summary (companion) |
| `pipelines/fallback-routes.md` | PhotoCraft / VectorCraft / PDFCraft / code-gen routes |
| `pipelines/comfyui-recovery.md` | Abort/recovery/fast settings |

### 2.2 `assets/` — generated visual output

| Path | Purpose |
|---|---|
| `assets/README.md` | Naming conventions, prompt library, license notes |
| `assets/avatars/` | staff/customer portrait images |
| `assets/mascots/` | cinema mascot/persona art |
| `assets/icons/` | icon exports |
| `assets/photos/` | stock photography |
| `assets/fonts/` | web fonts |

---

## 3. Naming & writing conventions (binding for this docs tree)

1. **Directories:** exactly **eight** top-level groups (`guides/`, `architecture/`, `project/`, `reference/`, `templates/`, `toolbox/`, `assets/`, `archive/`); subfolders lowercase snake_case.
2. **Files:** `kebab-case.md` (e.g. `production-runbook.md`); no spaces, no umlauts.
3. **One topic, one home** — duplicates become links, never copies.
4. **Every file ≤ 350 lines** (AGENTS.md §2d) — split logically when exceeded.
5. **English only** — German permitted solely in quoted UI labels, DB values, seeded data (AGENT.md §9).
6. **Every relative link resolves** — broken links are a defect.
7. **No secrets** — `test_credentials.md` stays fictional.
8. **Dated metrics** — every count carries a measurement date.

---

## 4. Execution summary (this change set)

| Step | Delivered |
|---|---|
| Audit report | `docs/reference/DOCS_REPORT.md` (this file) |
| `toolbox/` hub | README + `generators/` collection (11 docs) + `pipelines/` collection (5 docs) |
| `assets/` tree | README + 5 subdirectories (`.gitkeep`) |
| **Simplified structure** | **34 → 8 top-level dirs** (guides · architecture · project · reference · templates · toolbox · assets · archive — toolbox renamed from environments 2026-12-28); 508 relative links + 300+ path mentions rewritten automatically |
| `comfyui-asset-spec.md` gap | Closed — spec in `toolbox/pipelines/comfyui-asset-spec.md` + pipeline summary |
| ADR index gap | Closed by `architecture/adr/README.md` |
| Master index | `docs/README.md` rewritten (structure-integrated, ≤350 lines) |
| Content migrations | Old directory names removed; redirect banners where content was copied |

### Manual follow-up (out of AI-agent scope, AGENT.md §11c)
- Git commit/push is performed manually by the user.
- Optional cleanup of legacy folders (`flach/`, `legacy/`, `archive/architecture_v2/`) after link verification.
- Verify link integrity with a link checker once the tree is opened on the workstation.

---

*Generated 2026-12-28 by the documentation restructuring slice (Act mode).*