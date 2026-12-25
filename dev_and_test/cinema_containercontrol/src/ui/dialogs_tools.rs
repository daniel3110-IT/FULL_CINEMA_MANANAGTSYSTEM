//! Tool windows: Scenarios, Seeds, Quick Launch (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::scenarios;
use crate::theme;
use crate::tools;

impl CinemaApp {
    pub fn draw_scenarios_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.scenarios_open;
        egui::Window::new("Scenarios — chaos / simulator triggers")
            .open(&mut open)
            .default_size([480.0, 520.0])
            .show(ctx, |ui| {
                ui.horizontal(|ui| {
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Reset (clear chaos state)")
                                    .color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_STOP),
                        )
                        .clicked()
                    {
                        self.chaos_reset();
                    }
                });
                ui.separator();
                egui::ScrollArea::vertical().auto_shrink([false; 2]).show(ui, |ui| {
                    for (group, items) in scenarios::scenario_groups() {
                        ui.label(
                            egui::RichText::new(group).color(theme::ACCENT).strong(),
                        );
                        for scenario in items {
                            if ui.button(scenario.name).clicked() {
                                self.fire_scenario(scenario.clone());
                            }
                        }
                        ui.add_space(4.0);
                    }
                });
                ui.colored_label(
                    theme::TEXT_DIM,
                    "Triggers POST JSON events to the simulator fleet (ports 9000-9033).",
                );
            });
        self.dialogs.scenarios_open = open;
    }

    pub fn draw_seeds_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.seeds_open;
        egui::Window::new("Seeds — massive seed runner")
            .open(&mut open)
            .default_size([480.0, 340.0])
            .show(ctx, |ui| {
                ui.label(
                    egui::RichText::new("Target accounts")
                        .color(theme::ACCENT)
                        .strong(),
                );
                ui.horizontal(|ui| {
                    for (idx, target) in tools::SEED_TARGETS.iter().enumerate() {
                        let selected = self.dialogs.seed_target == idx;
                        if ui.selectable_label(selected, target.to_string()).clicked() {
                            self.dialogs.seed_target = idx;
                        }
                    }
                });
                ui.add_space(6.0);
                ui.label(egui::RichText::new("Modules").color(theme::ACCENT).strong());
                ui.horizontal(|ui| {
                    for (idx, name) in tools::SEED_MODULES.iter().enumerate() {
                        ui.checkbox(&mut self.dialogs.seed_modules[idx], *name);
                    }
                });
                ui.add_space(8.0);
                ui.horizontal(|ui| {
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Run seed").color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_START),
                        )
                        .clicked()
                    {
                        self.launch_seed("run");
                    }
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Dry run").color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_LOGS),
                        )
                        .clicked()
                    {
                        self.launch_seed("dry-run");
                    }
                    if ui
                        .add(
                            egui::Button::new(
                                egui::RichText::new("Reset seed data").color(egui::Color32::WHITE),
                            )
                            .fill(theme::BTN_STOP),
                        )
                        .clicked()
                    {
                        self.launch_seed("reset");
                    }
                });
                ui.colored_label(
                    theme::TEXT_DIM,
                    "Runs docker exec cinemagsys-admin-suite php cli/seed_massive.php — output goes to the Logs panel.",
                );
            });
        self.dialogs.seeds_open = open;
    }

    pub fn draw_quicklaunch_window(&mut self, ctx: &egui::Context) {
        let mut open = self.dialogs.quicklaunch_open;
        let targets = scenarios::all_targets(&self.registry);
        egui::Window::new("Quick Launch")
            .open(&mut open)
            .default_size([460.0, 560.0])
            .show(ctx, |ui| {
                egui::ScrollArea::vertical().auto_shrink([false; 2]).show(ui, |ui| {
                    for (label, url) in &targets {
                        if ui
                            .add(
                                egui::Button::new(label.as_str())
                                    .min_size(egui::vec2(ui.available_width(), 24.0)),
                            )
                            .clicked()
                        {
                            if scenarios::open_url(url) {
                                self.status = format!("Opened {url}");
                            } else {
                                self.status = format!("Could not open {url}");
                            }
                        }
                    }
                });
            });
        self.dialogs.quicklaunch_open = open;
    }
}
