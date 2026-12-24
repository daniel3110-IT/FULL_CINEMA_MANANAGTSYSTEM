# Project Vision — CINEHAUS Cinema SaaS Platform

> **Version:** 1.0 · **Status:** Approved · **Last Updated:** 2026-12-20 · **Owner:** Product & Delivery Lead (PLAN: `qwen/qwen3.6-plus`)

## Executive Summary
AI_CINEHAUS_Cinemasystem is a self-contained cinema management platform that evolves the
classic CINEHAUS website (film program, seat booking, accounts) into a multi-tenant SaaS
product for cinema operators in the DACH market. The platform targets zero-dependency
operations: PHP 8.5 + MariaDB 11.4 + Apache 2.4, no Composer, no bundler, no CDN.

## 1. Product Vision
- **One system, every counter:** the same seat map (`Saalplan`) and booking truth serves the
  public web flow and the standalone front-desk **Kassensystem** — no double bookings, ever.
- **Operator-first:** every workflow (programming, pricing, staff shifts, loyalty, statistics)
  is reachable from a two-interface admin model: **Management-Interface** (operations) and
  **Admin-Interface** (users, system, integrations).
- **SaaS-ready core:** tenant isolation via `Mandant`, per-tenant CSS overrides, and a
  feature-flag matrix that keeps the core runnable with zero integrations.
- **Measured truth:** every claim in docs is tied to code/revision identifiers; gates are
  recorded as PASS or `UNVERIFIED` — never invented.

## 2. Guiding Principles
1. Server-side truth — prices, seat availability and payment state are computed in PHP.
2. Core-first — LDAP, Nextcloud, simulators, LLM: all optional via `integration_enabled()`.
3. Idempotent schema — one SQL file (`app/sql/cinehausdb.sql`), guarded ALTERs, seed guards.
4. Design tokens only — no hex outside `app/assets/css/tokens.css`.
5. No AI in Production — production stays AI-free; Dev/Test tooling lives in `dev_and_test/`.

## 3. Target Market (DACH)
- Small to mid-size cinemas (1–5 screens) with box office + concession sales.
- Legal context: German fiscal/consumer rules (e.g. §14 UStG invoices, **FSK** ratings,
  **DSGVO** data handling) are design inputs, not afterthoughts.

## 4. Out of Scope (current cycle)
- Fiscal TSE certification, real card-terminal (ZVT-OPI) drivers, KDM/DCP playback integration.
- Third-party ticketing marketplaces (integration happens through REST v1 + webhooks only).

## Cross-References
- [SaaS business model](./02_saas_business_model.md)
- [Personas and roles](./03_user_personas_and_roles.md)
- [Roadmap and milestones](./04_roadmap_and_milestones.md)
- [High-level architecture](../02_Architecture_and_SystemDesign/01_high_level_architecture.md)
