//! Chaos scenario triggers + Quick Launch targets (Rev. 86).
//!
//! Headless-safe: data + HTTP helpers work without the GUI. Every trigger
//! POSTs a JSON event to a simulator from the fleet (ports 9000-9033).

use serde_json::Value;
use std::time::Duration;

use crate::mini_http::post_json;
use crate::registry::Registry;

pub const CHAOS: &str = "http://127.0.0.1:9025";
const TSE: &str = "http://127.0.0.1:9006";
const RACE: &str = "http://127.0.0.1:9012";
const SEPA: &str = "http://127.0.0.1:9013";
const SPLIT: &str = "http://127.0.0.1:9028";
const BOT: &str = "http://127.0.0.1:9027";
const TURNSTILE: &str = "http://127.0.0.1:9016";
const DISPENSER: &str = "http://127.0.0.1:9031";

#[derive(Clone)]
pub struct Scenario {
    pub name: &'static str,
    pub base: &'static str,
    pub path: &'static str,
    pub payload: Value,
}

fn sc(name: &'static str, base: &'static str, payload: Value) -> Scenario {
    Scenario {
        name,
        base,
        path: "/event",
        payload,
    }
}

/// Scenario groups (name, triggers) — same catalogue as the Python tools_scenarios.
pub fn scenario_groups() -> Vec<(&'static str, Vec<Scenario>)> {
    vec![
        (
            "Hardware Failure",
            vec![
                sc(
                    "Projector crash (hall 1-4)",
                    CHAOS,
                    serde_json::json!({"event": "projector_crash", "extra": {"halls": [1, 2, 3, 4]}}),
                ),
                sc(
                    "AC failure 30 C",
                    CHAOS,
                    serde_json::json!({"event": "ac_failure", "extra": {"target_temp": 30}}),
                ),
                sc(
                    "Seat contamination row 4",
                    CHAOS,
                    serde_json::json!({"event": "seat_contamination", "extra": {"row": 4}}),
                ),
                sc("KDM expiry", CHAOS, serde_json::json!({"event": "kdm_expiry"})),
                sc("POS printer paper-out", TSE, serde_json::json!({"event": "paper_out"})),
            ],
        ),
        (
            "Environmental",
            vec![
                sc(
                    "Temperature override 30 C",
                    CHAOS,
                    serde_json::json!({"event": "override", "extra": {"temperature": 30}}),
                ),
                sc(
                    "CO2 override 1600 ppm",
                    CHAOS,
                    serde_json::json!({"event": "override", "extra": {"co2": 1600}}),
                ),
                sc("Dispenser drain", DISPENSER, serde_json::json!({"event": "drain"})),
            ],
        ),
        (
            "Payment",
            vec![
                sc("Payment webhook race", RACE, serde_json::json!({"event": "webhook_race"})),
                sc("SEPA payout", SEPA, serde_json::json!({"event": "payout"})),
                sc("Split-brain conflict", SPLIT, serde_json::json!({"event": "split_brain"})),
            ],
        ),
        (
            "Crowd",
            vec![
                sc(
                    "Ticket rush (1,000 users)",
                    BOT,
                    serde_json::json!({"event": "ticket_rush", "extra": {"users": 1000}}),
                ),
                sc("Turnstile burst", TURNSTILE, serde_json::json!({"event": "turnstile_burst"})),
            ],
        ),
        (
            "Network",
            vec![
                sc(
                    "MQTT bus offline hint",
                    CHAOS,
                    serde_json::json!({"event": "mqtt_offline_hint"}),
                ),
                sc("Offline POS toggle", SPLIT, serde_json::json!({"event": "offline_pos"})),
            ],
        ),
    ]
}

/// POST one trigger; returns (ok, detail). Never panics.
pub fn fire(scenario: &Scenario) -> (bool, String) {
    post_json(scenario.base, scenario.path, &scenario.payload, Duration::from_secs(3))
}

/// Clear all injected state (POST /reset on the chaos engine).
pub fn chaos_reset() -> (bool, String) {
    post_json(CHAOS, "/reset", &serde_json::json!({}), Duration::from_secs(3))
}

pub const UI_TARGETS: [(&str, &str); 12] = [
    // Rev. 87: split-stack ports — every UI has its own container/port now.
    ("CINEHAUS Website", "http://localhost:8081/"),
    ("Admin Suite", "http://localhost:8098/"),
    ("POS / Kassensystem", "http://localhost:8099/"),
    ("Cinema Control Center", "http://localhost:8100/"),
    ("Nextcloud", "http://localhost:8080"),
    ("phpLDAPadmin", "http://localhost:8085"),
    ("phpMyAdmin", "http://localhost:8082"),
    ("Dolibarr ERP", "http://localhost:8092"),
    ("Invoice Ninja", "http://localhost:8093"),
    ("Dozzle Logs", "http://localhost:8095"),
    ("Authentik SSO", "http://localhost:9000"),
    ("POS Payment Simulator", "http://localhost:9090/health"),
];

/// (label, /state URL) for every simulator with a loopback endpoint.
pub fn sim_targets(registry: &Registry) -> Vec<(String, String)> {
    let mut out: Vec<(String, String)> = Vec::new();
    for svc in registry.services.values() {
        if svc.stack != "sim" {
            continue;
        }
        let endpoint = svc.endpoint.split(' ').next().unwrap_or("");
        if endpoint.starts_with("http") {
            out.push((
                svc.label.clone(),
                format!("{}/state", endpoint.trim_end_matches('/')),
            ));
        } else if endpoint.starts_with("localhost:") {
            out.push((svc.label.clone(), format!("http://{endpoint}/state")));
        }
    }
    out
}

pub fn all_targets(registry: &Registry) -> Vec<(String, String)> {
    let mut out: Vec<(String, String)> = UI_TARGETS
        .iter()
        .map(|(l, u)| (l.to_string(), u.to_string()))
        .collect();
    out.extend(sim_targets(registry));
    out
}

/// Open the URL in the host browser; never panics.
pub fn open_url(url: &str) -> bool {
    #[cfg(target_os = "linux")]
    let result = std::process::Command::new("xdg-open").arg(url).spawn();
    #[cfg(target_os = "macos")]
    let result = std::process::Command::new("open").arg(url).spawn();
    #[cfg(target_os = "windows")]
    let result = std::process::Command::new("cmd")
        .args(["/C", "start", "", url])
        .spawn();
    result.is_ok()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn scenario_catalogue_covers_required_groups() {
        let groups = scenario_groups();
        let names: Vec<&str> = groups.iter().map(|(g, _)| *g).collect();
        for expected in ["Hardware Failure", "Environmental", "Payment", "Crowd", "Network"] {
            assert!(names.contains(&expected), "missing group {expected}");
        }
        let total: usize = groups.iter().map(|(_, items)| items.len()).sum();
        assert_eq!(total, 15); // 15 chaos triggers
    }

    #[test]
    fn sim_targets_derived_from_registry() {
        let reg = Registry::load().expect("registry loadable");
        let targets = sim_targets(&reg);
        assert!(!targets.is_empty());
        assert!(targets.iter().all(|(_, url)| url.ends_with("/state")));
    }
}
