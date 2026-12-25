//! Collapsible container tree: 3 main groups + subgroups + rows (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::registry::Service;
use crate::theme;

/// Small painted state dot (no font glyph needed). Rev. 87: larger dot.
pub fn state_dot(ui: &mut egui::Ui, color: egui::Color32) {
    let (rect, _) = ui.allocate_exact_size(egui::vec2(14.0, 14.0), egui::Sense::hover());
    ui.painter().circle_filled(rect.center(), 5.5, color);
}

impl CinemaApp {
    pub fn draw_tree(&mut self, ui: &mut egui::Ui) {
        let registry = self.registry.clone();
        ui.horizontal(|ui| {
            ui.label(
                egui::RichText::new("Container Tree")
                    .size(19.0)
                    .strong()
                    .color(theme::TEXT_MAIN),
            );
            ui.colored_label(theme::TEXT_DIM, "click groups to collapse · hover for details");
            ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                if ui.button("Collapse All").clicked() {
                    self.expanded_groups.clear();
                    self.expanded_subs.clear();
                }
                if ui.button("Expand All").clicked() {
                    self.expanded_groups =
                        registry.groups.iter().map(|g| g.id.clone()).collect();
                    self.expanded_subs.clear();
                    for g in &registry.groups {
                        for (sg, _t) in &g.subgroups {
                            self.expanded_subs.insert(format!("{}/{}", g.id, sg));
                        }
                    }
                }
            });
        });
        ui.separator();
        egui::ScrollArea::vertical()
            .auto_shrink([false; 2])
            .show(ui, |ui| {
                for group in registry.groups.clone() {
                    if group.id == "unassigned" && self.snapshot.unassigned.is_empty() {
                        continue;
                    }
                    self.draw_group_header(ui, &group);
                    if !self.expanded_groups.contains(&group.id) {
                        continue;
                    }
                    for (sg_id, sg_title) in &group.subgroups {
                        let sgkey = format!("{}/{}", group.id, sg_id);
                        let open = self.expanded_subs.contains(&sgkey);
                        ui.horizontal(|ui| {
                            ui.add_space(16.0);
                            let glyph = if open { "v" } else { ">" };
                            if ui
                                .add(egui::Button::new(
                                    egui::RichText::new(glyph).color(theme::TEXT_DIM),
                                ))
                                .clicked()
                            {
                                if open {
                                    self.expanded_subs.remove(&sgkey);
                                } else {
                                    self.expanded_subs.insert(sgkey.clone());
                                }
                            }
                            ui.label(
                                egui::RichText::new(sg_title.as_str())
                                    .color(theme::TEXT_DIM)
                                    .strong(),
                            );
                            let counter = self.subgroup_counter(&group.id, sg_id);
                            ui.colored_label(theme::TEXT_DIM, counter);
                        });
                        if !open {
                            continue;
                        }
                        if group.id == "unassigned" {
                            self.draw_unassigned_rows(ui);
                            continue;
                        }
                        let services: Vec<Service> = registry
                            .services_in_subgroup(&group.id, sg_id)
                            .into_iter()
                            .cloned()
                            .collect();
                        for svc in services {
                            self.draw_service_row(ui, &svc);
                        }
                    }
                }
            });
    }

    fn draw_group_header(&mut self, ui: &mut egui::Ui, group: &crate::registry::GroupDef) {
        let open = self.expanded_groups.contains(&group.id);
        egui::Frame::new()
            .fill(theme::ROW_BG)
            .corner_radius(6)
            .inner_margin(egui::Margin::symmetric(10, 7))
            .show(ui, |ui| {
                ui.horizontal(|ui| {
                    let glyph = if open { "v" } else { ">" };
                    if ui
                        .add(egui::Button::new(
                            egui::RichText::new(glyph).color(theme::ACCENT).strong(),
                        ))
                        .clicked()
                    {
                        if open {
                            self.expanded_groups.remove(&group.id);
                        } else {
                            self.expanded_groups.insert(group.id.clone());
                        }
                    }
                    ui.label(
                        egui::RichText::new(group.title.as_str())
                            .color(theme::ACCENT)
                            .strong(),
                    );
                    ui.colored_label(theme::TEXT_DIM, self.group_counter(&group.id));
                    if group.id != "unassigned" {
                        ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                            if ui
                                .add_enabled(
                                    !self.busy,
                                    egui::Button::new(
                                        egui::RichText::new("Stop").color(egui::Color32::WHITE),
                                    )
                                    .fill(theme::BTN_STOP),
                                )
                                .clicked()
                            {
                                self.group_action(&group.id, "stop");
                            }
                            if ui
                                .add_enabled(
                                    !self.busy,
                                    egui::Button::new(
                                        egui::RichText::new("Start").color(egui::Color32::WHITE),
                                    )
                                    .fill(theme::BTN_START),
                                )
                                .clicked()
                            {
                                self.group_action(&group.id, "start");
                            }
                        });
                    }
                });
            });
    }
}
