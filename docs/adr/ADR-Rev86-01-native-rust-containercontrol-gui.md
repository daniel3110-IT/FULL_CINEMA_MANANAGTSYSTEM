# ADR-Rev86-01 — Extend `desktop_client` with a native Rust GUI (`eframe`/`egui` + `tokio`)

- **Date:** 2026-12-24 · **Status:** Accepted · **Wave:** Rev. 86 (Cinema ContainerControl → Rust)
- **Context:** The Rev. 85 Cinema ContainerControl GUI (`customtkinter`) suffered from slow
  startup and UI lag. The task mandated a native, hardware-accelerated Rust desktop GUI
  (`eframe`/`egui`, `iced` or `slint`) with non-blocking async execution (`tokio`).
  `PROJECT_PROFILE.yaml` declared `capabilities.desktop_client: [customtkinter]` only
  (ADR-Rev85-01), so the Rust desktop capability had to be declared before activation
  (AGENTS.md §2f).
- **Decision:** Set `capabilities.desktop_client: [customtkinter, rust-egui]` and rewrite
  `dev_and_test/cinema_containercontrol` with **eframe/egui 0.31 + tokio 1** (pinned in
  `Cargo.toml`); the Python/CustomTkinter package is archived under
  `dev_and_test/cinema_containercontrol/legacy_python/` (deleted in Rev. 87).
- **Toolkit rationale:** eframe/egui was selected over iced and slint (comparison in
  `docs/01_project_topics/00_OPEN_TOPICS/Rev86_ContainerControl_Rust/01_analysis_and_plan.md` §3):
  direct widget mapping from the CustomTkinter layout, immediate-mode GPU rendering
  (60+ FPS), instant startup, simplest tokio integration (`ctx.request_repaint()` + one
  event channel), mature ecosystem.
- **Consequences:** The desktop-client blueprint/persona stays active for Dev/Test GUI work
  only. New dependencies: only Dev/Test tooling crates (eframe, tokio, serde, regex, chrono,
  libc) — no `app/` dependency, no framework in the PHP monolith (AGENT.md §6.6 unchanged
  for app code). Build gate moves to `cargo check` · `cargo clippy` · `cargo test`
  (plus the legacy Python suite for the archived modules). Dev/Test boundary unchanged
  (AGENTS.md §2e); no production reach.
- **Scope:** Dev/Test desktop administration tooling under `dev_and_test/` only.
