# Runbooks & Monitoring

> **Version:** 1.0 · **Status:** Review · **Last Updated:** 2026-12-20 · **Owner:** SRE / Disaster Recovery Engineer

## Executive Summary
Operational runbooks for the CINEHAUS dev/test stack and production: start/stop, health
probes, common failures and recovery steps, backup/rollback principles, and monitoring points.

## 1. Dev/Test Stack Runbook
```bash
bash dev_and_test/docker_containers/bin/preflight.sh                 # env + integrations.json + LDIF
cd dev_and_test/docker_containers && docker compose up -d --build    # core stack
docker compose --profile sim up -d pos-simulator              # POS simulator (Rev. 61)
python3 dev_and_test/tools_dev/cinehaus_control_gui.py        # Control Center (3 groups)
```
- Demo data: `bash dev_and_test/bin/demo.sh status | import | seed | reset --yes`.
- Stop: `docker compose down` (volumes persist); `restart: "no"` — stack never auto-starts.

## 2. Health & Monitoring Points
| Probe | Command |
|---|---|
| App | `curl -fsS http://localhost:8081/ -o /dev/null` |
| POS simulator | `curl -fsS http://127.0.0.1:9090/health` |
| DB | `docker exec cinehaus-db healthcheck.sh --connect --innodb_initialized` |
| GUI self-check | `cinehaus_control_gui.py --self-check` |
| API | `GET /app/api/index.php?endpunkt=health` with `X-API-Token` |
| Audit/logs | `AenderungsLog` table · `docker compose logs <svc>` (rotated 10m×3) |

## 3. Common Incidents & Recovery
| Symptom | Cause | Fix |
|---|---|---|
| `admin_pos` shows "Terminal offline" | simulator container down / flag off | start `pos-simulator`; check `POS_SIM_BASE_URL` + `pos_sim` flag; fallback works offline |
| Karte always declined | simulator preset `declined` | `POST /api/v1/simulator/config {"preset":"auto"}` or Admin POS preset |
| Seat locked unexpectedly | stale `Sitzsperre` row | wait 5 min (TTL) or `SELECT/DELETE FROM Sitzsperre WHERE ID_Auffuehrung=…` |
| LDAP container unhealthy | half-initialised volume | `bash dev_and_test/docker_containers/bin/ldap-reset.sh --yes` |
| Login fails after LDAP change | stale generated LDIF | `ldap-render.sh` then recreate volume |
| Schema import error | manual edit | re-run `cinehausdb.sql` (idempotent); check `information_schema` guards |

## 4. Backup, Rollback & DR Principles
- Keep previous handover package (checksummed) for rollback; schema changes are additive + guarded.
- Dev DB: `demo.sh reset --yes` wipes and re-imports (dev only — PROD guard label check).
- Restore path: re-import schema, restore dump, verify `TagesKPI`/`Reservierung` counts.
- Redis/volume data is dev-only; production backup includes MariaDB dump + `app/receipts/` PDFs.

## 5. SLA Targets (proposal)
| Metric | Target |
|---|---|
| App availability (production) | 99.5 % monthly |
| POS checkout p95 latency (server) | < 500 ms (simulator adds simulated delay) |
| Incident first response | < 1 business day (single-operator cinema SaaS) |

## Cross-References
- [Infrastructure](../08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md)
- [Testing strategy](./01_testing_strategy.md) · [Open items & risks](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/05_OPEN_ITEMS_AND_RISKS.md)
