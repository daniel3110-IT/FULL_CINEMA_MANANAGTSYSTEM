# User Personas and Roles

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Discovery & Domain Analyst

## Executive Summary
CINEHAUS combines a three-level role hierarchy (`kunde ⊂ mitarbeiter ⊂ mgmt`) with an 8-role
RBAC layer (`PersonalRolle` / `RolleRecht` / `MitarbeiterRolle`) and LDAP group mapping.
This document defines the personas and the exact roles used across the app.

## 1. Personas
| Persona | Goal | Entry point |
|---|---|---|
| **End customer (`kunde`)** | book seats, buy vouchers/snacks, manage account | public site `index.php?seite=…` |
| **Box office staff (Kasse)** | fast walk-in sales at the counter | standalone `?seite=admin_pos` |
| **Projectionist** | verify screenings, scan tickets | `admin_scan`, `admin_schedule` |
| **Cinema manager** | program, price, staff, statistics | Management-Interface |
| **Platform admin (`mgmt`)** | users, system, integrations, tenants | Admin-Interface |

## 2. Role Hierarchy (Rev. 30)
`kunde (0) < mitarbeiter (1) < mgmt (2)` — higher roles satisfy lower guards (`hat_rolle()`).
`mgmt` short-circuits all permission checks (rule R-1 in `hat_recht()`).

## 3. The 8 PersonalRolle Keys (Rev. 39)
| ID | Schluessel | Typical assignment |
|---|---|---|
| 1 | `theater_management` | cinema management |
| 2 | `program_planning` | programming |
| 3 | **`box_office`** | **Kasse — holds `pos.use` (Rev. 60A)** |
| 4 | `admission` | door control |
| 5 | `concessions_bar` | bar/concessions |
| 6 | `projectionists` | projection |
| 7 | `marketing_events` | marketing |
| 8 | `accounting` | accounting |

Each role carries permissions via `RolleRecht(ID_Rolle, Recht)`; a user's rights are the union
(`rechte_laden()`). LDAP login syncs these via `MitarbeiterRolle` (`Quelle='ldap'`).

## 4. Permission seeds (Rev. 59–61)
| Permission | Seeded to | Route gate |
|---|---|---|
| `pos.use` | role 3 (`box_office`) | `admin_pos`, `admin_pos_bon` |
| `pos.manage` | mgmt (short-circuit) | `admin_pos_config` |
| `links.use` | all PersonalRolle rows | `admin_saas_links` |
| `links.manage` | mgmt (short-circuit) | `admin_external_links` |

## 5. Mapping Persona → RBAC
```mermaid
flowchart LR
    K[(Personas)] --> G[LDAP group / PersonalRolle]
    G --> R[RolleRecht permissions]
    R --> P[route_guard seiten_recht_map]
    P --> A[admin_* page]
```

## 6. Edge cases
- LDAP off → local accounts (`AuthQuelle='lokal'`) still log in; role lookup via `MitarbeiterRolle`.
- LDAP-provisioned accounts have `PassHash='!ldap'` — no local fallback (by design).
- Break-glass: `admin@cinehaus.local` keeps a local argon2id hash.

## Cross-References
- [Auth & RBAC](../04_Backend_and_API/02_auth_and_rbac.md)
- [SaaS business model](./02_saas_business_model.md) · [Vision](./01_project_vision.md)
