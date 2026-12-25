//! Headless-safe helpers: POS simulation, SSO bridge, connection tests, IAM sync (Rev. 86).
//!
//! Every file path comes from paths.rs (canonical dev_and_test/simulations/
//! pos_terminal_state.json and dev_and_test/docker_containers/integrations.json).

use chrono::Local;
use serde_json::Value;
use std::collections::HashMap;
use std::time::Duration;

use crate::logs::LogPipeline;
use crate::mini_http::probe_url;
use crate::paths;
use crate::registry::Registry;
use crate::state_model::{self, StateModel};
use crate::transport::{is_local, strv, Transport};

pub fn pos_outcomes(kind: &str) -> &'static [&'static str] {
    match kind {
        "karte" => &["ok", "reject", "timeout"],
        "bar" => &["ok", "reject"],
        _ => &[],
    }
}

fn pos_state() -> HashMap<String, String> {
    let mut state: HashMap<String, String> = HashMap::new();
    state.insert("karte".into(), "ok".into());
    state.insert("bar".into(), "ok".into());
    let Ok(text) = std::fs::read_to_string(paths::pos_state_file()) else {
        return state;
    };
    let Ok(data) = serde_json::from_str::<Value>(&text) else {
        return state;
    };
    for kind in ["karte", "bar"] {
        if let Some(value) = data.get(kind).and_then(Value::as_str) {
            if pos_outcomes(kind).contains(&value) {
                state.insert(kind.to_string(), value.to_string());
            }
        }
    }
    state
}

/// Current simulated outcome for 'karte' or 'bar'.
pub fn pos_read(kind: &str) -> String {
    pos_state()
        .get(kind)
        .cloned()
        .unwrap_or_else(|| "ok".to_string())
}

/// Atomically write one simulated outcome to the CANONICAL state file.
pub fn pos_write(outcome: &str, kind: &str) -> bool {
    if !pos_outcomes(kind).contains(&outcome) {
        return false;
    }
    let target = paths::pos_state_file();
    let mut map = pos_state();
    map.insert(kind.to_string(), outcome.to_string());
    map.insert(
        "updated".to_string(),
        Local::now().format("%Y-%m-%dT%H:%M:%S").to_string(),
    );
    if let Some(parent) = target.parent() {
        if std::fs::create_dir_all(parent).is_err() {
            return false;
        }
    }
    let tmp = target.with_extension("json.tmp");
    let payload = serde_json::to_string(&map).unwrap_or_default();
    if std::fs::write(&tmp, payload).is_err() {
        return false;
    }
    std::fs::rename(&tmp, &target).is_ok()
}

/// Value of KEY=… in dev_and_test/docker_containers/.env ('' when missing).
pub fn env_value(key: &str) -> String {
    let Ok(text) = std::fs::read_to_string(paths::dev_env_file()) else {
        return String::new();
    };
    let prefix = format!("{key}=");
    for line in text.lines() {
        let trimmed = line.trim();
        if trimmed.starts_with(&prefix) {
            return trimmed
                .split_once('=')
                .map(|(_, v)| v.trim().trim_matches('"').trim_matches('\'').to_string())
                .unwrap_or_default();
        }
    }
    String::new()
}

pub fn sso_flag_read() -> bool {
    state_model::read_integration_flag("sso")
}

pub fn sso_flag_write(enabled: bool) -> bool {
    state_model::set_integration_flag("sso", enabled)
}

pub fn sso_secret_present() -> bool {
    env_value("CINEHAUS_SSO_SECRET").len() >= 16
}

pub fn sso_verify_text() -> String {
    let flag = if sso_flag_read() { "ON" } else { "OFF" };
    let secret = if sso_secret_present() {
        "set".to_string()
    } else {
        "MISSING (CINEHAUS_SSO_SECRET)".to_string()
    };
    let handoff = if env_value("CINEHAUS_SSO_HANDOFF_URL").is_empty() {
        "not configured"
    } else {
        "configured"
    };
    format!("SSO flag: {flag}  |  secret: {secret}  |  handoff: {handoff}")
}

fn probe_blocking(url: String) -> bool {
    probe_url(&url, Duration::from_secs(3))
}

