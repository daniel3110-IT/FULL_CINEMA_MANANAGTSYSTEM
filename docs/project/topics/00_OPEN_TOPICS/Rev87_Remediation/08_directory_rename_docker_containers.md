# 08 · Directory Rename `docker_dev` → `docker_containers` (Repo-wide)

Status: **done** (Rev. 87) · Date: 2026-12-24 · Scope: Dev/Test repo (docs, code, config)

## What changed

The compose project directory was renamed:

```
dev_and_test/docker_dev  →  dev_and_test/docker_containers
```

Every reference was swept repo-wide:

- **186 text files** patched `docker_dev` → `docker_containers`
  (PHP, Rust, Python, shell scripts, YAML/compose, JSON, `.gitignore`,
  `.env.example`, all `.md` docs incl. the archive).
- **8 `.md` files** patched uppercase `DOCKER_DEV` → `DOCKER_CONTAINERS`.
- **2 files renamed** (name contained `DOCKER_DEV`):
  - `docs/project/topics/09_Testing_QA_and_Operations/archive/2026-12_system-blueprints-rev42/01_FIX_DOCKER_CONTAINERS_STACK_EXECUTION.md`
  - `docs/archive/flach/INSTALLATION_DOCKER_CONTAINERS.md`
- **0 leftover** `docker_dev` references (verified with grep).
- Key spots: `dev_and_test/cinema_containercontrol/src/paths.rs`
  (`dev_and_test().join("docker_containers")`), `.gitignore`
  (`dev_and_test/docker_containers/.env*`), `bin/stack.sh`, `bin/preflight.sh`,
  `bin/ldap-render.sh`, `AGENT.md` commands block.

## ⚠️ Host step after the rename (one-time)

Existing containers still carry the **old absolute bind-mount paths** — recreate
the stack once from the new directory:

```bash
bash dev_and_test/docker_containers/bin/stack.sh start
# or: cd dev_and_test/docker_containers && docker compose --profile sso up -d --build
```

From now on all commands live under the new path:

```bash
bash dev_and_test/docker_containers/bin/stack.sh start|stop|clean|status
```

## Verification (executed)

| Gate | Result |
|---|---|
| `grep -rI docker_dev` repo-wide | 0 hits |
| `php -l` changed PHP files (host PHP 8.5.4) | no syntax errors |
| `bash -n` all changed `.sh` (stack.sh, preflight.sh, ldap-render.sh, …) | OK |
| `docker compose --env-file .env --profile sso config -q` from new dir | OK |
| `cargo check` / `cargo test` (36/36) / `cargo build --release` | OK |
