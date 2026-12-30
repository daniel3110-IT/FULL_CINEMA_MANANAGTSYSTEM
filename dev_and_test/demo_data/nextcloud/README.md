# demo_data/nextcloud — Nextcloud Test Data

> Dev/Test only. Orchestrated by `dev_and_test/tes_seed/orchestrator.py`.

| Need | Canonical path |
|---|---|
| Provisioning scripts | `dev_and_test/docker_containers/bin/nc-provision.sh` |
| OIDC login path probe | `dev_and_test/docker_containers/bin/nc-oidc-provision.sh` |
| Bulk user provisioning | `dev_and_test/tes_seed/orchestrator.py` (`seed_nextcloud_*`) |
| Demo file recipes | `docs/toolbox/generators/nextcloud-test-data.md` |

Place any ad-hoc demo upload fixtures under `files/` (create if needed) and list
them in `../manifest.json` when they become part of the default demo flow.
