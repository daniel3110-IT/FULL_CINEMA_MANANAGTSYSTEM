//! Connection profiles — local, Docker context, SSH exec, TCP+TLS (Rev. 86).
//!
//! Persisted to ~/.config/cinema-containercontrol/profiles.json (atomic, 0600).
//! Only key *paths* are stored — never key material or passwords.

use serde::{Deserialize, Serialize};
use std::collections::HashMap;
use std::path::PathBuf;

use crate::paths;

pub const KINDS: [(&str, &str); 4] = [
    ("local", "Local Dev (docker CLI on this host)"),
    ("context", "Docker Context (docker --context <name>)"),
    ("ssh", "Remote VM via SSH exec"),
    ("tcp_tls", "Remote VM via TCP + TLS (DOCKER_HOST)"),
];
pub const DEFAULT_PROFILE_NAME: &str = "Local Dev";

fn default_name() -> String {
    DEFAULT_PROFILE_NAME.into()
}
fn default_kind() -> String {
    "local".into()
}

#[derive(Debug, Clone, Serialize, Deserialize)]
pub struct ConnectionProfile {
    #[serde(default = "default_name")]
    pub name: String,
    #[serde(default = "default_kind")]
    pub kind: String,
    #[serde(default)]
    pub host: String,
    #[serde(default)]
    pub port: i64,
    #[serde(default)]
    pub ssh_user: String,
    #[serde(default)]
    pub ssh_key: String,
    #[serde(default)]
    pub docker_context: String,
    #[serde(default)]
    pub compose_dir: String,
    #[serde(default)]
    pub env_overrides: HashMap<String, String>,
}

impl Default for ConnectionProfile {
    fn default() -> Self {
        Self {
            name: default_name(),
            kind: default_kind(),
            host: String::new(),
            port: 0,
            ssh_user: String::new(),
            ssh_key: String::new(),
            docker_context: String::new(),
            compose_dir: String::new(),
            env_overrides: HashMap::new(),
        }
    }
}

impl ConnectionProfile {
    pub fn validate(&self) -> Vec<String> {
        let mut problems = Vec::new();
        if self.name.trim().is_empty() {
            problems.push("profile name is required".to_string());
        }
        if !KINDS.iter().any(|(k, _)| *k == self.kind) {
            problems.push(format!("unknown kind: {}", self.kind));
        }
        if self.kind == "ssh" {
            if self.host.trim().is_empty() {
                problems.push("SSH host is required".into());
            }
            if self.ssh_user.trim().is_empty() {
                problems.push("SSH user is required".into());
            }
            if !self.ssh_key.trim().is_empty() {
                let expanded = expand_home(self.ssh_key.trim());
                if !std::path::Path::new(&expanded).is_file() {
                    problems.push(format!("SSH key file not found: {}", self.ssh_key));
                }
            }
        }
        if self.kind == "context" && self.docker_context.trim().is_empty() {
            problems.push("Docker context name is required".into());
        }
        if self.kind == "tcp_tls" && self.host.trim().is_empty() {
            problems.push("TCP host is required".into());
        }
        if self.port != 0 && !(0 < self.port && self.port < 65536) {
            problems.push("port must be 1-65535".into());
        }
        problems
    }
}

/// Expand a leading `~` to $HOME (used for ssh key paths).
pub fn expand_home(raw: &str) -> String {
    if let Some(rest) = raw.strip_prefix("~/") {
        let home = std::env::var("HOME").unwrap_or_else(|_| ".".into());
        return format!("{}/{}", home.trim_end_matches('/'), rest);
    }
    raw.to_string()
}

pub struct ProfileStore {
    pub path: PathBuf,
    pub profiles: Vec<ConnectionProfile>,
    pub active: String,
}

