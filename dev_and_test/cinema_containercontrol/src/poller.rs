//! Status poller: one `docker ps -a` per cycle, single-flight, diff-friendly (Rev. 86).

use serde_json::Value;
use std::collections::{BTreeMap, HashMap};

use crate::paths;
use crate::registry::{Registry, Service};
use crate::transport::{strv, Transport};

/// Rev. 87: retired legacy containers that must never appear in the tree —
/// the monolith `web` and quick-dev stack entries were removed from the
/// registry; stale containers of an old checkout are skipped entirely.
const RETIRED_CONTAINERS: [&str; 4] = [
    "cinehaus-web",
    "cinehaus-quick-web",
    "cinehaus-quick-db",
    "cinehaus-quick-pma",
];

#[derive(Debug, Clone, Default)]
pub struct StatusSnapshot {
    pub states: HashMap<String, String>,
    pub health: HashMap<String, String>,
    pub endpoints: HashMap<String, String>,
    pub images: HashMap<String, String>,
    pub unassigned: Vec<Service>,
    pub running: usize,
    pub error: String,
    pub polled_at: f64,
}

#[derive(Debug, Clone)]
struct ContainerInfo {
    project: String,
    compose_service: String,
    state: String,
    health: String,
    image: String,
    ports: String,
    labels: HashMap<String, String>,
}

fn parse_labels(raw: &str) -> HashMap<String, String> {
    let mut labels = HashMap::new();
    for part in raw.split(',') {
        if let Some((key, value)) = part.split_once('=') {
            labels.insert(key.trim().to_string(), value.trim().to_string());
        }
    }
    labels
}

fn health_from_status(status: &str) -> String {
    let low = status.to_lowercase();
    if low.contains("(healthy)") {
        return "healthy".into();
    }
    if low.contains("(unhealthy)") {
        return "unhealthy".into();
    }
    if low.contains("(health: starting)") {
        return "starting".into();
    }
    String::new()
}

/// First published host port from the `docker ps` Ports text.
fn published_port(ports: &str) -> Option<u16> {
    for chunk in ports.split(',') {
        let chunk = chunk.trim();
        let Some((left, _right)) = chunk.split_once("->") else {
            continue;
        };
        let tail = left.rsplit(':').next().unwrap_or("");
        if let Ok(port) = tail.trim().parse::<u16>() {
            return Some(port);
        }
    }
    None
}

fn explain_error(rc: i32, out: &str) -> String {
    if rc == 127 {
        return "docker CLI not found in PATH — install Docker Engine.".into();
    }
    if out.to_lowercase().contains("permission denied") {
        return ("docker: permission denied — your user is not in the 'docker' group \
                 (sudo usermod -aG docker $USER, then log out and in again).")
            .into();
    }
    format!("'docker ps' failed (rc={rc}) — see the log pane.")
}

fn now_epoch() -> f64 {
    std::time::SystemTime::now()
        .duration_since(std::time::UNIX_EPOCH)
        .map(|d| d.as_secs_f64())
        .unwrap_or(0.0)
}

/// One status collection cycle (`docker ps -a --format '{{json .}}'`).
pub async fn collect_snapshot(registry: &Registry, transport: &Transport) -> StatusSnapshot {
    let res = transport
        .run(
            &strv(&["docker", "ps", "-a", "--format", "{{json .}}"]),
            25,
            Some(&paths::repo_root()),
        )
        .await;
    if res.rc != 0 {
        return StatusSnapshot {
            error: explain_error(res.rc, &res.out),
            polled_at: now_epoch(),
            ..Default::default()
        };
    }
    let mut infos: BTreeMap<String, ContainerInfo> = BTreeMap::new();
    for line in res.out.lines() {
        let line = line.trim();
        if !line.starts_with('{') {
            continue;
        }
        let Ok(raw) = serde_json::from_str::<Value>(line) else {
            continue;
        };
        let name = raw
            .get("Names")
            .and_then(Value::as_str)
            .unwrap_or("")
            .split(',')
            .next()
            .unwrap_or("")
            .trim()
            .trim_start_matches('/')
            .to_string();
        if name.is_empty() || RETIRED_CONTAINERS.contains(&name.as_str()) {
            continue;
        }
        let labels = parse_labels(raw.get("Labels").and_then(Value::as_str).unwrap_or(""));
        let project = labels
            .get("com.docker.compose.project")
            .cloned()
            .unwrap_or_default();
        if !registry.is_ours(&name, &project) {
            continue;
        }
        infos.insert(
            name.clone(),
            ContainerInfo {
                project,
                compose_service: labels
                    .get("com.docker.compose.service")
                    .cloned()
                    .unwrap_or_default(),
                state: raw
                    .get("State")
                    .and_then(Value::as_str)
                    .unwrap_or("unknown")
                    .to_lowercase(),
                health: health_from_status(raw.get("Status").and_then(Value::as_str).unwrap_or("")),
                image: raw
                    .get("Image")
                    .and_then(Value::as_str)
                    .unwrap_or("")
                    .to_string(),
                ports: raw
                    .get("Ports")
                    .and_then(Value::as_str)
                    .unwrap_or("")
                    .to_string(),
                labels,
            },
        );
    }
    build_snapshot(registry, infos)
}

