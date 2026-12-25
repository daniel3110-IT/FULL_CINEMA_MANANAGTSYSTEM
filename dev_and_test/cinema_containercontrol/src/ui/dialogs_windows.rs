//! Dialog windows: POS simulation + LDAP-SSO-Bridge (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::paths;
use crate::theme;
use crate::tools;

impl CinemaApp {
    pub fn draw_pos_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.pos_open;
        egui::Window::new("POS Simulation — Bar / Karte")
            .open(&mut open)
            .default_size([400.0, 220.0])
            .show(ctx, |ui| {
                ui.label(
                    egui::RichText::new("Simulated payment outcome")
                        .color(theme::TEXT_MAIN)
                        .strong(),
                );
                for (kind, label) in [("bar", "Bar (cash)"), ("karte", "Karte (card)")] {
                    ui.colored_label(theme::TEXT_DIM, label);
                    let current = tools::pos_read(kind);
                    ui.horizontal(|ui| {
                        for outcome in tools::pos_outcomes(kind) {
                            let selected = current == *outcome;
                            if ui.selectable_label(selected, *outcome).clicked() {
                                let ok = tools::pos_write(outcome, kind);
                                self.status = format!(
                                    "POS simulation: {kind} -> {outcome}{}",
                                    if ok { "" } else { " (write failed)" }
                                );
                            }
                        }
                    });
                }
                ui.add_space(6.0);
                ui.colored_label(
                    theme::TEXT_DIM,
                    format!("State file: {}", paths::pos_state_file().display()),
                );
            });
        self.dialogs.pos_open = open;
    }

    pub fn draw_sso_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.sso_open;
        egui::Window::new("LDAP-SSO-Bridge (integration flag: sso)")
            .open(&mut open)
            .default_size([460.0, 180.0])
            .show(ctx, |ui| {
                ui.label(
                    egui::RichText::new("LDAP-SSO-Bridge")
                        .color(theme::TEXT_MAIN)
                        .strong(),
                );
                let flag_on = tools::sso_flag_read();
                ui.horizontal(|ui| {
                    if ui.selectable_label(flag_on, "ON").clicked() {
                        let ok = tools::sso_flag_write(true);
                        self.status = format!(
                            "SSO integration ON{}",
                            if ok { "" } else { " (write failed)" }
                        );
                    }
                    if ui.selectable_label(!flag_on, "OFF").clicked() {
                        let ok = tools::sso_flag_write(false);
                        self.status = format!(
                            "SSO integration OFF{}",
                            if ok { "" } else { " (write failed)" }
                        );
                    }
                });
                ui.add_space(4.0);
                ui.colored_label(theme::TEXT_DIM, tools::sso_verify_text());
            });
        self.dialogs.sso_open = open;
    }
}
