# ADR-Rev84-03 — Premium Membership = CineClub (D3)

- **Status:** Accepted (2026-12-24)
- **Decision:** reuse the existing CineClub engine (`MitgliedAbo`, `hat_aktive_mitgliedschaft()`, `requireCineClub()`); "CineHouse Premium Membership" is UI copy only; Hall 15 gate reuses the membership check.
- **Consequence:** no duplicate membership domain logic; staff never see membership CTAs (AGENT §9.4, `bar_vip_banner()`).
