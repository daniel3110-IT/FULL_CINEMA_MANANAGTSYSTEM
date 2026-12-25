//! Registry <-> compose drift audit and `--sync-registry` adoption (Rev. 86).
//!
//! Never modifies the compose files. `adopt()` appends missing compose services
//! to container_registry.json so newly added containers become first-class
//! registry entries (until then they show up under "Unassigned / New").

use serde_json::Value;
use std::path::PathBuf;

use crate::paths;
use crate::registry::Registry;
use crate::transport::Transport;

// Rev. 87: the 5 apps-split services were merged into docker-compose.yml
// (project cinemagsys-dev) — no separate "apps" bundle/project anymore.
const PROJECTS: [(&str, &str); 2] = [
    ("dev", "cinemagsys-dev"),
    ("sim", "cinemagsys-dev"),
];
const COMPOSE_FILES: [(&str, &str); 2] = [
    ("dev", "docker-compose.yml"),
    ("sim", "docker-compose.sim.yml"),
];
/// Rev. 87: legacy services that stay in the compose files but were removed
/// from the registry on purpose — the monolith `web` was replaced by the
/// 5-container apps split (public-web/admin-suite/pos-kiosk/cinema-control +
/// core-api). The drift audit ignores them so `--sync-registry --write` can
/// never re-adopt them.
const IGNORED_SERVICES: [&str; 1] = ["web"];
const KEYWORDS: [(&str, &str, &str); 10] = [
    ("sim", "simulation", "sim_data"),
    ("db", "core", "databases"),
    ("sql", "core", "databases"),
    ("redis", "core", "caching_bus"),
    ("ldap", "core", "identity_sso"),
    ("auth", "core", "identity_sso"),
    ("mail", "management", "mail_groupware"),
    ("web", "core", "web_app"),
    ("api", "core", "api_gateway"),
    ("admin", "management", "admin_uis"),
];

pub struct StackBundle {
    pub stack: String,
    pub files: Vec<String>,
    pub cwd: PathBuf,
}

#[derive(Debug, Default)]
pub struct DriftReport {
    pub stack: String,
    pub missing_in_registry: Vec<String>,
    pub missing_in_compose: Vec<String>,
}

impl DriftReport {
    pub fn clean(&self) -> bool {
        self.missing_in_registry.is_empty() && self.missing_in_compose.is_empty()
    }
}

/// Compose bundles present in this checkout.
pub fn bundles() -> Vec<StackBundle> {
    let mut result = vec![StackBundle {
        stack: "dev".into(),
        files: vec!["docker-compose.yml".into()],
        cwd: paths::compose_dir(),
    }];
    if paths::compose_dir().join("docker-compose.sim.yml").is_file() {
        result.push(StackBundle {
            stack: "sim".into(),
            files: vec!["docker-compose.sim.yml".into()],
            cwd: paths::compose_dir(),
        });
    }
    // Rev. 87: the apps-split services now live in docker-compose.yml (dev
    // bundle); the obsolete quick-dev stack is no longer audited either.
    result
}

fn valid_service_name(name: &str) -> bool {
    let mut chars = name.chars();
    match chars.next() {
        Some(c) if c.is_ascii_alphanumeric() => {}
        _ => return false,
    }
    chars.all(|c| c.is_ascii_alphanumeric() || c == '_' || c == '.' || c == '-')
}

async fn compose_service_names(
    transport: &Transport,
    files: &[String],
    cwd: &std::path::Path,
    stack: &str,
) -> (i32, Vec<String>, String) {
    let mut argv = vec!["docker".to_string(), "compose".to_string()];
    // Rev. 87: explicit --env-file so interpolation never depends on the cwd.
    argv.push("--env-file".into());
    argv.push(crate::transport::compose_env_file_for(stack).display().to_string());
    for name in files {
        argv.push("-f".into());
        argv.push(name.clone());
    }
    argv.push("config".into());
    argv.push("--services".into());
    let res = transport.run(&argv, 60, Some(cwd)).await;
    if res.rc != 0 {
        return (res.rc, Vec::new(), res.out);
    }
    let names: Vec<String> = res
        .out
        .lines()
        .map(|l| l.trim().to_string())
        .filter(|l| !l.is_empty() && valid_service_name(l))
        .collect();
    (0, names, res.out)
}

