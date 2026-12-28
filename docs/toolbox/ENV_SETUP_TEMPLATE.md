# ENV_SETUP.md — «PROJECT_NAME» · «ENVIRONMENT_TYPE» Environment

> Copy this file to `<project>/docs/ENV_SETUP.md` (see [`README.md`](README.md) §2), replace
> every `«…»` placeholder, delete rows that do not apply. Host facts (OS, hardware, drivers,
> runtimes, ports, paths) live in [`../SYSTEM_INVENTORY.md`](../SYSTEM_INVENTORY.md) and are
> **referenced, never copied**; the machine-readable project binding is
> [`../PROJECT_PROFILE.yaml`](../PROJECT_PROFILE.yaml).
> **English only · Dev/Test only — Production is AI-free** (`AGENTS.md` §2e).
> Last updated: «YYYY-MM-DD»

---

## 1. Project & Environment Metadata

| Field | Value |
|---|---|
| Project Name | «PROJECT_NAME» |
| Environment Type | «Dev» / «Test» / «Staging» — one value per file |
| Environment Scope | «local workstation» / «CI runner» / «shared lab host» |
| Repository | «repo URL or local path» |
| Tier | «1–4» (`tiers/scaling_matrix.md`) |
| Domain | «software» / «design» / «infra» / «universal» |
| Owner | «OWNER» |
| Reviewer | «REVIEWER» |
| Last Updated | «YYYY-MM-DD» |
| Related ADR | «adr/0001-….md» |
| Host inventory | `SYSTEM_INVENTORY.md` (single source of truth — reference only) |
| Project profile | `PROJECT_PROFILE.yaml` (`tier` · `security_mode` · `capabilities` · `local_endpoints` · `constraints`) |
| Cost ledger | `docs/reference/finops/ledger.md` |

---

## 2. OS & Container Runtime

### 2.1 Operating system

| Item | Value | Verified with |
|---|---|---|
| OS | «Ubuntu 26.04 LTS (Canonical)» — see `SYSTEM_INVENTORY.md` §2.1 | `lsb_release -a` |
| Kernel | «6.x» | `uname -r` |
| Shell | «bash 5.x» | `bash --version` |
| Architecture | «x86_64» / «arm64» | `uname -m` |
| Runtime / isolation model | «native» / «Docker» / «Podman (rootless)» / «Dev Container» / «KVM+LXC VM» | `docker --version` |
| Container engine + Compose | «Docker Engine 27 + Compose v2» | `docker compose version` |

### 2.2 Isolation model — pick one, delete the rest

| Model | When to use | Entry point | Notes |
|---|---|---|---|
| Native on host (`venv` / `conda`) | one runtime, no service dependencies | `«.venv/bin/python»` | never install into the system Python; pin the interpreter |
| Docker / Docker Compose | local services (DB, cache, broker) | `docker compose up -d --wait` | `blueprints/infrastructure/docker-compose-hardened.yml` |
| Podman (rootless) | daemonless / least privilege | `podman compose up -d` | same compose file, no socket group needed |
| Dev Container | editor-reproducible onboarding | `.devcontainer/devcontainer.json` | one toolchain, pinned base image |
| Conda | scientific / CUDA-ROCm stacks | `conda env create -f environment.yml` | record the lock file |
| LXC / KVM | integration or staging parity | `lxc/`, `kvm/` in `examples/03_infrastructure_and_sysadmin/` | Tier 3+ only |

**Rules**

- Every container/VM declares explicit `cpus` + `memory` limits (`finops/infrastructure-cost-control.md`).
- Publish ports to `127.0.0.1` only; a `0.0.0.0` bind needs human approval + firewall rule
  (`SYSTEM_INVENTORY.md` §4.5).
- Pinned image tags — no `:latest` in test (`blueprints/testing/integration-environments.md`).
- Register every new port in `SYSTEM_INVENTORY.md` §4.2 **before** enabling the service.

