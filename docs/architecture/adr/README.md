# Architecture Decision Records — Index

> Canonical index for CINEHAUS Architecture Decision Records (ADRs).
> **Created:** 2026-12-28 (audit finding C-04 — the `docs/architecture/adr/` folder had no index).
> **Location note:** ADR files currently live in [`../../adr/`](.);
> this index mirrors the list here until the physical move.

## 1. Known ADR records

| ADR | Scope |
|---|---|
| `ADR-Rev83-02` (revised Rev. 93) | Website-Admin section RBAC — `mgmt` / mapped permission; `cinewebadmin` optional, no longer required |
| `ADR-Rev83-04c` | Bilingual everywhere (public + admin UI via `__t()`) |
| `ADR-Rev84-*` (01–08) | CineHouse expansion wave decisions — brand, gastronomy, halls 10–15, talk flag, RBAC-RAG |
| `ADR-Rev85-*` | IAM/i18n integration · `ADR-Rev85-01-containercontrol-desktop-capability.md` · `ADR-Rev85-decisions.md` |
| `ADR-Rev86-01-*` | ContainerControl rewritten as native Rust desktop GUI (eframe/egui + tokio) |

> List may be incomplete — check [`../../adr/`](.) directly for the full set.

## 2. ADR conventions (template: `AI_PROJECT_TEMPLATES/adr/000-template.md`)

- One decision per ADR; file name `ADR-Rev<N>-<seq>-<topic>.md`.
- Status line at the top: proposed / accepted / superseded.
- Superseded ADRs stay in place and are marked — never deleted.
- Every ADR is linked from this index.

## 3. Creating a new ADR

1. Copy the template from `AI_PROJECT_TEMPLATES/adr/000-template.md` (or the repo-local `templates/`).
2. Name it `ADR-Rev<N>-<seq>-<topic>.md` in `docs/architecture/adr/`.
3. Add a row to §1 of this index.
4. Link the ADR from the related wave register in `project/topics/00_OPEN_TOPICS/`.

## 4. Related governance

| Doc | Path |
|---|---|
| Language & RBAC governance | [`../guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md`](../guidelines/LANGUAGE_AND_RBAC_GOVERNANCE.md) |
| High-level architecture | [`../high-level-architecture.md`](../high-level-architecture.md) |
| Wave registers (decision context) | [`../../project/topics/00_OPEN_TOPICS/`](../../project/topics/00_OPEN_TOPICS) |
