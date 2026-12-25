//! Collapsible bottom drawer: multi-container logs + shell tab (Rev. 86).

use eframe::egui;

use crate::app::{CinemaApp, Tab};
use crate::logs::{LEVEL_CHOICES, TAIL_CHOICES};
use crate::theme;

impl CinemaApp {
    pub fn draw_terminal(&mut self, ctx: &egui::Context) {
        if !self.terminal_visible {
            return;
        }
        egui::TopBottomPanel::bottom("terminal_drawer")
            .resizable(true)
            .default_height(320.0)
            .frame(
                egui::Frame::new()
                    .fill(theme::CARD_BG)
                    .inner_margin(egui::Margin::symmetric(10, 6)),
            )
            .show(ctx, |ui| {
                ui.horizontal(|ui| {
                    if ui
                        .selectable_label(self.tab == Tab::Logs, "Logs")
                        .clicked()
                    {
                        self.tab = Tab::Logs;
                    }
                    if ui
                        .selectable_label(self.tab == Tab::Shell, "Shell")
                        .clicked()
                    {
                        self.tab = Tab::Shell;
                    }
                    ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                        if ui.button("Hide").clicked() {
                            self.terminal_visible = false;
                        }
                    });
                });
                ui.separator();
                match self.tab {
                    Tab::Logs => self.draw_logs_tab(ui),
                    Tab::Shell => self.draw_shell_tab(ui, ctx),
                }
            });
    }

    fn draw_logs_tab(&mut self, ui: &mut egui::Ui) {
        let ids: Vec<String> = self.registry.ordered().iter().map(|s| s.id.clone()).collect();
        ui.horizontal(|ui| {
            ui.label(egui::RichText::new("Logs").color(theme::TEXT_MAIN).strong());
            egui::ComboBox::from_id_salt("log_pick")
                .selected_text(self.pick.clone())
                .width(170.0)
                .show_ui(ui, |ui| {
                    for id in &ids {
                        ui.selectable_value(&mut self.pick, id.clone(), id);
                    }
                });
            if ui.button("+ Add").clicked() {
                let sid = self.pick.clone();
                self.add_source(&sid);
            }
            ui.colored_label(theme::TEXT_DIM, "tail");
            egui::ComboBox::from_id_salt("log_tail")
                .selected_text(self.tail.clone())
                .width(60.0)
                .show_ui(ui, |ui| {
                    for choice in TAIL_CHOICES {
                        ui.selectable_value(&mut self.tail, choice.to_string(), choice);
                    }
                });
            let stream_text = if self.streaming { "Stop stream" } else { "Stream" };
            let stream_fill = if self.streaming {
                theme::BTN_STOP
            } else {
                theme::BTN_LOGS
            };
            if ui
                .add(
                    egui::Button::new(egui::RichText::new(stream_text).color(egui::Color32::WHITE))
                        .fill(stream_fill),
                )
                .clicked()
            {
                self.toggle_stream(ui.ctx());
            }
            if ui.button("Load").clicked() {
                self.load_logs();
            }
            if ui.button("Copy").clicked() {
                let ctx = ui.ctx().clone();
                self.copy_log(&ctx);
            }
            if ui.button("Save").clicked() {
                self.save_log();
            }
            if ui.button("Clear").clicked() {
                self.clear_log();
            }
        });

        ui.horizontal(|ui| {
            ui.colored_label(theme::TEXT_DIM, "Search");
            let edit = egui::TextEdit::singleline(&mut self.search)
                .desired_width(210.0)
                .hint_text("filter text");
            ui.add(edit);
            ui.colored_label(theme::TEXT_DIM, "Level");
            egui::ComboBox::from_id_salt("log_level")
                .selected_text(self.level.clone())
                .width(80.0)
                .show_ui(ui, |ui| {
                    for choice in LEVEL_CHOICES {
                        ui.selectable_value(&mut self.level, choice.to_string(), choice);
                    }
                });
            self.ensure_filter_cache();
            let filter_active = !self.search.trim().is_empty() || self.level != "All";
            if filter_active {
                ui.colored_label(
                    theme::TEXT_DIM,
                    format!("{}/{} lines match", self.filtered.len(), self.raw_lines.len()),
                );
            }
        });

        if !self.selected.is_empty() {
            ui.horizontal(|ui| {
                let selected = self.selected.clone();
                for sid in selected {
                    if ui.button(format!("{sid}  x")).clicked() {
                        self.remove_source(&sid);
                    }
                }
            });
        }

        // Virtualised monospace log view (only visible rows are rendered).
        let lines = self.visible_lines();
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
                            ui.add(
                                egui::Label::new(
                                    egui::RichText::new(&lines[i])
                                        .monospace()
                                        .color(theme::TERM_FG),
                                )
                                .truncate(),
                            );
                        }
                    });
            });
    }
}