---

## 3. Core Language & Runtime Versions

| Runtime | Pinned version | Install source | Verified with |
|---|---|---|---|
| Python | «3.14.x» | apt · `pyenv` · `uv` | `python3 --version` |
| Node.js | «22.x LTS» | `nvm` · apt | `node --version` |
| Rust / C++ toolchain | «1.8x» / «gcc 14» | `rustup` · `build-essential` | `rustc --version` |
| PHP | «8.3» | apt | `php --version` |
| Go / Java | «—» | «—» | `go version` |
| GPU / accelerator stack | «none» · «Vulkan (iGPU)» · «ROCm x.y» · «CUDA x.y» | apt · vendor repo | `vulkaninfo --summary` · `rocminfo` · `nvidia-smi` |
| Package manager | «pip» · «uv» · «npm» · «composer» · «cargo» | — | `«pip --version»` |

**Rules**

- List only versions you actually ran; a guessed version breaks reproducibility
  (`SYSTEM_INVENTORY.md` §3.1).
- **iGPU hosts:** Vulkan is the stable path; ROCm works on the Radeon 680M only with
  `HSA_OVERRIDE_GFX_VERSION=10.3.0` (unofficial) — see `SYSTEM_INVENTORY.md` §2.4.
- **CUDA / ROCm:** state the driver + runtime version and the exact device
  (`nvidia-smi -L`, `rocminfo | grep gfx`); vLLM-class serving needs a dedicated GPU.
- Keep the lock file committed (`requirements.lock`, `package-lock.json`, `Cargo.lock`,
  `composer.lock`).

---

## 4. Software Stack & Dependencies

### 4.1 Services & datastores

| Component | Image / version | Loopback port | Purpose | Health check |
|---|---|---|---|---|
| Database | «postgres:16» | `5432` | «primary store» | `pg_isready -h 127.0.0.1` |
| Cache | «redis:7» | `6379` | «sessions / queue» | `redis-cli ping` |
| Message broker | «rabbitmq:4» · «nats» · «—» | `5672` | «async jobs» | `rabbitmq-diagnostics ping` |
| Vector store | «qdrant» · «pgvector» · «chroma» · «—» | `6333` | «embeddings / RAG» | `GET /readyz` |
| Object store | «minio» · «—» | `9000` | «artifact storage» | `GET /minio/health/live` |
| Reverse proxy | «caddy» · «nginx» · «—» | `8080` | «TLS termination, `.test` names» | `curl -fsS /healthz` |

### 4.2 Local AI runners (Dev/Test loopback only)

| Runner | Endpoint | Model(s) | Purpose | Health probe |
|---|---|---|---|---|
| Ollama | `http://127.0.0.1:11434` | «qwen3-coder:30b» | default local LLM | `GET /api/tags` |
| LM Studio | `http://127.0.0.1:1234/v1` | «model-id» | GUI test bench, OpenAI-compatible | `GET /v1/models` |
| llama.cpp server | `http://127.0.0.1:8081` | «gguf-id» | fine-grained flags / benchmarking | `GET /health` |
| vLLM | «n/a on iGPU» | «—» | throughput serving (dGPU only) | `GET /health` |
| n8n | `http://127.0.0.1:5678` | — | workflow automation | `GET /healthz` |
| ComfyUI | `http://127.0.0.1:8188` | «checkpoint-name» | image / video pipelines | `GET /system_stats` |

`security_mode: local-only` in `PROJECT_PROFILE.yaml` is a hard block on every external LLM
host (`AGENTS.md` §2f); cloud escalation needs the §2c decision gate.

### 4.3 System packages (`apt` / `flatpak`)

```bash
sudo apt update
sudo apt install -y «git curl jq build-essential python3-venv ffmpeg …»
flatpak install -y flathub «org.example.App»   # only when no apt package exists
```