pub async fn audit(registry: &Registry, transport: &Transport) -> Vec<DriftReport> {
    let mut reports: Vec<DriftReport> = Vec::new();
    for bundle in bundles() {
        let (rc, names, out) =
            compose_service_names(transport, &bundle.files, &bundle.cwd, &bundle.stack).await;
        if rc != 0 {
            let short: String = out.chars().take(80).collect();
            reports.push(DriftReport {
                stack: bundle.stack,
                missing_in_registry: vec![format!("!compose unavailable rc={rc}: {short}")],
                missing_in_compose: Vec::new(),
            });
            continue;
        }
        let registered: std::collections::HashSet<&str> = registry
            .services
            .values()
            .filter(|svc| svc.stack == bundle.stack)
            .map(|svc| svc.compose_service_name())
            .collect();
        let names_set: std::collections::HashSet<&str> =
            names.iter().map(String::as_str).collect();
        let mut missing_in_registry: Vec<String> = names_set
            .difference(&registered)
            .map(|s| s.to_string())
            .filter(|s| !IGNORED_SERVICES.contains(&s.as_str()))
            .collect();
        let mut missing_in_compose: Vec<String> = registered
            .difference(&names_set)
            .map(|s| s.to_string())
            .collect();
        missing_in_registry.sort();
        missing_in_compose.sort();
        reports.push(DriftReport {
            stack: bundle.stack,
            missing_in_registry,
            missing_in_compose,
        });
    }
    reports
}

/// Heuristic placement for a newly discovered compose service.
pub fn guess_group(service: &str) -> (String, String) {
    let low = service.to_lowercase();
    for (keyword, group, subgroup) in KEYWORDS {
        if low.contains(keyword) {
            return (group.to_string(), subgroup.to_string());
        }
    }
    ("unassigned".to_string(), "new".to_string())
}

fn lookup<'a>(table: &'a [(&'a str, &'a str)], key: &str, fallback: &'a str) -> &'a str {
    table
        .iter()
        .find(|(k, _)| *k == key)
        .map(|(_, v)| *v)
        .unwrap_or(fallback)
}

pub fn suggest_entry(service: &str, stack: &str) -> Value {
    let (group, subgroup) = guess_group(service);
    serde_json::json!({
        "id": service,
        "label": service,
        "description": "Auto-added by --sync-registry — refine label/description",
        "group": group,
        "subgroup": subgroup,
        "stack": stack,
        "project": lookup(&PROJECTS, stack, "cinemagsys-dev"),
        "compose_file": lookup(&COMPOSE_FILES, stack, "docker-compose.yml"),
        "container_name": "",
        "profile": Value::Null,
        "tier": "tool",
        "default_on": false,
        "depends_on": [],
        "endpoint": "",
    })
}

/// Append missing compose services to container_registry.json. Returns ids.
pub fn adopt(registry: &Registry, reports: &[DriftReport]) -> Vec<String> {
    let target = registry.path.clone();
    let Ok(text) = std::fs::read_to_string(&target) else {
        return Vec::new();
    };
    let Ok(mut raw) = serde_json::from_str::<Value>(&text) else {
        return Vec::new();
    };
    let mut existing: std::collections::HashSet<String> = raw
        .get("services")
        .and_then(Value::as_array)
        .map(|arr| {
            arr.iter()
                .filter_map(|s| s.get("id").and_then(Value::as_str))
                .map(|s| s.to_string())
                .collect()
        })
        .unwrap_or_default();
    let mut added: Vec<String> = Vec::new();
    for report in reports {
        for service in &report.missing_in_registry {
            if !valid_service_name(service) || existing.contains(service) {
                continue;
            }
            let entry = suggest_entry(service, &report.stack);
            if let Some(arr) = raw.get_mut("services").and_then(Value::as_array_mut) {
                arr.push(entry);
                existing.insert(service.clone());
                added.push(service.clone());
            }
        }
    }
    if !added.is_empty() {
        let tmp = target.with_extension("tmp");
        let text = serde_json::to_string_pretty(&raw).unwrap_or_default() + "\n";
        if std::fs::write(&tmp, text).is_ok() {
            let _ = std::fs::rename(&tmp, &target);
        }
    }
    added
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn guess_group_heuristics() {
        assert_eq!(guess_group("sim-payment"), ("simulation".into(), "sim_data".into()));
        assert_eq!(guess_group("redis"), ("core".into(), "caching_bus".into()));
        assert_eq!(guess_group("ldap"), ("core".into(), "identity_sso".into()));
        assert_eq!(guess_group("mystery"), ("unassigned".into(), "new".into()));
    }

    #[test]
    fn service_name_validation() {
        assert!(valid_service_name("web"));
        assert!(valid_service_name("sim-payment_1"));
        assert!(!valid_service_name(""));
        assert!(!valid_service_name("-bad"));
        assert!(!valid_service_name("has space"));
    }

    #[test]
    fn suggest_entry_has_expected_fields() {
        let entry = suggest_entry("new-svc", "dev");
        assert_eq!(entry["id"], "new-svc");
        assert_eq!(entry["project"], "cinemagsys-dev");
        assert_eq!(entry["default_on"], false);
        assert_eq!(entry["profile"], Value::Null);
    }
}
