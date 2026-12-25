//! Service hover tooltip text + on-demand stats sampling (Rev. 86).

use std::sync::atomic::Ordering;
use std::time::{Duration, Instant};

use crate::app::CinemaApp;
use crate::registry::Service;

impl CinemaApp {
    /// Rich hover tooltip text (image, ports, volumes, dependencies, stats).
    pub fn tooltip_text(&self, svc: &Service, state: &str, health: &str) -> String {
        let mut lines: Vec<String> = Vec::new();
        lines.push(format!("{}  ({})", svc.label, svc.id));
        if !svc.description.is_empty() {
            lines.push(svc.description.clone());
        }
        let image = self
            .snapshot
            .images
            .get(&svc.id)
            .cloned()
            .or_else(|| {
                if svc.image.is_empty() {
                    None
                } else {
                    Some(svc.image.clone())
                }
            })
            .unwrap_or_else(|| "—".into());
        lines.push(format!("Image: {image}"));
        lines.push(format!(
            "Ports / endpoint: {}",
            if svc.endpoint.is_empty() { "—" } else { &svc.endpoint }
        ));
        if !svc.volumes_text.is_empty() {
            lines.push(format!("Volumes: {}", svc.volumes_text));
        }
        if svc.depends_on.is_empty() {
            lines.push("Dependencies: none".into());
        } else {
            lines.push(format!("Depends on: {}", svc.depends_on.join(", ")));
        }
        match &svc.profile {
            Some(p) => lines.push(format!("Profile: {p}")),
            None => lines.push("Compose profile: none (core)".into()),
        }
        let mut state_line = format!("State: {state}");
        if !health.is_empty() {
            state_line.push_str(&format!(" ({health})"));
        }
        lines.push(state_line);
        if !svc.health_text.is_empty() {
            lines.push(format!("Healthcheck: {}", svc.health_text));
        }
        let stats = self.stats.lock().unwrap();
        let key = if svc.container_name.is_empty() {
            svc.id.clone()
        } else {
            svc.container_name.clone()
        };
        match stats.get(&key) {
            Some((cpu, mem)) => lines.push(format!("CPU: {cpu} · RAM: {mem}")),
            None => lines.push("CPU/RAM: open the tooltip again after stats load".into()),
        }
        lines.push(format!("Stack: {}", svc.stack));
        lines.join("\n")
    }

    /// On-demand `docker stats --no-stream` when a tooltip asked for stats
    /// (cached for 10 s — no permanent sampler task).
    pub fn maybe_spawn_stats(&mut self) {
        if !self.want_stats {
            return;
        }
        self.want_stats = false;
        if self.stats_busy.load(Ordering::Relaxed) {
            return;
        }
        let fresh = self
            .stats_at
            .lock()
            .unwrap()
            .map(|t| t.elapsed() < Duration::from_secs(10))
            .unwrap_or(false);
        if fresh {
            return;
        }
        self.stats_busy.store(true, Ordering::Relaxed);
        let transport = self.current_transport();
        let stats = self.stats.clone();
        let stats_at = self.stats_at.clone();
        let busy = self.stats_busy.clone();
        self.rt.spawn(async move {
            let res = transport
                .run(
                    &crate::transport::strv(&[
                        "docker",
                        "stats",
                        "--no-stream",
                        "--format",
                        "{{json .}}",
                    ]),
                    25,
                    Some(&crate::paths::repo_root()),
                )
                .await;
            if res.rc == 0 {
                let mut parsed: std::collections::HashMap<String, (String, String)> =
                    std::collections::HashMap::new();
                for line in res.out.lines() {
                    let line = line.trim();
                    if !line.starts_with('{') {
                        continue;
                    }
                    if let Ok(raw) = serde_json::from_str::<serde_json::Value>(line) {
                        let name = raw
                            .get("Name")
                            .and_then(|v| v.as_str())
                            .unwrap_or("")
                            .trim_start_matches('/')
                            .to_string();
                        if name.is_empty() {
                            continue;
                        }
                        let cpu = raw
                            .get("CPUPerc")
                            .and_then(|v| v.as_str())
                            .unwrap_or("")
                            .to_string();
                        let mem = format!(
                            "{} ({})",
                            raw.get("MemUsage").and_then(|v| v.as_str()).unwrap_or(""),
                            raw.get("MemPerc").and_then(|v| v.as_str()).unwrap_or("")
                        );
                        parsed.insert(name, (cpu, mem));
                    }
                }
                *stats.lock().unwrap() = parsed;
                *stats_at.lock().unwrap() = Some(Instant::now());
            }
            busy.store(false, Ordering::Relaxed);
        });
    }
}
