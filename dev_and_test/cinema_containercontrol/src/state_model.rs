//! Switch state, presets, dependency graph, integration flags (Rev. 86).
//!
//! Persists switches to `<config_dir>/switches.json` — separate from the legacy
//! ~/.config/cinehaus/control_center.json so the old and new tool can coexist.

use serde_json::Value;
use std::collections::{HashMap, HashSet};
use std::path::PathBuf;

use crate::paths;
use crate::registry::Registry;

pub const PRESET_LABELS: [(&str, &str); 3] = [
    ("full", "Full"),
    ("core", "Core Only"),
    ("custom", "Custom"),
];

pub struct StateModel {
    pub switch: HashMap<String, bool>,
    pub state_path: PathBuf,
}

impl StateModel {
    pub fn new(registry: &Registry) -> Self {
        let state_path = paths::switches_file();
        let saved = Self::load_switches(&state_path);
        let switch = registry
            .services
            .iter()
            .map(|(sid, svc)| {
                let value = if svc.locked {
                    true
                } else {
                    saved.get(sid).copied().unwrap_or(svc.default_on)
                };
                (sid.clone(), value)
            })
            .collect();
        Self { switch, state_path }
    }

    fn load_switches(path: &std::path::Path) -> HashMap<String, bool> {
        let Ok(text) = std::fs::read_to_string(path) else {
            return HashMap::new();
        };
        let Ok(raw) = serde_json::from_str::<Value>(&text) else {
            return HashMap::new();
        };
        let Some(switches) = raw.get("switches").and_then(Value::as_object) else {
            return HashMap::new();
        };
        switches
            .iter()
            .filter_map(|(k, v)| v.as_bool().map(|b| (k.clone(), b)))
            .collect()
    }

    pub fn save(&self) -> bool {
        if let Some(parent) = self.state_path.parent() {
            if std::fs::create_dir_all(parent).is_err() {
                return false;
            }
        }
        let payload = serde_json::json!({ "version": 2, "switches": self.switch });
        let tmp = self.state_path.with_extension("tmp");
        if std::fs::write(&tmp, format!("{}\n", pretty(&payload))).is_err() {
            return false;
        }
        std::fs::rename(tmp, &self.state_path).is_ok()
    }

    pub fn effective(&self, registry: &Registry, sid: &str) -> bool {
        self.effective_rec(registry, sid, &mut HashSet::new())
    }

    fn effective_rec(&self, registry: &Registry, sid: &str, seen: &mut HashSet<String>) -> bool {
        if seen.contains(sid) || !registry.services.contains_key(sid) {
            return false;
        }
        let Some(svc) = registry.services.get(sid) else {
            return false;
        };
        let own_on = self.switch.get(sid).copied().unwrap_or(false);
        // Rev. 94: dependencies are auto-implied — if a switched-ON service needs
        // this one (transitively), it is effective too. Start All and single
        // toggles therefore always bring up the full dependency chain
        // (e.g. dolibarr ON -> erp-db is started even when its switch is off).
        if !own_on && !self.required_by_on_service(registry, sid) {
            return false;
        }
        seen.insert(sid.to_string());
        let ok = svc
            .depends_on
            .iter()
            .all(|parent| self.effective_rec(registry, parent, seen));
        seen.remove(sid);
        ok
    }

    /// Rev. 94: is `sid` a (transitive) dependency of any switched-ON service?
    fn required_by_on_service(&self, registry: &Registry, sid: &str) -> bool {
        fn reach(registry: &Registry, from: &str, target: &str, depth: usize) -> bool {
            if depth > 8 {
                return false;
            }
            let Some(svc) = registry.services.get(from) else {
                return false;
            };
            svc.depends_on
                .iter()
                .any(|d| d == target || reach(registry, d, target, depth + 1))
        }
        registry.all().iter().any(|svc| {
            svc.id != sid
                && self.switch.get(&svc.id).copied().unwrap_or(false)
                && reach(registry, &svc.id, sid, 0)
        })
    }

    #[allow(dead_code)] // parity API (legacy state helpers)
    pub fn disabled_by_dependency(&self, registry: &Registry, sid: &str) -> bool {
        registry
            .services
            .get(sid)
            .map(|svc| {
                svc.depends_on
                    .iter()
                    .any(|parent| !self.effective(registry, parent))
            })
            .unwrap_or(false)
    }