/// Merge live container infos into the diff-friendly status snapshot.
fn build_snapshot(registry: &Registry, infos: BTreeMap<String, ContainerInfo>) -> StatusSnapshot {
    let mut states: HashMap<String, String> = HashMap::new();
    let mut health: HashMap<String, String> = HashMap::new();
    let mut endpoints: HashMap<String, String> = HashMap::new();
    let mut images: HashMap<String, String> = HashMap::new();
    let mut unassigned: Vec<Service> = Vec::new();
    for (name, info) in &infos {
        match registry.classify(name, &info.project, &info.compose_service) {
            None => {
                let pseudo = registry.make_unassigned(name, &info.labels);
                states.insert(
                    pseudo.id.clone(),
                    if info.state.is_empty() {
                        "unknown".to_string()
                    } else {
                        info.state.clone()
                    },
                );
                if !info.image.is_empty() {
                    images.insert(pseudo.id.clone(), info.image.clone());
                }
                unassigned.push(pseudo);
            }
            Some(svc) => {
                let sid = svc.id.clone();
                let previous = states.get(&sid).cloned();
                if previous.as_deref() == Some("running") || info.state == "running" {
                    states.insert(sid.clone(), "running".into());
                } else if previous.is_none() {
                    states.insert(
                        sid.clone(),
                        if info.state.is_empty() {
                            "unknown".to_string()
                        } else {
                            info.state.clone()
                        },
                    );
                }
                if !info.health.is_empty()
                    && (info.health == "unhealthy" || !health.contains_key(&sid))
                {
                    health.insert(sid.clone(), info.health.clone());
                }
                if !info.image.is_empty() {
                    images.insert(sid.clone(), info.image.clone());
                }
                if let Some(port) = published_port(&info.ports) {
                    if !endpoints.contains_key(&sid) {
                        let http = svc.endpoint.starts_with("http")
                            || svc.endpoint.starts_with("localhost")
                            || svc.endpoint.starts_with("127.");
                        endpoints.insert(
                            sid.clone(),
                            if http {
                                format!("http://localhost:{port}")
                            } else {
                                format!("localhost:{port}")
                            },
                        );
                    }
                }
            }
        }
    }
    let running = registry
        .services
        .keys()
        .filter(|sid| states.get(*sid).map(String::as_str) == Some("running"))
        .count();
    StatusSnapshot {
        states,
        health,
        endpoints,
        images,
        unassigned,
        running,
        error: String::new(),
        polled_at: now_epoch(),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn labels_parse_from_docker_text() {
        let labels = parse_labels("a=1, com.docker.compose.project=cinehaus-dev, b=x=y");
        assert_eq!(labels.get("a").map(String::as_str), Some("1"));
        assert_eq!(
            labels.get("com.docker.compose.project").map(String::as_str),
            Some("cinehaus-dev")
        );
        assert_eq!(labels.get("b").map(String::as_str), Some("x=y"));
    }

    #[test]
    fn health_and_port_parsers() {
        assert_eq!(health_from_status("Up 5 minutes (healthy)"), "healthy");
        assert_eq!(health_from_status("Up 1 minute (unhealthy)"), "unhealthy");
        assert_eq!(health_from_status("Up 1 minute (health: starting)"), "starting");
        assert_eq!(health_from_status("Exited (0) 3 seconds ago"), "");
        assert_eq!(published_port("0.0.0.0:8081->80/tcp"), Some(8081));
        assert_eq!(published_port("127.0.0.1:9033->9033/tcp, 127.0.0.1:9433->9433/tcp"), Some(9033));
        assert_eq!(published_port(""), None);
    }

    #[test]
    fn snapshot_merges_and_counts_running() {
        let reg = Registry::load().expect("registry loadable");
        let mut infos = BTreeMap::new();
        // Rev. 87: the monolith `cinehaus-web` was removed from the registry —
        // the split-stack public web container is the web target now.
        // Rev. 88: the live stack prefix is `cinemagsys-` (project cinemagsys-dev).
        infos.insert(
            "cinemagsys-public-web".to_string(),
            ContainerInfo {
                project: "cinemagsys-dev".into(),
                compose_service: "public-web".into(),
                state: "running".into(),
                health: "healthy".into(),
                image: "img".into(),
                ports: "127.0.0.1:8081->80/tcp".into(),
                labels: HashMap::new(),
            },
        );
        let snap = build_snapshot(&reg, infos);
        assert_eq!(snap.states.get("public-web").map(String::as_str), Some("running"));
        assert_eq!(snap.health.get("public-web").map(String::as_str), Some("healthy"));
        assert_eq!(
            snap.endpoints.get("public-web").map(String::as_str),
            Some("http://localhost:8081")
        );
        assert_eq!(snap.running, 1);
        assert!(snap.unassigned.is_empty());
    }
}
