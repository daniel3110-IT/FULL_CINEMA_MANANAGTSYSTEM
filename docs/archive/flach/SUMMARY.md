# SUMMARY — `archive/flach/` (Rev. 32 standardisation suite, consolidated 2027-01-01)

> **Status: archived summary.** The 13-file flat documentation suite from
> Rev. 32 was consolidated into this summary during the 2027-01-01 docs
> restructure. Originals removed — active equivalents live in the 9-domain
> hub (`docs/project/topics/`), `docs/architecture/` and `docs/guides/`.

## What this folder used to hold

| Original doc | Topic | Active successor |
|---|---|---|
| `ARCHITECTURE.md` | Rev. 32 C4 + ADR baseline | [`architecture/high-level-architecture.md`](../../architecture/high-level-architecture.md) |
| `API_SPECIFICATION.md` | early API spec | `app/api/openapi.yaml` + [`reference/openapi/`](../../reference/openapi) |
| `REQUIREMENTS.md` / `REQUIREMENTS_AND_ARCHITECTURE.md` | requirement + NFR baseline | [`project/topics/01_Vision_and_Concept/`](../../project/topics/01_Vision_and_Concept) |
| `AI_INTEGRATION_GUIDE.md` | early AI/LLM integration notes | `app/includes/llm_bridge.php` docs + [`project/topics/06_AI_and_Automation/`](../../project/topics/06_AI_and_Automation) |
| `SECURITY_AUDIT.md` | Rev. 32 OWASP audit | [`architecture/guidelines/SECURITY_AUDIT.md`](../../architecture/guidelines/SECURITY_AUDIT.md) (active) |
| `TESTING_AND_QA.md` | Rev. 32 QA notes | [`architecture/guidelines/TESTING_AND_QA.md`](../../architecture/guidelines/TESTING_AND_QA.md) (active) |
| `TOOLS_GUIDE.md` | dev tooling notes | `dev_and_test/` + [`guides/`](../../guides) |
| `INSTALLATION_DOCKER_CONTAINERS.md` | container install guide | [`guides/setup/`](../../guides/setup) + `dev_and_test/docker_containers/` |
| `INSTALLATION_LOCAL_LAMP.md` | LAMP install guide | [`guides/setup/`](../../guides/setup) |
| `CHANGELOG_AND_MIGRATION.md` | Rev. ≤ 32 changelog | [`reference/status_history/`](../../reference/status_history) |
| `RESEARCH_CINEMA_BENCHMARK_MTZ.md` | cinema benchmark research | [`project/topics/01_Vision_and_Concept/`](../../project/topics/01_Vision_and_Concept) |

## Key facts retained

- Rev. 32 was the first complete English documentation pass; superseded by
  the Rev. 65 9-domain hub.
- Archived as flat files (no subfolders) — that flat layout is why the folder
  was called `flach` (German for "flat").
- Rule: archive content is reference only — never add new content here.