    pub fn set_switch(&mut self, registry: &Registry, sid: &str, value: bool) -> bool {
        let locked = registry
            .services
            .get(sid)
            .map(|svc| svc.locked)
            .unwrap_or(false);
        let next = if locked { true } else { value };
        self.switch.insert(sid.to_string(), next);
        self.save();
        next
    }

    pub fn core_ids(&self, registry: &Registry) -> HashSet<String> {
        registry
            .services
            .iter()
            .filter(|(_, svc)| svc.locked || svc.core_preset)
            .map(|(sid, _)| sid.clone())
            .collect()
    }

    pub fn preset(&mut self, registry: &Registry, name: &str) {
        if name == "custom" {
            return;
        }
        let keep: HashSet<String> = if name == "core" {
            self.core_ids(registry)
        } else {
            registry.services.keys().cloned().collect()
        };
        for sid in registry.services.keys() {
            self.switch.insert(sid.clone(), keep.contains(sid));
        }
        self.save();
    }

    pub fn current_preset(&self, registry: &Registry) -> &'static str {
        let on: HashSet<String> = self
            .switch
            .iter()
            .filter(|(_, v)| **v)
            .map(|(k, _)| k.clone())
            .collect();
        let all: HashSet<String> = registry.services.keys().cloned().collect();
        if on == all {
            return "full";
        }
        if on == self.core_ids(registry) {
            return "core";
        }
        "custom"
    }

    pub fn preset_label(&self, registry: &Registry) -> &'static str {
        let key = self.current_preset(registry);
        PRESET_LABELS
            .iter()
            .find(|(k, _)| *k == key)
            .map(|(_, label)| *label)
            .unwrap_or("Custom")
    }

    /// Effective (switched-ON) services grouped by stack (insertion order).
    pub fn plan(&self, registry: &Registry) -> Vec<(String, Vec<String>)> {
        let mut out: Vec<(String, Vec<String>)> = Vec::new();
        for svc in registry.all() {
            if self.effective(registry, &svc.id) {
                match out.iter_mut().find(|(stack, _)| stack == &svc.stack) {
                    Some((_, ids)) => ids.push(svc.id.clone()),
                    None => out.push((svc.stack.clone(), vec![svc.id.clone()])),
                }
            }
        }
        out
    }

    #[allow(dead_code)] // parity API (legacy state helpers)
    pub fn profiles_for(&self, registry: &Registry, sids: &[String]) -> Vec<String> {
        let mut profiles: Vec<String> = sids
            .iter()
            .filter_map(|s| registry.services.get(s))
            .filter_map(|svc| svc.profile.clone())
            .collect();
        profiles.sort();
        profiles.dedup();
        profiles
    }

    pub fn effective_in_group(&self, registry: &Registry, gid: &str) -> Vec<String> {
        registry
            .all()
            .into_iter()
            .filter(|svc| svc.group == gid && self.effective(registry, &svc.id))
            .map(|svc| svc.id.clone())
            .collect()
    }

    /// Flags for `<compose dir>/integrations.json` — preserves unknown keys (sso).
    pub fn integrations_flags(&self, registry: &Registry) -> serde_json::Map<String, Value> {
        let mut flags = existing_flags_map();
        let eff = |sid: &str| registry.services.contains_key(sid) && self.effective(registry, sid);
        let llm = flags.get("llm").and_then(Value::as_bool).unwrap_or(true);
        flags.insert("ldap".into(), Value::Bool(eff("ldap")));
        flags.insert("nextcloud".into(), Value::Bool(eff("nextcloud")));
        flags.insert("payment_sim".into(), Value::Bool(eff("sim-payment")));
        flags.insert("mail_sim".into(), Value::Bool(eff("sim-mail")));
        flags.insert("llm".into(), Value::Bool(llm));
        flags.insert("office".into(), Value::Bool(eff("collabora")));
        flags.insert("talk".into(), Value::Bool(false));
        flags
    }

    pub fn write_integrations_json(&self, registry: &Registry) -> Result<PathBuf, String> {
        let target = paths::integrations_file();
        if let Some(parent) = target.parent() {
            std::fs::create_dir_all(parent).map_err(|e| e.to_string())?;
        }
        let payload = serde_json::json!({
            "version": 1,
            "flags": Value::Object(self.integrations_flags(registry)),
        });
        let tmp = target.with_extension("json.tmp");
        std::fs::write(&tmp, format!("{}\n", pretty(&payload))).map_err(|e| e.to_string())?;
        std::fs::rename(&tmp, &target).map_err(|e| e.to_string())?;
        Ok(target)
    }
}

