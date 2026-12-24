# Open Items & Risks — Rev. 59–61 (external analysis)

## 1. Open verification tasks (blocking sign-off)

| # | Task | Why open |
|---|---|---|
| V-1 | Run `dev_and_test/tests/verify_rev59_61.sh` (all gates) | host shell hung all sessions |
| V-2 | S2 smoke: `kasse` → `admin_pos` 200; seat hold; bar/karte checkout end-to-end | needs runtime |
| V-3 | S3 gating matrix (`admin`/`dkrause`/`lbergmann`/`kunde`) | needs runtime |
| V-4 | S5 container `compose --profile sim up` + curl health/card/cash | needs Docker |
| V-5 | GUI `--self-check` + `--set-pos-bar reject` round-trip | needs runtime |

## 2. Non-blocking follow-ups (documented)

| # | Item | Note |
|---|---|---|
| F-1 | Trim legacy body of root `test_credentials.md` | pointer banner in place; historical body (~510 lines) retained; removal needs exact block replacements (safer with working shell) |
| F-2 | T1.6 real page-count source for receipt preview | optional `Seiten` column (defaults to 1) |
| F-3 | `stack_registry.json` `group` field | already added for 9 services + GUI reads it (`service_group(sid, service)`) — done |
| F-4 | `admin_pos_config` simulator URL probe is mgmt-only | accepted (finding O-3 in security posture) |
| F-5 | Fiscal/TSE certification | explicitly out of scope; documented limitation |
| F-6 | Real card terminal (ZVT-OPI) | simulator only; production uses existing payment abstraction |
| F-7 | File-based settings (`pos_config.json`, `beleg_layout.json`, `pos_terminal_state.json`) | deliberate lightweight design (not DB) |
| F-8 | `dev_and_test/` + `services/` excluded from production handover | rule documented in `GUIDE_Production.md` + `credentials/00_README.md` |

## 3. Risks in the current code (read-back assessment)

| Risk | Probability | Impact | Mitigation |
|---|---|---|---|
| Gate failures surface on first real run (lint/audit findings) | Medium | Low–Med | `verify_rev59_61.sh` isolates; fixes are local |
| Container image build issue (`python:3.12-alpine`, wget present) | Low | Low | BusyBox `wget` is included in alpine base; healthcheck relies on it |
| `Service(**entry)` with unknown registry keys | Low | High | `Service.group` added; registry validated by read-back |
| PHP parse error in new includes | Low | High | Careful read-back; `php_lint_fallback.py` will decide |
| Simulator API reachable beyond loopback | Low | Med | Compose binds `127.0.0.1:9090` only; Dev/Test profile |
| `pos_sim` flag forgotten ON in production | Low | Med | Flag default OFF; `POS_SIM_BASE_URL` empty by default; no container in prod |

## 4. Explicit non-goals (out of scope)

- SASS/build tooling, Composer, CDN, new JS/Python/Docker dependencies.
- Multi-tenant changes, AI forecasting, loyalty changes.
- Public booking-flow behaviour changes (`controllers/seats.php` only gained the stats-cache invalidation).
- Production AI (production remains AI-free).
