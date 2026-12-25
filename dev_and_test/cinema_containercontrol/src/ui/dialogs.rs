//! Dialogs: connection profiles, POS simulation, SSO bridge, info, help (Rev. 86).

use eframe::egui;

use crate::app::{AppEvent, CinemaApp};
use crate::profiles::{ConnectionProfile, KINDS};
use crate::transport::Transport;

impl CinemaApp {
    /// Open the profile editor seeded with the active profile.
    pub fn open_profile_dialog(&mut self) {
        self.dialogs.profiles_open = true;
        let name = self.profiles.active.clone();
        self.load_profile_into_editor(&name);
    }

    pub fn load_profile_into_editor(&mut self, name: &str) {
        let Some(profile) = self.profiles.get(name).cloned() else {
            return;
        };
        let ed = &mut self.dialogs.editor;
        ed.selected = profile.name.clone();
        ed.name = profile.name.clone();
        ed.kind = KINDS
            .iter()
            .position(|(k, _)| *k == profile.kind)
            .unwrap_or(0);
        ed.host = profile.host.clone();
        ed.port = if profile.port == 0 {
            String::new()
        } else {
            profile.port.to_string()
        };
        ed.ssh_user = profile.ssh_user.clone();
        ed.ssh_key = profile.ssh_key.clone();
        ed.docker_context = profile.docker_context.clone();
        ed.compose_dir = profile.compose_dir.clone();
        let mut env_lines: Vec<String> = profile
            .env_overrides
            .iter()
            .map(|(k, v)| format!("{k}={v}"))
            .collect();
        env_lines.sort();
        ed.env_text = env_lines.join("\n");
        ed.result.clear();
        ed.result_kind = 0;
    }

    /// Collect the editor fields into a ConnectionProfile.
    pub fn collect_editor_profile(&self) -> ConnectionProfile {
        let ed = &self.dialogs.editor;
        let mut overrides = std::collections::HashMap::new();
        for line in ed.env_text.lines() {
            if let Some((key, value)) = line.split_once('=') {
                if !key.trim().is_empty() {
                    overrides.insert(key.trim().to_string(), value.trim().to_string());
                }
            }
        }
        let port = ed.port.trim().parse::<i64>().unwrap_or(-1);
        ConnectionProfile {
            name: ed.name.trim().to_string(),
            kind: KINDS
                .get(ed.kind)
                .map(|(k, _)| (*k).to_string())
                .unwrap_or_else(|| "local".into()),
            host: ed.host.trim().to_string(),
            port,
            ssh_user: ed.ssh_user.trim().to_string(),
            ssh_key: ed.ssh_key.trim().to_string(),
            docker_context: ed.docker_context.trim().to_string(),
            compose_dir: ed.compose_dir.trim().to_string(),
            env_overrides: overrides,
        }
    }

    pub fn save_profile_from_editor(&mut self) {
        let profile = self.collect_editor_profile();
        let problems = profile.validate();
        if !problems.is_empty() {
            self.dialogs.editor.result = format!("Invalid: {}", problems.join("; "));
            self.dialogs.editor.result_kind = 2;
            return;
        }
        let name = profile.name.clone();
        self.profiles.upsert(profile);
        self.on_profiles_changed();
        self.dialogs.editor.selected = name.clone();
        self.dialogs.editor.result = format!("Saved profile '{name}'.");
        self.dialogs.editor.result_kind = 1;
    }

    pub fn delete_selected_profile(&mut self) {
        let name = self.dialogs.editor.selected.clone();
        if !self.profiles.delete(&name) {
            self.dialogs.editor.result = "Cannot delete the last profile.".into();
            self.dialogs.editor.result_kind = 2;
            return;
        }
        self.on_profiles_changed();
        let active = self.profiles.active.clone();
        self.load_profile_into_editor(&active);
        self.dialogs.editor.result = format!("Deleted profile '{name}'.");
        self.dialogs.editor.result_kind = 3;
    }

    pub fn test_editor_profile(&mut self) {
        let profile = self.collect_editor_profile();
        let problems = profile.validate();
        if !problems.is_empty() {
            self.dialogs.editor.result = format!("Invalid: {}", problems.join("; "));
            self.dialogs.editor.result_kind = 2;
            return;
        }
        self.dialogs.editor.result = "Testing connection …".into();
        self.dialogs.editor.result_kind = 0;
        let transport = Transport::new(profile);
        let tx = self.tx.clone();
        self.rt.spawn(async move {
            let res = transport.docker_version().await;
            let text = if res.rc == 0 {
                format!("OK — Docker server {}", res.out)
            } else {
                let short: String = res.out.chars().take(140).collect();
                format!("FAIL — {short}")
            };
            let _ = tx.send(AppEvent::ProfileTest(res.rc == 0, text));
        });
    }

    pub fn draw_dialogs(&mut self, ctx: &egui::Context) {
        self.draw_profile_window(ctx);
        self.draw_pos_window(ctx);
        self.draw_sso_window(ctx);
        self.draw_info_window(ctx);
        self.draw_help_window(ctx);
        self.draw_confirm_stop_window(ctx);
        self.draw_scenarios_window(ctx);
        self.draw_seeds_window(ctx);
        self.draw_quicklaunch_window(ctx);
    }
}
