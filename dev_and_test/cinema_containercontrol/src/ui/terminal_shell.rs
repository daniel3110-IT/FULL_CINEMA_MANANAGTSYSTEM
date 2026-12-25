//! Shell tab: container picker, pty attach, output view + input line (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::theme;

impl CinemaApp {
    pub fn draw_shell_tab(&mut self, ui: &mut egui::Ui, _ctx: &egui::Context) {
        let ids: Vec<String> = self.registry.ordered().iter().map(|s| s.id.clone()).collect();
        let shell_active = self.shell.as_ref().map(|s| s.active()).unwrap_or(false);
        ui.horizontal(|ui| {
            ui.colored_label(theme::TEXT_DIM, "Container");
            egui::ComboBox::from_id_salt("shell_pick")
                .selected_text(self.shell_pick.clone())
                .width(170.0)
                .show_ui(ui, |ui| {
                    for id in &ids {
                        ui.selectable_value(&mut self.shell_pick, id.clone(), id);
                    }
                });
            let btn_text = if shell_active {
                "Close shell"
            } else {
                "Open shell"
            };
            let btn_fill = if shell_active {
                theme::BTN_STOP
            } else {
                theme::BTN_LOGS
            };
            if ui
                .add(
                    egui::Button::new(egui::RichText::new(btn_text).color(egui::Color32::WHITE))
                        .fill(btn_fill),
                )
                .clicked()
            {
                let ctx = ui.ctx().clone();
                self.toggle_shell(&ctx);
            }
            ui.colored_label(
                theme::TEXT_DIM,
                "docker exec -it <container> bash|sh · local profile only",
            );
        });

        let lines: Vec<String> = self.shell_lines.iter().cloned().collect();
        let row_height = 19.5;
        egui::Frame::new()
            .fill(theme::TERM_BG)
            .corner_radius(6)
            .inner_margin(egui::Margin::same(6))
            .show(ui, |ui| {
                egui::ScrollArea::vertical()
                    .auto_shrink([false; 2])
                    .stick_to_bottom(true)
                    .show_rows(ui, row_height, lines.len(), |ui, range| {
                        for i in range {
                            ui.add(egui::Label::new(
                                egui::RichText::new(&lines[i])
                                    .monospace()
                                    .color(theme::TERM_FG),
                            ));
                        }
                    });
            });

        ui.horizontal(|ui| {
            let input = egui::TextEdit::singleline(&mut self.shell_input)
                .desired_width(ui.available_width() - 90.0)
                .font(egui::TextStyle::Monospace)
                .hint_text("type a command and press Enter");
            let response = ui.add(input);
            let enter = response.lost_focus() && ui.input(|i| i.key_pressed(egui::Key::Enter));
            let send = ui.button("Send").clicked();
            if (enter || send) && !self.shell_input.is_empty() {
                let text = self.shell_input.clone();
                self.shell_input.clear();
                self.send_shell(&text);
            }
        });
    }
}
