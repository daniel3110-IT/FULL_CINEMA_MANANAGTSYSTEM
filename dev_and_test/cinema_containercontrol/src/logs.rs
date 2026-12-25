//! Log pipeline: bounded buffer, log command builder, search/level filter (Rev. 86).
//!
//! Producers (stream readers, actions, tools) push plain text into one bounded
//! pipeline; the UI tick drains a batch per frame — never one insert per line.

use regex::Regex;
use std::collections::{HashMap, VecDeque};
use std::path::PathBuf;
use std::sync::{Mutex, OnceLock};

use crate::paths;
use crate::registry::Registry;
use crate::transport::{compose_argv, compose_env_file_for, compose_files_for};

pub const LOG_QUEUE_LIMIT: usize = 6000;
pub const LOG_FLUSH_LINES: usize = 250;
pub const LOG_MAX_LINES: usize = 5000;
pub const TAIL_CHOICES: [&str; 4] = ["100", "200", "500", "All"];
pub const LEVEL_CHOICES: [&str; 4] = ["All", "Error", "Warn", "Info"];

struct PipeInner {
    lines: VecDeque<String>,
    dropped: usize,
}

/// Thread-safe, bounded log sink with drop-oldest semantics.
pub struct LogPipeline {
    inner: Mutex<PipeInner>,
    limit: usize,
}

impl Default for LogPipeline {
    fn default() -> Self {
        Self::new()
    }
}

impl LogPipeline {
    pub fn new() -> Self {
        Self {
            inner: Mutex::new(PipeInner {
                lines: VecDeque::new(),
                dropped: 0,
            }),
            limit: LOG_QUEUE_LIMIT,
        }
    }

    pub fn push(&self, text: &str) {
        if text.is_empty() {
            return;
        }
        let mut inner = self.inner.lock().unwrap();
        for line in text.lines() {
            if inner.lines.len() >= self.limit {
                inner.lines.pop_front();
                inner.dropped += 1;
            }
            inner.lines.push_back(line.to_string());
        }
    }

    /// Drain up to `limit` lines; prepends a drop notice when lines were lost.
    pub fn drain_batch(&self, limit: usize) -> Vec<String> {
        let mut inner = self.inner.lock().unwrap();
        let mut out: Vec<String> = Vec::new();
        let dropped = std::mem::take(&mut inner.dropped);
        if dropped > 0 {
            out.push(format!("[ui] {dropped} log line(s) dropped (ui too slow)"));
        }
        while out.len() < limit {
            match inner.lines.pop_front() {
                Some(line) => out.push(line),
                None => break,
            }
        }
        out
    }
}

fn level_regex(level: &str) -> Option<&'static Regex> {
    static ERROR: OnceLock<Regex> = OnceLock::new();
    static WARN: OnceLock<Regex> = OnceLock::new();
    static INFO: OnceLock<Regex> = OnceLock::new();
    match level {
        "Error" => Some(ERROR.get_or_init(|| {
            Regex::new(r"(?i)\b(error|fatal|critical|exception|traceback|fail(ed|ure)?)\b").unwrap()
        })),
        "Warn" => Some(WARN.get_or_init(|| {
            Regex::new(r"(?i)\b(warn(ing)?|deprecat|retry|timeout)\b").unwrap()
        })),
        "Info" => Some(INFO.get_or_init(|| {
            Regex::new(r"(?i)\b(info|notice|started|listening|ready)\b").unwrap()
        })),
        _ => None,
    }
}

/// Client-side search + level filter (empty query / "All" = pass-through).
pub fn filter_lines(lines: &[String], query: &str, level: &str) -> Vec<String> {
    let q = query.trim().to_lowercase();
    let pattern = level_regex(level);
    lines
        .iter()
        .filter(|line| {
            if !q.is_empty() && !line.to_lowercase().contains(&q) {
                return false;
            }
            if let Some(re) = pattern {
                if !re.is_match(line) {
                    return false;
                }
            }
            true
        })
        .cloned()
        .collect()
}

