//! egui UI modules: panel layout + status bar (Rev. 86).

pub mod dialogs;
pub mod dialogs_misc;
pub mod dialogs_profile;
pub mod dialogs_tools;
pub mod dialogs_windows;
pub mod terminal;
pub mod terminal_shell;
pub mod topbar;
pub mod tree;
pub mod tree_row;
pub mod tree_rows;
pub mod tree_tooltip;

use eframe::egui;

use crate::app::CinemaApp;
use crate::theme;

impl CinemaApp {
    /// Draw the whole window: status bar, terminal drawer, top bar, tree.
    pub fn draw_ui(&mut self, ctx: &egui::Context) {
        self.draw_status_bar(ctx);
        self.draw_terminal(ctx);
        self.draw_topbar(ctx);
        self.draw_tree_panel(ctx);
        self.draw_dialogs(ctx);
    }

    fn draw_status_bar(&mut self, ctx: &egui::Context) {
        egui::TopBottomPanel::bottom("status_bar")
            .exact_height(24.0)
            .frame(egui::Frame::new().fill(theme::SUBTLE_BG))
            .show(ctx, |ui| {
                ui.horizontal_centered(|ui| {
                    ui.add_space(8.0);
                    ui.colored_label(theme::TEXT_DIM, &self.status);
                    ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                        ui.add_space(8.0);
                        if !self.last_poll.is_empty() {
                            ui.colored_label(
                                theme::TEXT_DIM,
                                format!("last poll {}", self.last_poll),
                            );
                        }
                    });
                });
            });
    }

    fn draw_tree_panel(&mut self, ctx: &egui::Context) {
        egui::CentralPanel::default()
            .frame(
                egui::Frame::new()
                    .fill(theme::CARD_BG)
                    .inner_margin(egui::Margin::same(4)),
            )
            .show(ctx, |ui| {
                self.draw_tree(ui);
            });
    }
}