| Package / App | Why this project needs it | Undo |
|---|---|---|
| «build-essential» | «native extensions» | `sudo apt remove «pkg»` |
| «ffmpeg» | «audio / video pipeline» | `sudo apt remove ffmpeg` |
| «flatpak app id» | «GUI tool, no apt package» | `flatpak uninstall «id»` |

> Never install more than the project needs; every extra package is an unpatched surface
> (`blueprints/infrastructure/server-baseline-hardening.md`).

### 4.4 Language-level dependencies

```bash
python3 -m venv .venv && . .venv/bin/activate
pip install -r requirements.lock          # Python
npm ci                                     # Node.js
composer install                           # PHP
cargo fetch                                # Rust
```

Add a dependency only with a FinOps/licence note (`AGENTS.md` §6, `adr/000-template.md`).

---

## 5. Environment Variables & Secrets Management

### 5.1 Rules

- `.env.example` is **committed** with placeholders only; `.env` / `.env.local` stay
  gitignored (`.gitignore`) and are never committed, pasted into a prompt, exported into a
  workflow JSON or copied into a handover package.
- Real values come from the process environment or the encrypted store (`pass`,
  `keepassxc`, `age`) — see `SYSTEM_INVENTORY.md` §5.3.
- `python3 scripts/audit/secret_scanner.py --root .` must exit `0` before every commit.
- **Dev/Test credentials only.** No production secret, token, key or dump exists on this
  workstation (`SYSTEM_INVENTORY.md` §5.4, `AGENTS.md` §2e).

### 5.2 `.env.example` skeleton (committed, placeholders only)

```dotenv
# ---- application ----
APP_ENV=«dev|test|staging»
APP_PORT=8080
APP_BASE_URL=http://127.0.0.1:8080
LOG_LEVEL=«debug»

# ---- datastore ----
DATABASE_URL=postgresql://«user»:«password»@127.0.0.1:5432/«db»

# ---- local AI (loopback only) ----
LLM_BASE_URL=http://127.0.0.1:11434
LLM_MODEL=«model-id»
LLM_MAX_CONTEXT=8192

# ---- optional integrations: OFF by default (core-first) ----
FEATURE_«INTEGRATION»_ENABLED=false
```

### 5.3 Required keys

| Key | Required | Secret | Scope | Value source |
|---|---|---|---|---|
| `APP_ENV` | yes | no | all | `.env.local` |
| `DATABASE_URL` | yes | password part | dev/test | `.env.local` |
| `LLM_BASE_URL` | «yes/no» | no | dev | loopback endpoint (§4.2) |
| `«API_KEY_NAME»` | «yes/no» | **yes** | «dev/test» | secret store — entered by the operator, never written here |

---

## 6. Setup, Build & Verification Commands

All commands are copy-paste reproducible from a clean checkout and follow the standard
`setup/` contract (`blueprints/universal/universal-tool-and-setup-adapter.md`): exit codes
`0` green · `1` runtime error · `2` missing prerequisite or usage error.

### 6.1 Pre-flight (read-only, must pass first)

```bash
python3 setup/check_prerequisites.py --dry-run   # exit 0 = every declared tool present
python3 --version && docker compose version      # spot-check the §3 pins
```

### 6.2 Reproducible setup (idempotent, dry-run first)

```bash
python3 setup/install_dev.py --dry-run    # prints the plan, mutates nothing
python3 setup/install_dev.py              # idempotent install
cp .env.example .env.local && "$EDITOR" .env.local
```

**Rollback:** «one line per mutating step (`sudo apt remove …`, `docker compose down -v`,
restore the VM snapshot), or state "additive only"».

### 6.3 Build & run

```bash
«pip install -e .»      # or: npm run build / cargo build / make build
python3 setup/run_local.py        # starts loopback services only, waits for health
docker compose up -d --wait       # when the stack is containerized
```

### 6.4 Health checks

```bash
curl -fsS http://127.0.0.1:8080/healthz
curl -fsS http://127.0.0.1:11434/api/tags         # local LLM
docker compose ps --format '{{.Service}} {{.Status}}'
```

