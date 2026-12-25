//! Dialog windows: Info, Help, Stop-All confirmation (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::paths;
use crate::theme;

impl CinemaApp {
    pub fn draw_info_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.info_open;
        egui::Window::new("Info")
            .open(&mut open)
            .default_size([520.0, 260.0])
            .show(ctx, |ui| {
                ui.label(
                    egui::RichText::new(format!("{} {}", paths::APP_NAME, paths::APP_VERSION))
                        .color(theme::TEXT_MAIN)
                        .strong(),
                );
                ui.colored_label(
                    theme::TEXT_DIM,
                    "Standalone Dev/Test container administration GUI (native Rust/egui).",
                );
                ui.separator();
                ui.label(format!("Services : {}", self.registry.services.len()));
                ui.label(format!(
                    "Groups   : {}",
                    self.registry
                        .groups
                        .iter()
                        .map(|g| format!("{}={}", g.id, self.registry.services_in_group(&g.id).len()))
                        .collect::<Vec<_>>()
                        .join(", ")
                ));
                ui.label(format!("Compose  : {}", paths::compose_dir().display()));
                ui.label(format!("Registry : {}", paths::registry_file().display()));
                ui.label(format!("Config   : {}", paths::config_dir().display()));
                ui.colored_label(
                    theme::TEXT_DIM,
                    "Dev/Test only — never point a profile at a production host.",
                );
            });
        self.dialogs.info_open = open;
    }

    pub fn draw_help_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.help_open;
        egui::Window::new("Help")
            .open(&mut open)
            .default_size([560.0, 380.0])
            .show(ctx, |ui| {
                for line in [
                    "Top bar: environment switcher, presets (Full / Core Only / Custom),",
                    "Start Stack, Stop All, Restart Selected, Refresh and the Tools menu.",
                    "",
                    "Tree: toggle the switch of each service (applies on the next Start",
                    "Stack), start/stop/restart single containers or whole groups, open",
                    "endpoints, add containers to the Logs drawer; hover a row for details.",
                    "",
                    "Logs drawer: pick a container, add sources, choose tail 100/200/500/All,",
                    "Stream (docker compose logs -f), Load, search, level filter, Copy, Save.",
                    "",
                    "Shell tab: docker exec -it <container> bash|sh — local profile only.",
                    "",
                    "Settings: manage connection profiles (local, docker context, SSH exec,",
                    "TCP+TLS) — paths only, never passwords.",
                    "",
                    "CLI: --self-check, --set-pos-bar, --set-pos-karte, --sync-registry,",
                    "--list-profiles, --allow-root (debug).",
                ] {
                    ui.colored_label(theme::TEXT_MAIN, line);
                }
            });
        self.dialogs.help_open = open;
    }

    pub fn draw_confirm_stop_window(&mut self, ctx: &egui::Context) {
        if !self.dialogs.confirm_stop_all {
            return;
        }
        egui::Window::new("Stop all")
            .collapsible(false)
            .resizable(false)
            .anchor(egui::Align2::CENTER_CENTER, [0.0, 0.0])
            .show(ctx, |ui| {
                ui.label(
                    "Remove every dev container (all profiles) and stop the simulators?\nNamed volumes (DB/LDAP/Nextcloud) are kept.",
                );
                ui.horizontal(|ui| {
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Yes, stop all").color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_STOP),
                        )
                        .clicked()
                    {
                        self.dialogs.confirm_stop_all = false;
                        self.stop_all();
                    }
                    if ui.button("Cancel").clicked() {
                        self.dialogs.confirm_stop_all = false;
                    }
                });
            });
    }
}
