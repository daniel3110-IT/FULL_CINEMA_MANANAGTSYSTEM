//! Boutique-Cinema palette and state colours (Rev. 86 — same hex values as theme.py).

use eframe::egui::Color32;

pub const ACCENT: Color32 = Color32::from_rgb(0xd4, 0xaf, 0x37);
#[allow(dead_code)] // palette parity with theme.py
pub const ACCENT_HOVER: Color32 = Color32::from_rgb(0xe5, 0xc1, 0x58);
pub const WINDOW_BG: Color32 = Color32::from_rgb(0x0b, 0x0d, 0x12);
pub const CARD_BG: Color32 = Color32::from_rgb(0x14, 0x18, 0x21);
pub const ROW_BG: Color32 = Color32::from_rgb(0x1c, 0x22, 0x30);
#[allow(dead_code)] // palette parity with theme.py
pub const ROW_SELECTED: Color32 = Color32::from_rgb(0x3a, 0x32, 0x20);
pub const SUBTLE_BG: Color32 = Color32::from_rgb(0x10, 0x13, 0x1a);
pub const TEXT_MAIN: Color32 = Color32::from_rgb(0xee, 0xf1, 0xf8);
pub const TEXT_DIM: Color32 = Color32::from_rgb(0x9a, 0xa3, 0xb5);
pub const OK_GREEN: Color32 = Color32::from_rgb(0x34, 0xd3, 0x99);
pub const WARN_YELLOW: Color32 = Color32::from_rgb(0xe5, 0xc1, 0x58);
pub const OVER_RED: Color32 = Color32::from_rgb(0xf8, 0x71, 0x71);
pub const DOT_OFF: Color32 = Color32::from_rgb(0x4a, 0x4a, 0x55);
pub const BTN_STOP: Color32 = Color32::from_rgb(0xa8, 0x43, 0x3e);
pub const BTN_RESTART: Color32 = Color32::from_rgb(0xb0, 0x7a, 0x35);
pub const BTN_LOGS: Color32 = Color32::from_rgb(0x3f, 0x63, 0x9c);
pub const BTN_START: Color32 = Color32::from_rgb(0x2e, 0x9e, 0x5b);
pub const BTN_GLOBAL: Color32 = Color32::from_rgb(0x2e, 0x2e, 0x38);
pub const TERM_BG: Color32 = Color32::from_rgb(0x14, 0x10, 0x19);
pub const TERM_FG: Color32 = Color32::from_rgb(0xe8, 0xe2, 0xd6);

/// Colour for a container state string (same mapping as theme.py).
pub fn state_color(state: &str) -> Color32 {
    match state {
        "running" | "healthy" => OK_GREEN,
        "starting" | "restarting" | "created" | "paused" => WARN_YELLOW,
        "off" => DOT_OFF,
        "exited" | "dead" | "unreachable" => OVER_RED,
        _ => TEXT_DIM,
    }
}

/// True for states that count as live (endpoint gets the accent colour).
pub fn is_live(state: &str) -> bool {
    matches!(state, "running" | "healthy" | "starting")
}

/// Rev. 87: UI ergonomics overhaul — larger base fonts, spacing and hit targets.
/// Applied once at GUI start; egui keeps native HiDPI scaling (`pixels_per_point`)
/// so the UI stays crisp on scaled displays (100 % / 125 % / 150 %).
pub fn apply_ui_scale(ctx: &eframe::egui::Context) {
    use eframe::egui::{FontFamily, FontId, TextStyle};
    ctx.style_mut(|style| {
        style.text_styles = [
            (TextStyle::Heading, FontId::new(24.0, FontFamily::Proportional)),
            (TextStyle::Body, FontId::new(16.5, FontFamily::Proportional)),
            (TextStyle::Button, FontId::new(16.0, FontFamily::Proportional)),
            (TextStyle::Small, FontId::new(13.5, FontFamily::Proportional)),
            (TextStyle::Monospace, FontId::new(15.5, FontFamily::Monospace)),
        ]
        .into();
        style.spacing.item_spacing = eframe::egui::vec2(8.0, 6.0);
        style.spacing.button_padding = eframe::egui::vec2(12.0, 6.0);
        style.spacing.interact_size = eframe::egui::vec2(40.0, 30.0);
        style.spacing.window_margin = eframe::egui::Margin::same(12);
        style.spacing.scroll.bar_width = 12.0;
    });
}