/// [(argv, cwd)] per stack group for the selected log sources.
pub fn build_log_commands(
    registry: &Registry,
    sids: &[String],
    tail: u32,
    follow: bool,
) -> Vec<(Vec<String>, PathBuf)> {
    let mut groups: HashMap<String, Vec<String>> = HashMap::new();
    for sid in sids {
        if let Some(svc) = registry.services.get(sid) {
            groups.entry(svc.stack.clone()).or_default().push(sid.clone());
        }
    }
    let mut commands: Vec<(Vec<String>, PathBuf)> = Vec::new();
    let mut flags: Vec<String> = vec!["--no-color".into()];
    if tail > 0 {
        flags.push("--tail".into());
        flags.push(tail.to_string());
    }
    if follow {
        flags.push("-f".into());
    }
    let mut dev_sids = groups.remove("dev").unwrap_or_default();
    dev_sids.extend(groups.remove("sim").unwrap_or_default());
    if !dev_sids.is_empty() {
        let (files, cwd) = compose_files_for("dev");
        let mut args = vec!["logs".to_string()];
        args.extend(flags.iter().cloned());
        args.extend(
            dev_sids
                .iter()
                .filter_map(|s| registry.services.get(s))
                .map(|s| s.compose_service_name().to_string()),
        );
        commands.push((compose_argv(&files, Some(&paths::dev_env_file()), &args), cwd));
    }
    #[allow(clippy::single_element_loop)]
    for stack in ["quickdev"] {
        if let Some(ids) = groups.remove(stack) {
            let (files, cwd) = compose_files_for(stack);
            let mut args = vec!["logs".to_string()];
            args.extend(flags.iter().cloned());
            args.extend(
                ids.iter()
                    .filter_map(|s| registry.services.get(s))
                    .map(|s| s.compose_service_name().to_string()),
            );
            commands.push((compose_argv(&files, Some(&compose_env_file_for(stack)), &args), cwd));
        }
    }
    for sid in groups.get("host-sim").cloned().unwrap_or_default() {
        if let Some(svc) = registry.services.get(&sid) {
            let mut names: Vec<String> = Vec::new();
            if !svc.container_name.is_empty() {
                names.push(svc.container_name.clone());
            }
            names.extend(svc.extra_containers.iter().cloned());
            for name in names {
                let mut argv = vec!["docker".to_string(), "logs".to_string()];
                argv.extend(flags.iter().cloned());
                argv.push(name);
                commands.push((argv, paths::repo_root()));
            }
        }
    }
    commands
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn pipeline_roundtrip() {
        let pipe = LogPipeline::new();
        pipe.push("alpha\nbeta\n");
        let batch = pipe.drain_batch(10);
        assert_eq!(batch, vec!["alpha", "beta"]);
        assert!(pipe.drain_batch(10).is_empty());
    }

    #[test]
    fn filter_by_query_and_level() {
        let lines = vec![
            "INFO started listening".to_string(),
            "ERROR failed to connect".to_string(),
            "warn retry scheduled".to_string(),
            "plain line".to_string(),
        ];
        assert_eq!(filter_lines(&lines, "", "All").len(), 4);
        assert_eq!(filter_lines(&lines, "", "Error").len(), 1);
        assert_eq!(filter_lines(&lines, "", "Warn").len(), 1);
        assert_eq!(filter_lines(&lines, "info", "All").len(), 1);
        assert_eq!(filter_lines(&lines, "retry", "Warn").len(), 1);
    }

    #[test]
    fn log_commands_for_dev_stack_use_compose() {
        let reg = Registry::load().expect("registry loadable");
        // Rev. 87: the monolith `web` was removed — `db` is a stable dev-stack target.
        let cmds = build_log_commands(&reg, &["db".to_string()], 100, false);
        assert_eq!(cmds.len(), 1);
        let (argv, _cwd) = &cmds[0];
        assert_eq!(argv[0], "docker");
        assert_eq!(argv[1], "compose");
        assert!(argv.contains(&"logs".to_string()));
        assert!(argv.contains(&"--tail".to_string()));
        assert!(argv.contains(&"db".to_string()));
    }
}
