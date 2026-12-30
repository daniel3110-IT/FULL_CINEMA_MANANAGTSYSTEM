# EXTERNAL_CHAT_HANDOFF — KI_CINEHAUS (context persistence)

> **Protocol:** update this file after EVERY completed step/phase (progress, decisions,
> changed files, next-step prompt). On phase completion also write
> `snapshot_<phase>_<YYYY-MM-DD>.md` (copy of this file). A fresh chat/LLM resumes by
> reading this file first, then the referenced phase file only.
> Last update: **16.12.2026 — ALL PHASES DONE (00–05)** + **Rev. 47** (container CPU/RAM limits removed, see §7b). Open items: Docker-host gates (Phase 03) + owner confirmation D-02 (budget cap).

---

## 1. Session snapshot

| Item | Value |
|---|---|
| Workspace | `$PROJECT_ROOT/` |
| Repo state | **Rev. 45** (docs index dated 15.12.2026); branch `master`, HEAD `32c9623` |
| Uncommitted work | ⚠️ **large docs reorganisation in working tree** (`git status`: M AGENT.md, M LDAP_AUTH_FIX.md, M docs/00_future_project/README.md, many `D` under `docs/00_future_project/` = moved to `docs/project/requirements/`). **Never revert / never commit blind.** |
| Measured size | 760 files / 76 840 lines (excl. caches) — see `inventory_2026-12-16.md` |
| Plan folder | `docs/project/requirements/rcode_capture-code-implementer/finel_prozese_plaung/` (created 16.12.2026) |
| Roles registry | `docs/project/requirements/rcode_capture-code-implementer/_project_projekt_manahmet tempalet/roles/` (21 personas + `_routing_matrix.md`) |
| FinOps SSoT | `docs/reference/finops/ledger.md` (cap $20 — **breached**, see §4) |

## 2. Tooling constraints (important for continuation)

- **Integrated terminal:** reports exit code 1 / "completion not observed" but **does run**
  (output visible in terminal buffer; not always capturable). Workaround: redirect output to
  `/tmp/*.txt` and read with the file-read tool. Heredocs may truncate — write scripts to files first.
- **No `pdftotext`.** PDFs extracted with stdlib Python (`/tmp/extract_pdf2.py`, CID/ToUnicode aware).
- Never claim a gate passed without running it. Smoke baseline: **47/49** (2 pre-existing seat-data deviations — do not "fix").

## 3. Phase status

| Phase | File | Status | Notes |
|---|---|---|---|
| 00 | `00_phase_bootstrap_and_inventory.md` | **DONE** (16.12.2026) | plan files + README + handoff + inventory + PDF extract + git baseline |
| 01 | `01_phase_system_audit.md` | **DONE** (16.12.2026) | `SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` created; drift F-01..F-03 fixed; `code_audit.py` exit 0 |
| 02 | `02_phase_finops_calibration.md` | **DONE** (16.12.2026) | FINOPS report created; ledger reconciled (P1 actuals $73.91 · P2 cap $15 proposed); effort ch. 12; `code_audit.py` exit 0 |
| 03 | `03_phase_dev_test_consolidation.md` | **DONE** (16.12.2026) | `dev_and_test/` created (tests, simulations, docker_containers, tools_dev, bin/demo.sh); compat symlinks at old paths; smoke 33/33 both paths; code_audit exit 0. Docker-host gates pending (no docker/php CLI here) |
| 04 | `04_phase_github_template_export.md` | **DONE** (16.12.2026) | canonical v1.1.0 suite README rewritten; export `KI_PROJECT_TEMPLATES/` (100 files, TREES_EQUAL); tempalet copy → pointer README; secret scan clean |
| 05 | `05_phase_mvp_and_roadmap.md` | **DONE** (16.12.2026) | M1–M5 requirement stubs in `docs/00_future_project/`; ledger §6b roadmap budget; M0 gates confirmed (Docker-host gates pending) |

## 4. Empirical FinOps baseline (from PDFs, 2026-11-15 → 2026-12-15)

Full tables: `finops_pdf_extract_2026-12-16.md`. Headline:
- **Total $73.91 · 2.056 B tokens · 7,066 requests** (OpenRouter).
- **78.6 % of spend ($58.13) on escalation/frontier** (Opus 5.5 $28.09 / 229 req; Qwen3.6 Plus
  $25.43; Qwen4 Max $4.20; Haiku 5.5 $0.41) for only 7.9 % of tokens → violates the 85/12/3 policy.
- Cheap tiers did 91.4 % of tokens for $15.78 (Qwen4 35B $6.52 / 3,459 req; DS Flash 1214 $3.50;
  DS Pro $3.06; DS Flash 1017 $2.70).
- Ledger cap $20 vs. actual $73.91 (3.7×) → reconcile in Phase 02 (proposal: close period 1 with
  actuals, re-baseline cap $15 for phases 0–5, thresholds stay 50/80/100 %).
