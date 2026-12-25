//! Transport layer — local docker CLI, SSH exec, Docker context, TCP+TLS (Rev. 86).
//!
//! Stdlib-grade: tokio subprocess + shell quoting. Never imports a docker SDK
//! and never touches the Docker socket path.

use std::collections::HashMap;
use std::path::{Path, PathBuf};
use std::process::Stdio;
use std::time::Duration;

use tokio::process::Command;

use crate::paths;
use crate::profiles::{expand_home, ConnectionProfile};

#[derive(Debug, Clone, Default)]
pub struct RunResult {
    pub rc: i32,
    pub out: String,
}

/// Subprocess bridge for one execution target.
#[derive(Debug, Clone)]
pub struct Transport {
    pub profile: ConnectionProfile,
}

/// Build an owned argv from string literals.
pub fn strv(items: &[&str]) -> Vec<String> {
    items.iter().map(|s| s.to_string()).collect()
}

pub fn is_local(transport: &Transport) -> bool {
    transport.profile.kind == "local"
}

fn shlex_quote(arg: &str) -> String {
    if !arg.is_empty()
        && arg
            .chars()
            .all(|c| c.is_ascii_alphanumeric() || "-_./:=@%+,".contains(c))
    {
        return arg.to_string();
    }
    format!("'{}'", arg.replace('\'', "'\\''"))
}

impl Transport {
    pub fn new(profile: ConnectionProfile) -> Self {
        Self { profile }
    }

    fn env_map(&self) -> HashMap<String, String> {
        let mut env: HashMap<String, String> = std::env::vars().collect();
        if self.profile.kind != "ssh" {
            for (k, v) in &self.profile.env_overrides {
                env.insert(k.clone(), v.clone());
            }
        }
        if self.profile.kind == "tcp_tls" {
            let port = if self.profile.port > 0 {
                self.profile.port
            } else {
                2376
            };
            env.insert(
                "DOCKER_HOST".into(),
                format!("tcp://{}:{}", self.profile.host.trim(), port),
            );
            env.insert("DOCKER_TLS_VERIFY".into(), "1".into());
        }
        env
    }

    fn argv(&self, argv: &[String]) -> Vec<String> {
        match self.profile.kind.as_str() {
            "context" => {
                if argv.first().map(String::as_str) == Some("docker") {
                    let mut out = vec![
                        "docker".to_string(),
                        "--context".to_string(),
                        self.profile.docker_context.trim().to_string(),
                    ];
                    out.extend(argv[1..].iter().cloned());
                    return out;
                }
                argv.to_vec()
            }
            "ssh" => {
                let remote_dir = if self.profile.compose_dir.trim().is_empty() {
                    paths::compose_dir().display().to_string()
                } else {
                    self.profile.compose_dir.trim().to_string()
                };
                let mut cmd = vec![
                    "ssh".to_string(),
                    "-o".into(),
                    "BatchMode=yes".into(),
                    "-o".into(),
                    "ConnectTimeout=8".into(),
                    "-o".into(),
                    "StrictHostKeyChecking=accept-new".into(),
                ];
                if self.profile.port > 0 {
                    cmd.push("-p".into());
                    cmd.push(self.profile.port.to_string());
                }
                if !self.profile.ssh_key.trim().is_empty() {
                    cmd.push("-i".into());
                    cmd.push(expand_home(self.profile.ssh_key.trim()));
                }
                cmd.push(format!(
                    "{}@{}",
                    self.profile.ssh_user.trim(),
                    self.profile.host.trim()
                ));
                cmd.push("--".into());
                let joined = argv
                    .iter()
                    .map(|a| shlex_quote(a))
                    .collect::<Vec<_>>()
                    .join(" ");
                cmd.push(format!("cd {} && {}", shlex_quote(&remote_dir), joined));
                cmd
            }
            _ => argv.to_vec(),
        }
    }

    fn effective_cwd(&self, cwd: Option<&Path>) -> Option<PathBuf> {
        if self.profile.kind == "ssh" {
            return None; // remote cd happens inside the ssh command
        }
        match cwd {
            Some(c) => Some(c.to_path_buf()),
            None => Some(paths::compose_dir()),
        }
    }

    /// Build a configured (not yet spawned) tokio command; killed when dropped.
    pub fn command(&self, argv: &[String], cwd: Option<&Path>) -> Command {
        let final_argv = self.argv(argv);
        let mut cmd = Command::new(&final_argv[0]);
        cmd.args(&final_argv[1..]);
        cmd.kill_on_drop(true);
        if let Some(dir) = self.effective_cwd(cwd) {
            if dir.is_dir() {
                cmd.current_dir(dir);
            }
        }
        cmd.env_clear();
        cmd.envs(self.env_map());
        cmd
    }

