# Tech Stack & Architecture Decision Records (ADR)

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Lead Software Architect

## Executive Summary
The stack is deliberately minimal and dependency-free: PHP 8.5 (`declare(strict_types=1)`),
MariaDB 11.4 (PDO), Apache 2.4 `mod_php`, vanilla ES-module JavaScript and a pure-CSS token
design system. Tooling (Docker dev stack, Control GUI, tests, simulators) is isolated in
`dev_and_test/` and `services/`.

## 1. Stack Matrix
| Layer | Choice | Notes |
|---|---|---|
| Language | PHP 8.5, `declare(strict_types=1)` | no Composer, no framework |
| Database | MariaDB 11.4 | DB `cinemagsys`; native PDO (`app/db.php`) |
| Web server | Apache 2.4 + `mod_php` | `app/.htaccess` static cache policy |
| Routing | front controller + backed enum `Seite` | `route_guard()` fail-closed |
| Frontend | CSS tokens (`tokens.css`), `ch-*` components | no CDN, self-hosted fonts |
| JS | ES modules (`seats.js`, `cinehaus.js`, `chat.js`) | no bundler |
| Docs | Markdown + Mermaid | this 9-folder hub |
| Dev/Test | Docker Compose (`dev_and_test/docker_containers`), stdlib Python tools | no AI containers |
| POS simulator | `services/pos_payment_simulator/` (Python 3.12 stdlib) | profile `sim`, :9090 |

## 2. ADR Index
| ADR | Decision | Rationale |
|---|---|---|
| ADR-001 | No external frameworks/dependencies | attack surface, hosting simplicity, long-term maintainability |
| ADR-002 | Server-side truth for prices/availability/payment | prevents tampering; consistent web ↔ POS |
| ADR-003 | Pessimistic seat holds (`Sitzsperre`, 5-min TTL) | removes double-booking race |
| ADR-004 | Integration flags (JSON → ENV → OFF) | core-first: app boots without LDAP/Nextcloud/LLM |
| ADR-005 | Single idempotent SQL file | reproducible schema + seeds (`cinehausdb.sql`) |
| ADR-006 | File-based query/fragment cache (`query_cache.php`) | no Redis dependency for core |
| ADR-007 | POS simulator as separate container (Rev. 61) | clean HTTP contract; file simulator kept as offline fallback |
| ADR-008 | Design tokens only | theming via `[data-theme]` and `--ch-*` tokens in `tokens.css` (no per-tenant overrides, Rev. 57) |

## 3. Consequences & Constraints
- No framework helpers: routing, CSRF, escaping (`e()`), translations (`__t()`) are in-house.
- Host gates: `php -l` if CLI present, else `php_lint_fallback.py kino`; code style via
  `code_audit.py` (`.editorconfig`, `phpcs.xml.dist`, `ruff.toml` shipped).
- Dev stack has **no CPU/RAM limits** (Rev. 47); registry RAM values are planning estimates.

## Cross-References
- [High-level architecture](01_high_level_architecture.md) · [Integration architecture](04_integration_architecture.md)
- [Infrastructure & containers](../08_DevOps_Security_and_Deployment/01_infrastructure_and_containers.md)
- [Design system](../05_Frontend_and_UI_UX/03_design_system_and_theming.md)
