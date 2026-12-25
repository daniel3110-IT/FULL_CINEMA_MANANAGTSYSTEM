//! Header: environment switcher, presets, bulk actions, tools menu (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::state_model::PRESET_LABELS;
use crate::theme;

impl CinemaApp {
    pub fn draw_topbar(&mut self, ctx: &egui::Context) {
        egui::TopBottomPanel::top("topbar")
            .frame(
                egui::Frame::new()
                    .fill(theme::SUBTLE_BG)
                    .inner_margin(egui::Margin::symmetric(12, 8)),
            )
            .show(ctx, |ui| {
                self.topbar_row1(ui);
                ui.add_space(6.0);
                self.topbar_row2(ui);
            });
    }

    fn topbar_row1(&mut self, ui: &mut egui::Ui) {
        ui.horizontal(|ui| {
            ui.label(
                egui::RichText::new("CINEHAUS · ContainerControl")
                    .size(21.0)
                    .strong()
                    .color(theme::TEXT_MAIN),
            );
            ui.add_space(10.0);
            // Environment switcher.
            let active = self.profiles.active.clone();
            egui::ComboBox::from_id_salt("env_switcher")
                .selected_text(active.clone())
                .width(220.0)
                .show_ui(ui, |ui| {
                    for name in self.profiles.names() {
                        if ui.selectable_label(name == active, &name).clicked() {
                            self.switch_profile(&name);
                        }
                    }
                });
            if ui.button("Settings").clicked() {
                self.open_profile_dialog();
            }
            self.connection_badge(ui);
            ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                if ui.button("Help").clicked() {
                    self.dialogs.help_open = true;
                }
                if ui.button("Info").clicked() {
                    self.dialogs.info_open = true;
                }
            });
        });
    }

    fn connection_badge(&self, ui: &mut egui::Ui) {
        if !self.snapshot.error.is_empty() {
            let short: String = self.snapshot.error.chars().take(70).collect();
            ui.colored_label(theme::OVER_RED, format!("offline — {short}"));
            return;
        }
        let total = self.registry.services.len();
        ui.colored_label(
            theme::OK_GREEN,
            format!(
                "connected · {}/{} running · {}",
                self.snapshot.running, total, self.profiles.active
            ),
        );
    }

    fn topbar_row2(&mut self, ui: &mut egui::Ui) {
        ui.horizontal(|ui| {
            // Preset segmented buttons.
            let current = self.model.current_preset(&self.registry);
            for (key, label) in PRESET_LABELS {
                let selected = key == current;
                let text = egui::RichText::new(label).color(if selected {
                    theme::WINDOW_BG
                } else {
                    theme::TEXT_MAIN
                });
                let button = egui::Button::new(text).fill(if selected {
                    theme::ACCENT
                } else {
                    theme::BTN_GLOBAL
                });
                if ui.add(button).clicked() {
                    self.apply_preset(key);
                }
            }
            ui.add_space(8.0);
            if ui
                .add_enabled(
                    !self.busy,
                    egui::Button::new(
                        egui::RichText::new("Start Stack").color(egui::Color32::WHITE),
                    )
                    .fill(theme::BTN_START),
                )
                .clicked()
            {
                self.start_stack();
            }
            if ui
                .add_enabled(!self.busy, egui::Button::new("Stop All"))
                .clicked()
            {
                self.dialogs.confirm_stop_all = true;
            }
            if ui
                .add_enabled(
                    !self.busy,
                    egui::Button::new(
                        egui::RichText::new("Restart Selected").color(egui::Color32::WHITE),
                    )
                    .fill(theme::BTN_RESTART),
                )
                .clicked()
            {
                self.restart_selected();
            }
            if ui.button("Refresh").on_hover_text("Force an immediate status poll").clicked() {
                self.request_refresh();
            }
            ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                ui.menu_button("Tools & Simulators", |ui| {
                    if ui.button("Scenarios …").clicked() {
                        self.dialogs.scenarios_open = true;
                        ui.close_menu();
                    }
                    if ui.button("Seeds …").clicked() {
                        self.dialogs.seeds_open = true;
                        ui.close_menu();
                    }
                    if ui.button("Quick Launch …").clicked() {
                        self.dialogs.quicklaunch_open = true;
                        ui.close_menu();
                    }
                    if ui.button("Connection Tests").clicked() {
                        self.run_connection_tests();
                        ui.close_menu();
                    }
                    if ui.button("IAM Sync").clicked() {
                        self.run_iam_sync();
                        ui.close_menu();
                    }
                    if ui.button("POS Simulation (Bar / Karte) …").clicked() {
                        self.dialogs.pos_open = true;
                        ui.close_menu();
                    }
                    if ui.button("LDAP-SSO-Bridge …").clicked() {
                        self.dialogs.sso_open = true;
                        ui.close_menu();
                    }
                });
            });
        });
    }
}