- 12-14 alone = $47.87; 12-15 = $19.67.
- Model policy (ledger §2): Act = DeepSeek V4.1 Flash 1017 ($0.0063/M eff) · Plan = DeepSeek V4 Pro
  ($0.2187/M) · Bulk = Qwen4 35B A3B ($0.0071/M) · Escalation ONLY with approval = Qwen3.6 Plus
  ($0.2620/M) / Qwen4 Max ($1.4162/M) · Frontier (Opus) = avoid.

## 5. Verified path registry (do not guess paths)

```
docs/_project-templates/                 template suite v1.0.0 (canonical, newer)
docs/project/requirements/archive/    archived requirements + audit-fix plans (moved from 00_future_project)
docs/project/requirements/rcode_capture-code-implementer/
    ├── audit_Planung_dodu/ (8) · analyse_implementierung/ (4) · doku/ (working results)
    ├── exdente/ (batch docs)
    ├── _project_projekt_manahmet tempalet/   template copy (older) + roles/ (21 personas)
    └── finel_prozese_plaung/                 THIS plan (00–05 + chat_handoff/)
docs/guides/03_guides/                          GUIDE.md · GUIDE_Production.md (Rev. 8, outdated) ·
                                         GUIDE_Test_Environment.md (Rev. 24, outdated) · LDAP_AUTH.md
docs/reference/status_history/              current_state.md · effort_estimate_ai_vs_developers.md (Rev. 39 basis) · ...
docs/architecture/guidelines/                         GUIDELINES.md · CODING_GUIDELINES.md · ARCHITECTURE.md · ...
docs/archive/flach/ (12) · docs/reference/finops/ledger.md · docs/reference/openapi/cinehaus-api-v2.yaml
kino/ (pages 48 thin wrappers · controllers/ · views/ · includes 32 · cli 23 · api 4 · sql 11)
docker/dev/ (stack) · docker/local-apache/ · docker/apache-vhost.conf
tests/ (21) · simulations/ (12) · tools/ (12) · .github/workflows/ci.yml
root: docker-compose.yml (cinehaus-prod, :8090) · Dockerfile (php:8.5-apache + pdo_mysql) · AGENT.md
```

## 6. Findings register (for Phases 01–05)

- **F-01 (Phase 01) — FIXED 16.12.2026** `GUIDE_Production.md` Rev. 8: claims `test_credentials.md` gitignored (it is
  committed by design since Rev. 24); missing Rev. 39 compose facts (:8090, networks), LDAP/RBAC, prune CLI.
  → Fixed: header + checklist, php:8.5, vhost deflate/expires, compose `cinehaus-prod` :8090, AI-containers note, matrix link.
- **F-02 (Phase 01) — FIXED 16.12.2026** `GUIDE_Test_Environment.md` Rev. 24: simulator ports 8081–8084 (now 8181–8184
  per Rev. 39 / AGENT.md); old smoke URL path example.
  → Fixed: ports, smoke URL → :8081, simulator UI :8184, `stop --alle`, read-only admin_containers, PHP/MariaDB versions, gitignore claims.
- **F-03 (Phase 01) — FIXED 16.12.2026** `docs/README.md` index links point to `00_future_project/…` (moved);
  `00_CHAT_HANDOFF_WEITERMACHEN.md` now lives in `rcode_capture-code-implementer/doku/chat/`.
  → Fixed: header links, folder table rows, MASTER_PROJECT_PLAN ref, 03_guides row (5 files incl. matrix).
- **F-04 (Phase 02) — FIXED 16.12.2026** Ledger cap $20 vs. actual $73.91; ledger only tracks $0.24.
  → ledger Period 1 closed with actuals + breach flagged; Period 2 cap $15.00 proposed; usage rows appended.
- **F-05 (Phase 02) — FIXED 16.12.2026** Effort estimate basis = Rev. 39 (381 files/48 851 L, 217 PD) vs. today 760 files/76 840 L.
  → chapter 12 added (measured 16.12.2026; packages 50–52; mean 262 PD; empirical API costs); ch. 9 untouched.
- **F-06 (Phase 03) — FIXED 16.12.2026** `AGENT.md` §6 rule 6 "no new top-level folder" conflicts with client order
  `dev_and_test/` → AGENT.md amended (rule 6 exception + repo map + commands).
- **F-07 (Phase 04) — FIXED 16.12.2026** Two diverged template copies; canonical = `docs/_project-templates/`
  (newer on every differing file: FE/BE/api blueprints + 3 extra finops files). Export `KI_PROJECT_TEMPLATES/`
  created (100 files incl. `.gitignore`, TREES_EQUAL); tempalet copy README → pointer (roles untouched).
