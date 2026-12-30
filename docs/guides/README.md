# guides/ — Setup & Operations Guides

> Canonical index for all how-to guides: Dev/Test setup, production runbooks
> (AI-free) and platform guides.
> **Last updated:** 2026-12-28 · **Back to:** [`../README.md`](../README.md)

---

## 1. `setup/` — Dev/Test environment

| Guide | Purpose |
|---|---|
| [`setup/quick_start.md`](setup/quick_start.md) | clean baseline setup (zero test data) |
| [`setup/seed_dev_test.md`](setup/seed_dev_test.md) | one-command seeded test dataset |
| [`setup/media_assets.md`](setup/media_assets.md) | media & test assets separation (Rev. 66) |
| [`setup/troubleshooting.md`](setup/troubleshooting.md) | Dev/Test troubleshooting |
| [`setup/local_admin_offline_access.md`](setup/local_admin_offline_access.md) | local (offline) admin accounts — production setup & full access without LDAP |

## 2. `operations/` — production runbooks

> Hard rule: production is AI-free (AGENTS.md §2e) — every step is human-executed.

| Runbook | Purpose |
|---|---|
| [`operations/production_runbook.md`](operations/production_runbook.md) | production deployment handover |
| [`operations/prod_5container_deploy.md`](operations/prod_5container_deploy.md) | 5-container Docker stack (Rev. 83) |
| [`operations/safe_updates.md`](operations/safe_updates.md) | data-preserving releases & rollback |
| [`operations/backup_recovery.md`](operations/backup_recovery.md) | open-format backup & restore |
| [`operations/initial_configuration.md`](operations/initial_configuration.md) | operator onboarding checklist |

## 3. `03_guides/` — platform guides (legacy names kept)

| Guide | Purpose |
|---|---|
| [`03_guides/GUIDE.md`](03_guides/GUIDE.md) | main platform guide |
| [`03_guides/GUIDE_Production.md`](03_guides/GUIDE_Production.md) | production guide |
| [`03_guides/GUIDE_Test_Environment.md`](03_guides/GUIDE_Test_Environment.md) | test environment guide |
| [`03_guides/GUIDE_ContainerControl_Py.md`](03_guides/GUIDE_ContainerControl_Py.md) | legacy ContainerControl Python guide |
| [`03_guides/GUIDE_INDEPENDENT_GROUP_STARTS.md`](03_guides/GUIDE_INDEPENDENT_GROUP_STARTS.md) | independent group starts — Core / Management / Simulation (CLI + GUI) |
| [`03_guides/LDAP_AUTH.md`](03_guides/LDAP_AUTH.md) | LDAP authentication |
| [`03_guides/STALWART_MAIL_DOCKER.md`](03_guides/STALWART_MAIL_DOCKER.md) | Stalwart mail Docker setup |
| [`03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md`](03_guides/SYSTEM_DEPENDENCIES_AND_ENV_MATRIX.md) | dependencies & env matrix |
| [`03_guides/MIGRATION_RUNBOOK_REV66_SLICE1.md`](03_guides/MIGRATION_RUNBOOK_REV66_SLICE1.md) | Rev. 66 migration runbook |

## 4. Related

| Doc | Path |
|---|---|
| Dev/Test environment template | [`../toolbox/README.md`](../toolbox/README.md) |
| Asset pipelines & free generators | [`../toolbox/generators/README.md`](../toolbox/generators/README.md) |
| Documentation audit | [`../DOCS_REPORT.md`](../reference/DOCS_REPORT.md) |
