# 07 · Removal of Both Legacy Apache+PHP Web Entries

Status: **resolved** (Rev. 87) · Files: `dev_and_test/cinema_containercontrol/container_registry.json`,
`dev_and_test/cinema_containercontrol/src/compose_sync.rs`,
`dev_and_test/cinema_containercontrol/README.md`

## What was removed

| Registry id | Label | Stack | Why |
|---|---|---|---|
| `web` | CINEHAUS Web (Apache+PHP) | `dev` | monolith web service — replaced by the 5-container apps split |
| `quick-web` | Quick-Dev Web (Apache+PHP) | `quickdev` | legacy quick-dev stack web — conflicted on :8081 |
| `quick-db` | Quick-Dev DB (MariaDB 11.4) | `quickdev` | only existed for quick-web; also triggered the `KINO_DB_ROOT_PASS` rc=1 |
| `quick-pma` | Quick-Dev phpMyAdmin | `quickdev` | quick-dev tooling, unused |

Result: 63 → 59 registry services. The split apps containers are the sole
owners of the web ports: `public-web` :8081 · `admin-suite` :8098 ·
`pos-kiosk` :8099 · `cinema-control` :8100 (+ `core-api` :8097).

## Compose files stay (still used elsewhere)

- `dev_and_test/docker_containers/docker-compose.yml` still defines the `web` service
  for backwards compatibility, but it is gated behind `profiles: ["legacy-web"]`
  (Rev. 87) — OFF by default, so the default stack (CMD `up` or GUI Start Stack)
  never binds :8081 twice; `public-web` owns it. ContainerControl does not list
  the legacy service; `compose_sync.rs` ignores it (`IGNORED_SERVICES`) so the
  drift audit (`--sync-registry`) never re-adopts it. The 5 apps-split services
  (previously `docker-compose.apps.yml`) were merged into this file.
- The repo-root `docker-compose.dev.yml` is still referenced by
  `scripts/test_setup.sh` / `test_reset.sh` (quick-dev helpers), so the file
  is kept; the drift audit no longer looks at the quickdev stack. Its
  interpolation requirements (`KINO_DB_ROOT_PASS`) are satisfied by the root
  `.env` (see topic 01).

## Verification

```bash
python3 - <<'EOF'
import json, pathlib
reg = json.loads(pathlib.Path("dev_and_test/cinema_containercontrol/container_registry.json").read_text())
ids = {s["id"] for s in reg["services"]}
print(len(reg["services"]), "services")
assert not ({"web","quick-web","quick-db","quick-pma"} & ids)
assert {"public-web","admin-suite","pos-kiosk","cinema-control","core-api"} <= ids
print("registry cleanup OK")
EOF
```