- **F-08 (Phase 03, check) — RESOLVED 16.12.2026** `tools/.docker_proxy_token` and `kino/backups/` WERE in `.gitignore`
  (old paths) — new physical paths added (`.gitignore` Rev. 46: dev_and_test/docker_containers/.env(.example),
  tools_dev/.docker_proxy_token, docker_containers/integrations.json, ldap/generated/, simulations/_data_store/) → `git check-ignore` verified.
  `Films` root entry not yet identified (low priority, check on next session).
- **F-09 (Phase 03/04) — FOUND + FIXED 16.12.2026** `.gitignore` Rev. 45 line 13: **`test_credentials.md` is gitignored**
  (nc-provision.sh writes generated credentials into it; earlier revisions committed a fictional-only version).
  Guide/matrix wording corrected from "committed by design" → "gitignored since Rev. 45".

## 7. Decisions log

| # | Decision | Status |
|---|---|---|
| D-01 | Phased execution follows plan files 00→05; handoff updated after each phase | accepted (user approved plan) |
| D-02 | Budget re-baseline: close period 1 with actuals, new cap $15 | **proposed — confirm in Phase 02** |
| D-03 | `dev_and_test/`: physical move + compat symlinks at old paths (`tests`, `simulations`, `tools`, `docker/dev`) | **executed 16.12.2026** |
| D-04 | Template canonical = `docs/_project-templates/`; tempalet copy → pointer + roles | **executed 16.12.2026** (v1.1.0 suite + export) |
| D-05 | High-end model use = No for every phase 00–05 (escalation only with explicit approval) | accepted |

## 7b. Rev. 47 — container CPU/RAM limits removed (16.12.2026, post-plan change)

Client order: "Remove all resource limits ... no longer needed. cleanup".

| Change | File(s) |
|---|---|
| Removed **11 `deploy.resources.limits` blocks** (2 prod: web/db · 9 dev: web, db, phpmyadmin, ldap, lam, nextcloud-db, nextcloud, collabora, coturn) | `docker-compose.yml`, `dev_and_test/docker_containers/docker-compose.yml` |
| Comments updated (Rev. 47 markers, header budget paragraph rewritten, per-service cap comments removed, nextcloud-db note) | both compose files |
| Hardware section rewritten (planning estimates only; "no per-container limits") + Rev. 47 changelog entry | `README.md` |
| §1.6 / §2.1 table ("Limits" = –) / §4 note | `docs/guides/03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md` |
| Infra-Ledger §4 rows → "keine (Rev. 47 entfernt)", worst-case sum retired | `docs/reference/finops/ledger.md` |
| Dev-stack table + hardware paragraph | `docs/architecture/guidelines/SYSTEM_INFRASTRUCTURE.md` |
| Hardware sections updated | `docs/archive/flach/INSTALLATION_DOCKER_CONTAINERS.md`, `docs/archive/flach/AI_INTEGRATION_GUIDE.md` |
| Index wording ("Hardware") | `docs/README.md` |
| GUI labels: "RAM cap" → "RAM est."; help text "Σ RAM estimates … stack_registry.json" (budget guard kept — registry-based, NOT compose-based) | `dev_and_test/tools_dev/cinehaus_control_gui.py` |
| Lesson L-9 note "(KI_CINEHAUS removed its own limits in Rev. 47)" + export sync | `docs/_project-templates/blueprints/reference/lessons-from-cinehaus.md`, `../templates/…` |

**Gates (16.12.2026):** YAML parse — prod 2 services / dev 9 services, `with_limits=[]` · `py_compile` GUI OK ·
`code_audit.py` exit 0 · smoke 33/33 · export parity `docs/_project-templates` ↔ `../00_PROJECT_TEMPLATES` ok
(the user **renamed** `KI_PROJECT_TEMPLATES` → **`00_PROJECT_TEMPLATES`** and ran `git init` there).
**Not affected:** Control Center `stack_model.py` / `stack_registry.json` / `test_stack_*.py` (budget values are
registry planning values, independent of compose limits).

## 8. Next-step prompt (resume in a fresh chat)

```
KI_CINEHAUS plan (finel_prozese_plaung 00-05) is COMPLETE (16.12.2026). Remaining follow-ups:
1) OWNER: confirm D-02 (Period 2 FinOps cap $15.00) in docs/reference/finops/ledger.md §1
2) DOCKER HOST: run phase-03 pending gates:
   bash dev_and_test/tests/e2e_core_only.sh && bash dev_and_test/tests/e2e_rbac.sh
   bash dev_and_test/bin/demo.sh status   (and an import/reset round-trip on the dev DB)
   docker compose (prod file) config check unchanged
3) GITHUB: cd ../KI_PROJECT_TEMPLATES && git init && git add -A && git commit -m "Template suite v1.1.0"
   + push + enable "Template repository" in GitHub settings
4) OPTIONAL: identify root `Films` entry (F-08 leftover); commit the working tree
   (contains: docs reorg, dev_and_test consolidation, Phase 00-05 docs — renames need `git add -A`)
   NEVER revert the uncommitted moves. Model tier for follow-ups: Low.
```
