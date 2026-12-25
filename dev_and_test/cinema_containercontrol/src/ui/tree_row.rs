//! One service row: switch, labels, state, endpoint, actions, tooltip (Rev. 86).

use eframe::egui;

use crate::app::CinemaApp;
use crate::registry::Service;
use crate::theme;
use crate::ui::tree::state_dot;

impl CinemaApp {
    pub fn draw_service_row(&mut self, ui: &mut egui::Ui, svc: &Service) {
        let state = self
            .snapshot
            .states
            .get(&svc.id)
            .cloned()
            .unwrap_or_else(|| "off".into());
        let health = self.snapshot.health.get(&svc.id).cloned().unwrap_or_default();
        let live = theme::is_live(&state);
        let endpoint = self
            .snapshot
            .endpoints
            .get(&svc.id)
            .cloned()
            .unwrap_or_else(|| svc.endpoint.clone());
        // Rev. 88: bare loopback endpoints (registry fallback) get a scheme so
        // the row always matches the runtime-computed `http://localhost:<port>`.
        let endpoint = normalize_endpoint(&endpoint);
        let tip = self.tooltip_text(svc, &state, &health);

        let row = egui::Frame::new()
            .fill(theme::ROW_BG)
            .corner_radius(6)
            .inner_margin(egui::Margin::symmetric(10, 6))
            .show(ui, |ui| {
                ui.horizontal(|ui| {
                    // ON/OFF switch.
                    let mut on = self
                        .model
                        .switch
                        .get(&svc.id)
                        .copied()
                        .unwrap_or(svc.default_on);
                    let cb = ui.add_enabled(!svc.locked, egui::Checkbox::without_text(&mut on));
                    if cb.changed() {
                        self.on_toggle(&svc.id, on);
                    }
                    // Label + description.
                    ui.vertical(|ui| {
                        ui.label(egui::RichText::new(&svc.label).color(theme::TEXT_MAIN));
                        ui.colored_label(theme::TEXT_DIM, &svc.description);
                    });
                    ui.add_space(8.0);
                    // State dot + text.
                    state_dot(ui, theme::state_color(&state));
                    let mut state_label = state.clone();
                    if !health.is_empty() && health != "healthy" {
                        state_label = format!("{state} · {health}");
                    }
                    ui.colored_label(theme::state_color(&state), state_label);
                    ui.add_space(8.0);
                    // Endpoint button.
                    let endpoint_text = if endpoint.is_empty() { "–" } else { &endpoint };
                    let endpoint_color = if live { theme::ACCENT } else { theme::TEXT_DIM };
                    if ui
                        .add(egui::Button::new(
                            egui::RichText::new(endpoint_text).color(endpoint_color),
                        ))
                        .on_hover_text("Open endpoint in the browser and copy it")
                        .clicked()
                    {
                        let sid = svc.id.clone();
                        self.open_endpoint(&sid, ui.ctx());
                    }
                    // Actions on the right.
                    ui.with_layout(egui::Layout::right_to_left(egui::Align::Center), |ui| {
                        if ui.button("Logs").clicked() {
                            self.show_logs(&svc.id);
                        }
                        if ui
                            .add_enabled(
                                !self.busy,
                                egui::Button::new(
                                    egui::RichText::new("Rst").color(egui::Color32::WHITE),
                                )
                                .fill(theme::BTN_RESTART),
                            )
                            .clicked()
                        {
                            self.service_action(&svc.id, "restart");
                        }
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
                            self.service_action(&svc.id, "stop");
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
                            self.service_action(&svc.id, "start");
                        }
                    });
                });
            });
        row.response.on_hover_ui(|ui| {
            for line in tip.lines() {
                ui.label(line);
            }
            self.want_stats = true;
        });
    }
}

/// Rev. 88: add the HTTP scheme to bare loopback endpoints (`localhost:8092`
/// → `http://localhost:8092`). Anything else is returned unchanged.
pub fn normalize_endpoint(endpoint: &str) -> String {
    if endpoint.starts_with("http://") || endpoint.starts_with("https://") {
        return endpoint.to_string();
    }
    if endpoint.starts_with("localhost") || endpoint.starts_with("127.") {
        return format!("http://{endpoint}");
    }
    endpoint.to_string()
}

#[cfg(test)]
mod tests {
    use super::normalize_endpoint;

    #[test]
    fn loopback_endpoints_get_http_scheme() {
        assert_eq!(normalize_endpoint("localhost:8092"), "http://localhost:8092");
        assert_eq!(normalize_endpoint("127.0.0.1:8093"), "http://127.0.0.1:8093");
        assert_eq!(
            normalize_endpoint("http://localhost:8092"),
            "http://localhost:8092"
        );
        assert_eq!(
            normalize_endpoint("https://example.test"),
            "https://example.test"
        );
        assert_eq!(normalize_endpoint("intern :3306"), "intern :3306");
        assert_eq!(normalize_endpoint(""), "");
    }
}
