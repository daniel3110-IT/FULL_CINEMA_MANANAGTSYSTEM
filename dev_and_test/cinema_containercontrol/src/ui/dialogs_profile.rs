//! Connection-profile dialog window rendering (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::profiles::KINDS;
use crate::theme;

pub fn result_color(kind: u8) -> egui::Color32 {
    match kind {
        1 => theme::OK_GREEN,
        2 => theme::OVER_RED,
        3 => theme::WARN_YELLOW,
        _ => theme::TEXT_DIM,
    }
}

impl CinemaApp {
    pub fn draw_profile_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.profiles_open;
        egui::Window::new("Connection Profiles")
            .open(&mut open)
            .default_size([560.0, 620.0])
            .show(ctx, |ui| {
                let names = self.profiles.names();
                ui.horizontal(|ui| {
                    ui.colored_label(theme::TEXT_DIM, "Profile");
                    let selected = self.dialogs.editor.selected.clone();
                    egui::ComboBox::from_id_salt("profile_select")
                        .selected_text(selected.clone())
                        .width(180.0)
                        .show_ui(ui, |ui| {
                            for name in &names {
                                if ui.selectable_label(name == &selected, name).clicked() {
                                    let chosen = name.clone();
                                    self.load_profile_into_editor(&chosen);
                                }
                            }
                        });
                    if ui.button("New").clicked() {
                        let ed = &mut self.dialogs.editor;
                        ed.name = "New Profile".into();
                        ed.kind = 0;
                        ed.host.clear();
                        ed.port.clear();
                        ed.ssh_user.clear();
                        ed.ssh_key.clear();
                        ed.docker_context.clear();
                        ed.compose_dir.clear();
                        ed.env_text.clear();
                        ed.result = "Edit the fields, then Save profile.".into();
                        ed.result_kind = 0;
                    }
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Delete").color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_STOP),
                        )
                        .clicked()
                    {
                        self.delete_selected_profile();
                    }
                });
                ui.separator();
                self.profile_form(ui);
                self.profile_actions(ui);
                ui.colored_label(
                    result_color(self.dialogs.editor.result_kind),
                    &self.dialogs.editor.result,
                );
            });
        self.dialogs.profiles_open = open;
    }

    fn profile_form(&mut self, ui: &mut egui::Ui) {
        egui::Grid::new("profile_form")
            .num_columns(2)
            .spacing([8.0, 6.0])
            .show(ui, |ui| {
                ui.label("Name");
                ui.text_edit_singleline(&mut self.dialogs.editor.name);
                ui.end_row();
                ui.label("Kind");
                let kind_label = KINDS
                    .get(self.dialogs.editor.kind)
                    .map(|(_, l)| *l)
                    .unwrap_or(KINDS[0].1);
                egui::ComboBox::from_id_salt("profile_kind")
                    .selected_text(kind_label)
                    .width(320.0)
                    .show_ui(ui, |ui| {
                        for (idx, (_, label)) in KINDS.iter().enumerate() {
                            ui.selectable_value(&mut self.dialogs.editor.kind, idx, *label);
                        }
                    });
                ui.end_row();
                ui.label("Host (SSH / TCP)");
                ui.text_edit_singleline(&mut self.dialogs.editor.host);
                ui.end_row();
                ui.label("Port (22 / 2376 — 0 = default)");
                ui.text_edit_singleline(&mut self.dialogs.editor.port);
                ui.end_row();
                ui.label("SSH user");
                ui.text_edit_singleline(&mut self.dialogs.editor.ssh_user);
                ui.end_row();
                ui.label("SSH key path");
                ui.text_edit_singleline(&mut self.dialogs.editor.ssh_key);
                ui.end_row();
                ui.label("Docker context");
                ui.text_edit_singleline(&mut self.dialogs.editor.docker_context);
                ui.end_row();
                ui.label("Remote compose dir");
                ui.text_edit_singleline(&mut self.dialogs.editor.compose_dir);
                ui.end_row();
            });
    }

    fn profile_actions(&mut self, ui: &mut egui::Ui) {
        ui.label("Env overrides (KEY=VALUE, one per line — local only)");
        ui.add(
            egui::TextEdit::multiline(&mut self.dialogs.editor.env_text)
                .desired_rows(4)
                .desired_width(f32::INFINITY),
        );
        ui.horizontal(|ui| {
            if ui
                .add(
                    egui::Button::new(
                        egui::RichText::new("Save profile").color(egui::Color32::WHITE),
                    )
                    .fill(theme::BTN_START),
                )
                .clicked()
            {
                self.save_profile_from_editor();
            }
            if ui
                .add(
                    egui::Button::new(
                        egui::RichText::new("Test connection").color(egui::Color32::WHITE),
                    )
                    .fill(theme::BTN_LOGS),
                )
                .clicked()
            {
                self.test_editor_profile();
            }
        });
    }
}