fn pretty(value: &Value) -> String {
    serde_json::to_string_pretty(value).unwrap_or_default()
}

fn existing_flags_map() -> serde_json::Map<String, Value> {
    let Ok(text) = std::fs::read_to_string(paths::integrations_file()) else {
        return serde_json::Map::new();
    };
    let Ok(raw) = serde_json::from_str::<Value>(&text) else {
        return serde_json::Map::new();
    };
    raw.get("flags")
        .and_then(Value::as_object)
        .cloned()
        .unwrap_or_default()
}

/// Read one flag from `<compose dir>/integrations.json` (false when missing).
pub fn read_integration_flag(flag: &str) -> bool {
    let Ok(text) = std::fs::read_to_string(paths::integrations_file()) else {
        return false;
    };
    let Ok(raw) = serde_json::from_str::<Value>(&text) else {
        return false;
    };
    raw.get("flags")
        .and_then(|f| f.get(flag))
        .and_then(Value::as_bool)
        .unwrap_or(false)
}

/// Merge one flag into integrations.json (atomic temp-file replace).
pub fn set_integration_flag(flag: &str, enabled: bool) -> bool {
    let target = paths::integrations_file();
    let mut raw = std::fs::read_to_string(&target)
        .ok()
        .and_then(|t| serde_json::from_str::<Value>(&t).ok())
        .unwrap_or_else(|| serde_json::json!({ "version": 1, "flags": {} }));
    if !raw.is_object() {
        raw = serde_json::json!({ "version": 1, "flags": {} });
    }
    let flags = raw
        .as_object_mut()
        .unwrap()
        .entry("flags".to_string())
        .or_insert_with(|| Value::Object(serde_json::Map::new()));
    if !flags.is_object() {
        *flags = Value::Object(serde_json::Map::new());
    }
    flags
        .as_object_mut()
        .unwrap()
        .insert(flag.to_string(), Value::Bool(enabled));
    let tmp = target.with_extension("json.tmp");
    if let Some(parent) = target.parent() {
        let _ = std::fs::create_dir_all(parent);
    }
    if std::fs::write(&tmp, format!("{}\n", pretty(&raw))).is_err() {
        return false;
    }
    std::fs::rename(&tmp, &target).is_ok()
}

#[cfg(test)]
mod tests {
    use super::*;

    fn model_with(registry: &Registry) -> StateModel {
        // Deterministic in-memory state without touching the config dir.
        let switch = registry
            .services
            .iter()
            .map(|(sid, svc)| (sid.clone(), svc.locked || svc.default_on))
            .collect();
        StateModel {
            switch,
            state_path: std::env::temp_dir().join("cc-test-switches.json"),
        }
    }

    #[test]
    fn effective_respects_dependencies() {
        let reg = Registry::load().expect("registry loadable");
        let mut model = model_with(&reg);
        // Rev. 87: the monolith `web` was removed — `public-web` depends on `db`.
        model.switch.insert("public-web".into(), true);
        model.switch.insert("db".into(), false);
        assert!(!model.effective(&reg, "public-web"));
        model.switch.insert("db".into(), true);
        assert!(model.effective(&reg, "public-web"));
    }

    #[test]
    fn preset_core_only_keeps_core_ids() {
        let reg = Registry::load().expect("registry loadable");
        let mut model = model_with(&reg);
        model.preset(&reg, "core");
        assert_eq!(model.current_preset(&reg), "core");
        model.preset(&reg, "full");
        assert_eq!(model.current_preset(&reg), "full");
    }

    #[test]
    fn integrations_flags_include_core_keys() {
        let reg = Registry::load().expect("registry loadable");
        let model = model_with(&reg);
        let flags = model.integrations_flags(&reg);
        for key in ["ldap", "nextcloud", "payment_sim", "mail_sim", "llm", "office", "talk"] {
            assert!(flags.contains_key(key), "missing flag {key}");
        }
    }
}