### 6.5 Test suite & gates

```bash
«pytest -q»                       # unit
«npm test»                        # frontend unit
«pytest -q -m integration»        # disposable env: blueprints/testing/integration-environments.md
«ruff check . && shellcheck scripts/**/*.sh»   # lint gate
```

| Gate | Command | Expected |
|---|---|---|
| pre-flight | `python3 setup/check_prerequisites.py --dry-run` | exit `0` |
| lint | «ruff check .» | exit `0` |
| unit | «pytest -q» | «n passed» |
| integration | «pytest -q -m integration» | «n passed» |
| secret scan | `python3 scripts/audit/secret_scanner.py --root .` | exit `0` |
| repo integrity | `python3 scripts/audit/verify_repo_integrity.py --strict` | exit `0` |

---

## 7. Hardware / Resource Constraints

> Host capacity is documented once in `SYSTEM_INVENTORY.md` §2.2 — reference it, never copy
> the numbers. This section states only the **share** this project may consume.

| Resource | Budget for this stack | Rationale |
|---|---|---|
| Host RAM | «64 GiB total» (see `SYSTEM_INVENTORY.md` §2.2) | single source of truth |
| RAM allocated to this stack | «≤ 24 GiB worst case» | leaves headroom for the desktop and one model |
| VRAM / GTT | «shared via GTT — no dedicated VRAM» | iGPU draws from the system RAM pool |
| CPU threads | «≤ 8 of 16» | keep 2 free for the desktop / IDE |
| Disk | «≤ 200 GB» | images, models, workspaces, snapshots |
| Inference ceiling | `constraints.max_vram_gb` · `constraints.max_context_tokens` from `PROJECT_PROFILE.yaml` | explicit `num_ctx` / `max_tokens` |

### 7.1 Per-service limits (worst-case sum must fit the budget)

| Service | `cpus` | `memory` | Notes |
|---|---|---|---|
| app | `2` | `1g` | «—» |
| database | `2` | `2g` | «ephemeral volume in test» |
| llm runner | «4» | «12g» | one model loaded at a time, short `keep_alive` |
| «worker / cache» | «1» | «512m» | «—» |

### 7.2 Guardrails

- Every container/VM declares explicit CPU + RAM limits
  (`finops/infrastructure-cost-control.md`).
- The worst-case sum of limits stays below host capacity — recompute it whenever a service
  is added (`roles/architecture/senior-principal-infrastructure-architect.md`).
- iGPU jobs stay short and iterative; heavy renders escalate to cloud Tier 3
  (`../AI_PROJECT_TEMPLATES/rules/3-tier-pipeline.md`, `SYSTEM_INVENTORY.md` §2.4).
- One large model at a time; set an explicit context ceiling instead of the model default.

---

## 8. Instantiation Checklist

- [ ] Every `«…»` replaced or the row deleted — no placeholder survives.
- [ ] Versions pinned and each one verified by a recorded command (§3).
- [ ] Ports registered in `SYSTEM_INVENTORY.md` §4.2 and bound to `127.0.0.1`.
- [ ] `.env.example` committed · `.env*` gitignored · `secret_scanner.py` exits `0`.
- [ ] Setup / install / run commands reproduce the environment from a clean checkout
      (pre-flight → dry-run → install → run).
- [ ] Health checks and test gates green (§6.4, §6.5).
- [ ] Resource limits declared per service; worst-case sum fits the host budget (§7).
- [ ] Dev/Test only — no production host, credential, endpoint or data (`AGENTS.md` §2e).
- [ ] Filled document stays ≤ ~350 lines (`AGENTS.md` §2d) — link, do not copy.

---

## 9. Change Log

| Date | Change |
|---|---|
| «YYYY-MM-DD» | created from `toolbox/ENV_SETUP_TEMPLATE.md` (template v1.8.0) |
