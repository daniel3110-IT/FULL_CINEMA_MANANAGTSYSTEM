# Health-Fail Incident Runbook (Rev. 123 — F-194)

> Dev/Test only. Production incidents follow the prod handover protocol (§2e).
> Trigger: a container switches to `unhealthy` in `docker compose ps` or a
> bundle `/health` probe returns non-200 (see `dev_and_test/simulations/telemetry_dashboard.py --probe`).

## 1. Triage table

| Symptom | Likely cause | Runbook hint |
|---|---|---|
| `sim-bundle-*` unhealthy | Bundle not started or port mismatch | `bash dev_and_test/simulations/simctl.sh fleet up <group>` · check `SIM_HEALTH_PORT` in `docker-compose.sim-bundles.yml` |
| `sim-bundle-mail` unhealthy | `/health` alias missing (pre-Rev-123: only `/api/health`) | server.py serves `/health` since Rev. 123 (F-167) — rebuild the mail image |
| `sim-bundle-payment` unhealthy | POS simulator preset blocked (reject/timeout) is fine — probe uses `/health` 200 | `python3 dev_and_test/cinema_containercontrol_py/main.py --set-payment-preset ok` |
| `sim-bundle-transit` unhealthy | State server idle | `curl http://127.0.0.1:9034/health` — restart the bundle |
| `db` unhealthy | First-boot import still running (up to 60 s) | wait; then `bash dev_and_test/docker_containers/bin/db-ensure-schema.sh` |
| `ldap` unhealthy | LDIF bootstrap missing | `bash dev_and_test/docker_containers/bin/ldap-render.sh` then restart `ldap` |
| `authentik-*` unhealthy | Empty secrets in `.env` (see preflight warnings) | run `bash dev_and_test/docker_containers/bin/preflight.sh` and fix the reported keys |
| `nextcloud*` unhealthy | DB startup slower than health window | inspect `docker logs cinemagsys-nextcloud`; preflight `compose config -q` first |

## 2. Standard procedure

1. `bash dev_and_test/docker_containers/bin/preflight.sh` — env, ports, container inventory.
2. `(cd dev_and_test/docker_containers && docker compose ps)` — read-only status.
3. `python3 dev_and_test/simulations/telemetry_dashboard.py --probe` — bundle `/health` matrix.
4. Restart only the failing service: `docker compose restart <service>` or
   `bash dev_and_test/simulations/simctl.sh fleet up <group>`.
5. If the failure persists after 3 attempts: stop (AGENTS.md §2d circuit
   breaker), capture logs, open `workflows/04-debugging-postmortem.md`.

## 3. Escalation

- Dev/Test-only gate: no production credentials or hosts (AGENTS.md §2e).
- Log the incident in `docs/project/topics/00_OPEN_TOPICS/` wave register.
- Permanent fix goes through the vertical-slice protocol
  (`workflows/05-vertical-slice-protocol.md`).
