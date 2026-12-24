# Security & GDPR Compliance (DSGVO)

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Security & Hardening Auditor

## Executive Summary
Security controls cover authentication, RBAC, CSRF, output escaping, secret hygiene, headers,
API hardening and a strict Dev/Test vs. Production boundary. GDPR (DSGVO) obligations are
mapped to concrete data flows and minimisation rules.

## 1. Security Controls (implemented)
| Area | Control |
|---|---|
| Sessions | httponly + SameSite=Lax, proxy-aware Secure, 30-min idle timeout, regenerate on login/timeout |
| Passwords | argon2id; login rate-limit 5/15 min (email + IP windows) |
| RBAC | `route_guard()` before output; deny-by-default; `mgmt` short-circuit (R-1) |
| CSRF | `csrf_verify()` on every state-changing POST |
| XSS | `e()` on output; JSON rendered escaped; CSS override keys allowlisted (`--ch-*`) |
| SQL | PDO prepared statements everywhere in new code |
| API | `X-API-Token` header only (query token → 401), 300/min, lockout |
| Webhooks | HMAC-SHA256 signature (`KINO_WEBHOOK_SECRET`) |
| Secrets | `.env` only (gitignored); AES-256 for API keys (`KINO_SECRET_KEY`) |
| Audit | `AenderungsLog` on state changes (`kasse_*`, `externer_link_*`, `pos_simulator_test`, …) |
| Headers | XFO/nosniff/Referrer/Permissions; HSTS/CSP configurable |

## 2. Dev/Test vs. Production Boundary (Rev. 60C/61)
- `dev_and_test/` (credentials, simulators, tools) and `services/` are **never shipped** to
  production; production = `app/` + root Dockerfile/compose only.
- `pos_sim` flag default **OFF**; `POS_SIM_BASE_URL` empty in production; gateway falls back
  to local helpers with zero network call.
- Simulator container (`cinehaus-pos-simulator`): loopback-only, profile `sim`, non-root,
  no auth (accepted Dev/Test risk — finding O-1 in the security posture).
- Test credentials: fictional only; machine-readable `dev_and_test/credentials/credentials.json`.

## 3. GDPR / DSGVO Mapping
| Personal data | Where | Minimisation / retention |
|---|---|---|
| Account e-mail / name | `Benutzer` (`Email`, `Name`) | only needed for login/receipts; inactive accounts deactivatable |
| Booking name/e-mail | `Reservierung.Name`, `Mail` | per-booking; receipts per §14 UStG retention (10 years, tax law) |
| Login attempts (IP) | `LoginVersuch` | rate-limit window 15 min; pruning recommended |
| Chat messages | `ChatNachricht` | for AI support; moderation/deletion on request |
| Loyalty points | `TreuePunkte` | linked to user; deletion cascades |
- Data-subject rights: account deletion/deactivation path (`admin_users`), guestbook/review
  moderation, no secret PII in logs.
- No third-party trackers/CDNs; self-hosted fonts and assets.

## 4. Findings Register (external analysis, Rev. 61)
| ID | Severity | Observation | Disposition |
|---|---|---|---|
| O-1 | Info | Simulator API unauthenticated | accepted (loopback, dev only) |
| O-2 | Info | File settings in `app/cache/` | deliberate lightweight design |
| O-3 | Low | Admin simulator probe URL | mgmt-only surface |
| O-4 | Info | XSS surface in links | all output `e()` |
| O-5 | Low | `pos_sim` flag unused if URL empty | documented |

Details: [`03_SECURITY_POSTURE_REV61.md`](../09_Testing_QA_and_Operations/external_analysis_2026-12-20_rev59-61/03_SECURITY_POSTURE_REV61.md).

## Cross-References
- [Auth & RBAC](../04_Backend_and_API/02_auth_and_rbac.md) · [CI/CD gates](./02_cicd_pipeline.md)
- [Infrastructure](./01_infrastructure_and_containers.md)