    /// Run one command to completion with a timeout; returns rc + merged output.
    pub async fn run(&self, argv: &[String], timeout_s: u64, cwd: Option<&Path>) -> RunResult {
        let mut cmd = self.command(argv, cwd);
        cmd.stdin(Stdio::null())
            .stdout(Stdio::piped())
            .stderr(Stdio::piped());
        let child = match cmd.spawn() {
            Ok(c) => c,
            Err(e) => {
                if e.kind() == std::io::ErrorKind::NotFound {
                    let name = argv.first().cloned().unwrap_or_default();
                    return RunResult {
                        rc: 127,
                        out: format!("command not found: {name}"),
                    };
                }
                return RunResult {
                    rc: 1,
                    out: format!("spawn failed: {e}"),
                };
            }
        };
        let budget = Duration::from_secs(timeout_s.max(1));
        match tokio::time::timeout(budget, child.wait_with_output()).await {
            Ok(Ok(output)) => {
                let mut text = String::from_utf8_lossy(&output.stdout).to_string();
                text.push_str(&String::from_utf8_lossy(&output.stderr));
                RunResult {
                    rc: output.status.code().unwrap_or(1),
                    out: text.trim().to_string(),
                }
            }
            Ok(Err(e)) => RunResult {
                rc: 1,
                out: format!("spawn failed: {e}"),
            },
            Err(_) => RunResult {
                rc: 124,
                out: format!(
                    "timeout after {timeout_s}s: {}",
                    argv.iter().take(6).cloned().collect::<Vec<_>>().join(" ")
                ),
            },
        }
    }

    pub async fn docker_version(&self) -> RunResult {
        self.run(
            &strv(&["docker", "version", "--format", "{{.Server.Version}}"]),
            12,
            Some(&paths::repo_root()),
        )
        .await
    }

    pub async fn compose_version(&self) -> RunResult {
        self.run(
            &strv(&["docker", "compose", "version", "--short"]),
            12,
            Some(&paths::repo_root()),
        )
        .await
    }
}

/// `docker compose [--env-file <env>] -f <file> … <args>` argv builder.
/// Rev. 87: an explicit `--env-file` (absolute path) is passed for every
/// compose call so interpolation (e.g. `${KINO_DB_ROOT_PASS:?...}`) can never
/// miss the project `.env` regardless of the process working directory.
pub fn compose_argv(files: &[String], env_file: Option<&Path>, args: &[String]) -> Vec<String> {
    let mut argv = vec!["docker".to_string(), "compose".to_string()];
    if let Some(env) = env_file {
        argv.push("--env-file".into());
        argv.push(env.display().to_string());
    }
    for name in files {
        argv.push("-f".into());
        argv.push(name.clone());
    }
    argv.extend(args.iter().cloned());
    argv
}

/// Rev. 87: explicit env file per stack — dev/apps/sim share the project-local
/// `dev_and_test/docker_containers/.env`; the legacy quick-dev stack uses the repo-root `.env`.
pub fn compose_env_file_for(stack: &str) -> PathBuf {
    match stack {
        "dev" | "sim" | "apps" => paths::dev_env_file(),
        _ => paths::repo_root().join(".env"),
    }
}

/// (compose file names, working dir) for one stack id.
/// Rev. 87: the apps-split services were merged into docker-compose.yml (dev).
pub fn compose_files_for(stack: &str) -> (Vec<String>, PathBuf) {
    match stack {
        "dev" => (
            paths::dev_compose_files()
                .iter()
                .filter_map(|p| p.file_name().map(|n| n.to_string_lossy().to_string()))
                .collect(),
            paths::compose_dir(),
        ),
        "quickdev" => (
            vec![paths::quickdev_compose_file().display().to_string()],
            paths::repo_root(),
        ),
        _ => (Vec::new(), paths::compose_dir()),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn compose_argv_builds_expected_flags() {
        let argv = compose_argv(
            &vec!["docker-compose.yml".to_string()],
            None,
            &strv(&["up", "-d", "web"]),
        );
        assert_eq!(argv[0], "docker");
        assert_eq!(argv[1], "compose");
        assert_eq!(argv[2], "-f");
        assert_eq!(argv[3], "docker-compose.yml");
        assert_eq!(&argv[4..], &strv(&["up", "-d", "web"])[..]);
    }

    #[test]
    fn compose_argv_places_env_file_before_compose_files() {
        // Rev. 87: --env-file precedes -f in every compose command.
        let argv = compose_argv(
            &vec!["docker-compose.yml".to_string()],
            Some(Path::new("/tmp/dev.env")),
            &strv(&["up", "-d"]),
        );
        assert_eq!(argv[2], "--env-file");
        assert_eq!(argv[3], "/tmp/dev.env");
        assert_eq!(argv[4], "-f");
    }

    #[test]
    fn local_transport_is_local() {
        let t = Transport::new(ConnectionProfile::default());
        assert!(is_local(&t));
    }

    #[test]
    fn context_transport_prefixes_docker_commands() {
        let mut p = ConnectionProfile::default();
        p.kind = "context".into();
        p.docker_context = "dev-vm".into();
        let t = Transport::new(p);
        let argv = t.argv(&strv(&["docker", "ps"]));
        assert_eq!(argv[0], "docker");
        assert_eq!(argv[1], "--context");
        assert_eq!(argv[2], "dev-vm");
    }

    #[test]
    fn shlex_quote_wraps_unsafe_args() {
        assert_eq!(shlex_quote("plain"), "plain");
        assert_eq!(shlex_quote("a b"), "'a b'");
        assert_eq!(shlex_quote("it's"), "'it'\\''s'");
    }
}
