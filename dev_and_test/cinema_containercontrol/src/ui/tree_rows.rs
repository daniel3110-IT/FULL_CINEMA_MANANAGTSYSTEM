//! Container tree counters + unassigned bucket (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::registry::Service;
use crate::theme;
use crate::ui::tree::state_dot;

impl CinemaApp {
    /// x/y running counter for one group.
    pub fn group_counter(&self, gid: &str) -> String {
        let sids: Vec<&String> = self
            .registry
            .services_in_group(gid)
            .iter()
            .map(|s| &s.id)
            .collect();
        if sids.is_empty() {
            return String::new();
        }
        let running = sids
            .iter()
            .filter(|sid| self.snapshot.states.get(**sid).map(String::as_str) == Some("running"))
            .count();
        format!("{running}/{} running", sids.len())
    }

    /// x/y counter for one subgroup.
    pub fn subgroup_counter(&self, gid: &str, sgid: &str) -> String {
        let sids: Vec<&String> = self
            .registry
            .services_in_subgroup(gid, sgid)
            .iter()
            .map(|s| &s.id)
            .collect();
        if sids.is_empty() {
            return String::new();
        }
        let running = sids
            .iter()
            .filter(|sid| self.snapshot.states.get(**sid).map(String::as_str) == Some("running"))
            .count();
        format!("{running}/{}", sids.len())
    }

    pub fn draw_unassigned_rows(&mut self, ui: &mut egui::Ui) {
        let unassigned: Vec<Service> = self.snapshot.unassigned.clone();
        for svc in unassigned {
            let state = self
                .snapshot
                .states
                .get(&svc.id)
                .cloned()
                .unwrap_or_else(|| "unknown".into());
            egui::Frame::new()
                .fill(theme::ROW_BG)
                .corner_radius(6)
                .inner_margin(egui::Margin::symmetric(10, 6))
                .show(ui, |ui| {
                    ui.horizontal(|ui| {
                        ui.label(egui::RichText::new(&svc.label).color(theme::TEXT_MAIN));
                        ui.colored_label(theme::TEXT_DIM, &svc.description);
                        ui.with_layout(
                            egui::Layout::right_to_left(egui::Align::Center),
                            |ui| {
                                state_dot(ui, theme::state_color(&state));
                                ui.colored_label(theme::state_color(&state), &state);
                            },
                        );
                    });
                });
        }
    }
}