impl ProfileStore {
    pub fn load() -> Self {
        let path = paths::profiles_file();
        let text = std::fs::read_to_string(&path).unwrap_or_default();
        let raw: serde_json::Value = serde_json::from_str(&text).unwrap_or_default();
        let mut profiles: Vec<ConnectionProfile> = raw
            .get("profiles")
            .and_then(|p| p.as_array())
            .map(|arr| {
                arr.iter()
                    .filter(|e| e.is_object())
                    .filter_map(|e| serde_json::from_value(e.clone()).ok())
                    .collect()
            })
            .unwrap_or_default();
        if profiles.is_empty() {
            profiles = vec![ConnectionProfile::default()];
        }
        let names: Vec<String> = profiles.iter().map(|p| p.name.clone()).collect();
        let active_raw = raw
            .get("active")
            .and_then(|a| a.as_str())
            .unwrap_or("")
            .to_string();
        let active = if names.contains(&active_raw) {
            active_raw
        } else {
            names[0].clone()
        };
        Self { path, profiles, active }
    }

    pub fn save(&self) -> bool {
        if let Some(parent) = self.path.parent() {
            if std::fs::create_dir_all(parent).is_err() {
                return false;
            }
        }
        let payload = serde_json::json!({
            "version": 1,
            "active": self.active,
            "profiles": self.profiles,
        });
        let tmp = self.path.with_extension("tmp");
        let text = serde_json::to_string_pretty(&payload).unwrap_or_default() + "\n";
        if std::fs::write(&tmp, text).is_err() {
            return false;
        }
        #[cfg(unix)]
        {
            use std::os::unix::fs::PermissionsExt;
            let _ = std::fs::set_permissions(&tmp, std::fs::Permissions::from_mode(0o600));
        }
        std::fs::rename(&tmp, &self.path).is_ok()
    }

    pub fn names(&self) -> Vec<String> {
        self.profiles.iter().map(|p| p.name.clone()).collect()
    }

    pub fn get(&self, name: &str) -> Option<&ConnectionProfile> {
        self.profiles.iter().find(|p| p.name == name)
    }

    pub fn active_profile(&self) -> ConnectionProfile {
        self.get(&self.active)
            .cloned()
            .unwrap_or_else(|| self.profiles.first().cloned().unwrap_or_default())
    }

    pub fn set_active(&mut self, name: &str) {
        if self.profiles.iter().any(|p| p.name == name) {
            self.active = name.to_string();
            self.save();
        }
    }

    pub fn upsert(&mut self, profile: ConnectionProfile) {
        match self.profiles.iter_mut().find(|p| p.name == profile.name) {
            Some(existing) => *existing = profile,
            None => self.profiles.push(profile),
        }
        self.save();
    }

    pub fn delete(&mut self, name: &str) -> bool {
        if self.profiles.len() <= 1 {
            return false; // always keep one profile
        }
        let before = self.profiles.len();
        self.profiles.retain(|p| p.name != name);
        if self.profiles.len() == before {
            return false;
        }
        if self.active == name {
            if let Some(first) = self.profiles.first() {
                self.active = first.name.clone();
            }
        }
        self.save();
        true
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn default_profile_is_local_and_valid() {
        let p = ConnectionProfile::default();
        assert_eq!(p.kind, "local");
        assert!(p.validate().is_empty());
    }

    #[test]
    fn ssh_profile_requires_host_and_user() {
        let p = ConnectionProfile {
            name: "vm".into(),
            kind: "ssh".into(),
            ..Default::default()
        };
        let problems = p.validate();
        assert!(problems.iter().any(|m| m.contains("SSH host")));
        assert!(problems.iter().any(|m| m.contains("SSH user")));
    }

    #[test]
    fn context_profile_requires_context_name() {
        let p = ConnectionProfile {
            name: "ctx".into(),
            kind: "context".into(),
            ..Default::default()
        };
        assert!(p.validate().iter().any(|m| m.contains("Docker context")));
    }

    #[test]
    fn port_bounds_are_validated() {
        let mut p = ConnectionProfile::default();
        p.port = 70000;
        assert!(p.validate().iter().any(|m| m.contains("port must be")));
    }
}