/// Probe only EFFECTIVE rows; URL probes run for the local profile only.
pub async fn connection_tests(
    transport: &Transport,
    model: &StateModel,
    registry: &Registry,
) -> Vec<(String, bool)> {
    let mut results: Vec<(String, bool)> = Vec::new();
    let eff = |sid: &str| model.effective(registry, sid);
    if is_local(transport) {
        let mut checks: Vec<(&str, String)> = Vec::new();
        // Rev. 87: the monolith `web` was removed — probe the split containers.
        if eff("public-web") {
            checks.push(("Public Web (:8081)", "http://127.0.0.1:8081/".into()));
        }
        if eff("admin-suite") {
            checks.push(("Admin Suite (:8098)", "http://127.0.0.1:8098/".into()));
        }
        if eff("pos-kiosk") {
            checks.push(("POS Kiosk (:8099)", "http://127.0.0.1:8099/".into()));
        }
        if eff("cinema-control") {
            checks.push(("CinemaControl (:8100)", "http://127.0.0.1:8100/".into()));
        }
        if eff("nextcloud") {
            checks.push(("Nextcloud (:8080)", "http://127.0.0.1:8080/".into()));
        }
        if eff("public-web") && eff("ldap") {
            checks.push((
                "SSO status endpoint",
                "http://127.0.0.1:8081/index.php?seite=sso&aktion=status".into(),
            ));
        }
        if eff("sim-payment") {
            checks.push(("paypal sim (:8181)", "http://127.0.0.1:8181/".into()));
        }
        if eff("sim-mail") {
            checks.push(("mail sim (:8184)", "http://127.0.0.1:8184/".into()));
        }
        if eff("stalwart-mail") {
            checks.push(("Stalwart Web Admin (:8091)", "http://127.0.0.1:8091/".into()));
        }
        for (name, url) in checks {
            let ok = tokio::task::spawn_blocking(move || probe_blocking(url))
                .await
                .unwrap_or(false);
            results.push((name.to_string(), ok));
        }
    }
    // Rev. 87: exec into a split-stack app container (the monolith `web` is gone).
    let probe_ct = if eff("public-web") {
        "cinemagsys-public-web"
    } else if eff("admin-suite") {
        "cinemagsys-admin-suite"
    } else if eff("pos-kiosk") {
        "cinemagsys-pos-kiosk"
    } else if eff("cinema-control") {
        "cinemagsys-cinema-control"
    } else {
        "cinemagsys-core-api"
    };
    if eff("ldap") {
        let res = transport
            .run(
                &strv(&[
                    "docker", "exec", probe_ct, "bash", "-c",
                    "exec 3<>/dev/tcp/ldap/389 && echo ok",
                ]),
                15,
                Some(&paths::repo_root()),
            )
            .await;
        results.push((format!("{probe_ct} -> LDAP :389"), res.rc == 0));
    }
    if eff("db") {
        let res = transport
            .run(
                &strv(&[
                    "docker", "exec", probe_ct, "bash", "-c",
                    "exec 3<>/dev/tcp/db/3306 && echo ok",
                ]),
                15,
                Some(&paths::repo_root()),
            )
            .await;
        results.push((format!("{probe_ct} -> MariaDB :3306"), res.rc == 0));
    }
    results
}

/// IAM pull: LDAP groups -> MitarbeiterRolle (cli/iam_sync.php --pull).
pub async fn iam_sync(transport: &Transport, log: &LogPipeline) -> i32 {
    // Rev. 87: run the IAM pull in a split-stack app container (monolith `web` removed).
    let res = transport
        .run(
            &strv(&["docker", "exec", "cinemagsys-admin-suite", "php", "cli/iam_sync.php", "--pull"]),
            300,
            Some(&paths::repo_root()),
        )
        .await;
    log.push(&format!(
        "\n--- IAM sync --pull (rc={}) ---\n{}\n",
        res.rc, res.out
    ));
    res.rc
}

pub const SEED_TARGETS: [u32; 4] = [5000, 6000, 7000, 8000];
pub const SEED_MODULES: [&str; 5] = ["customers", "staff", "catalog", "concessions", "erp"];

/// docker exec argv for one seed run. mode: 'run' | 'dry-run' | 'reset'.
pub fn seeds_build_argv(mode: &str, target: u32, modules: &[String]) -> Vec<String> {
    let mut argv = vec![
        "docker".to_string(),
        "exec".into(),
        // Rev. 87: split-stack app container (the monolith `web` was removed).
        "cinemagsys-admin-suite".into(),
        "php".into(),
        "cli/seed_massive.php".into(),
        format!("--target={target}"),
    ];
    if !modules.is_empty() {
        argv.push(format!("--only={}", modules.join(",")));
    }
    if mode == "dry-run" {
        argv.push("--dry-run".into());
    }
    if mode == "reset" {
        argv.push("--reset".into());
    }
    argv
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn outcomes_match_contract() {
        assert_eq!(pos_outcomes("bar"), &["ok", "reject"]);
        assert_eq!(pos_outcomes("karte"), &["ok", "reject", "timeout"]);
        assert!(pos_outcomes("other").is_empty());
    }

    #[test]
    fn seeds_argv_includes_mode_flags() {
        let argv = seeds_build_argv("dry-run", 5000, &["customers".to_string()]);
        assert!(argv.contains(&"--target=5000".to_string()));
        assert!(argv.contains(&"--only=customers".to_string()));
        assert!(argv.contains(&"--dry-run".to_string()));
        let reset = seeds_build_argv("reset", 6000, &[]);
        assert!(reset.contains(&"--reset".to_string()));
        assert!(!reset.iter().any(|a| a.starts_with("--only")));
    }
}
