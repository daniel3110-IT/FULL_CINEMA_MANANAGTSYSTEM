# ADR-Rev85-01 — Declare `desktop_client: [customtkinter]` capability

- **Date:** 2026-12-24 · **Status:** Accepted · **Wave:** Rev. 85 (Cinema ContainerControl standalone)
- **Context:** `PROJECT_PROFILE.yaml` declared `capabilities.desktop_client: []`, while the
  Dev/Test workstation tooling already uses `customtkinter` (AGENT.md §6.6 permits it
  explicitly: "Python stdlib + `customtkinter`"). AGENTS.md §2f binds roles/blueprints to
  declared capabilities, so the desktop-client persona/blueprint could not be activated
  for the Rev. 85 refactor of the Control Center GUI.
- **Decision:** Set `capabilities.desktop_client: [customtkinter]`. No new dependency is
  added (python3-tk + customtkinter were already in use); the declaration is an alignment
  of the profile with the existing repository rule.
- **Consequences:** The desktop-client blueprint (`blueprints/desktop/standalone-app-architecture.md`)
  and persona (`roles/engineering/desktop-client-architect.md`) are activated for Dev/Test
  GUI work only. Dev/Test boundary unchanged (AGENTS.md §2e); no production reach.
- **Scope:** Dev/Test desktop administration tooling under `dev_and_test/` only.
