//! Canonical path resolution (Rev. 86) — mirrors the legacy `paths.py`.
//!
//! Every module resolves repo paths through this module only.
//! Env overrides (tests / CI / custom checkouts):
//!   CINEHAUS_COMPOSE_DIR     dev compose project directory
//!   CINEHAUS_CC_CONFIG_DIR   profile + settings directory
//!   CINEHAUS_CC_REGISTRY     registry JSON override

use std::path::{Path, PathBuf};

pub const APP_NAME: &str = "Cinema ContainerControl";
pub const APP_VERSION: &str = env!("CARGO_PKG_VERSION");

/// `dev_and_test/cinema_containercontrol` — compile-time manifest directory.
pub fn package_dir() -> PathBuf {
    PathBuf::from(env!("CARGO_MANIFEST_DIR"))
}

/// `dev_and_test` — the parent of the package directory.
pub fn dev_and_test() -> PathBuf {
    package_dir()
        .parent()
        .map(Path::to_path_buf)
        .unwrap_or_default()
}

/// Repository root — the parent of `dev_and_test`.
pub fn repo_root() -> PathBuf {
    dev_and_test()
        .parent()
        .map(Path::to_path_buf)
        .unwrap_or_default()
}

fn env_path(name: &str) -> Option<PathBuf> {
    std::env::var(name)
        .ok()
        .map(|v| v.trim().to_string())
        .filter(|v| !v.is_empty())
        .map(PathBuf::from)
}

/// CINEHAUS_COMPOSE_DIR override, else the first existing candidate.
pub fn resolve_compose_dir() -> PathBuf {
    if let Some(p) = env_path("CINEHAUS_COMPOSE_DIR") {
        return p;
    }
    let primary = dev_and_test().join("docker_containers");
    if primary.is_dir() {
        return primary;
    }
    let legacy = repo_root().join("docker").join("dev");
    if legacy.is_dir() {
        return legacy;
    }
    primary
}

/// Shorthand for the dev compose project directory.
pub fn compose_dir() -> PathBuf {
    resolve_compose_dir()
}

pub fn registry_file() -> PathBuf {
    env_path("CINEHAUS_CC_REGISTRY")
        .unwrap_or_else(|| package_dir().join("container_registry.json"))
}

fn home_dir() -> PathBuf {
    std::env::var("HOME").ok().map(PathBuf::from).unwrap_or_else(|| PathBuf::from("."))
}

/// OS-standard per-user config dir (~/.config/cinema-containercontrol).
pub fn config_dir() -> PathBuf {
    if let Some(p) = env_path("CINEHAUS_CC_CONFIG_DIR") {
        return p;
    }
    if cfg!(target_os = "windows") {
        let base = std::env::var("APPDATA")
            .ok()
            .filter(|s| !s.is_empty())
            .map(PathBuf::from)
            .unwrap_or_else(home_dir);
        return base.join("cinema-containercontrol");
    }
    if cfg!(target_os = "macos") {
        return home_dir()
            .join("Library")
            .join("Application Support")
            .join("cinema-containercontrol");
    }
    let xdg = std::env::var("XDG_CONFIG_HOME")
        .ok()
        .filter(|s| !s.is_empty())
        .map(PathBuf::from)
        .unwrap_or_else(|| home_dir().join(".config"));
    xdg.join("cinema-containercontrol")
}

pub fn profiles_file() -> PathBuf {
    config_dir().join("profiles.json")
}

pub fn switches_file() -> PathBuf {
    config_dir().join("switches.json")
}

pub fn logs_dir() -> PathBuf {
    dev_and_test().join("logs")
}

/// Canonical POS simulator state (dev_and_test/simulations/…).
pub fn pos_state_file() -> PathBuf {
    dev_and_test()
        .join("simulations")
        .join("pos_terminal_state.json")
}

pub fn simctl_script() -> PathBuf {
    dev_and_test().join("simulations").join("simctl.sh")
}

/// Dynamic on purpose: honours a runtime CINEHAUS_COMPOSE_DIR override.
pub fn integrations_file() -> PathBuf {
    resolve_compose_dir().join("integrations.json")
}

pub fn dev_env_file() -> PathBuf {
    resolve_compose_dir().join(".env")
}

/// Main dev stack files in merge order (labels overrides follow their base).
pub fn dev_compose_files() -> Vec<PathBuf> {
    let dir = compose_dir();
    let mut files = vec![dir.join("docker-compose.yml")];
    for optional in [
        "docker-compose.labels.yml",
        "docker-compose.sim.yml",
        "docker-compose.sim.labels.yml",
    ] {
        let candidate = dir.join(optional);
        if candidate.is_file() {
            files.push(candidate);
        }
    }
    files
}

// Rev. 87: apps_compose_file() removed — the 5 apps-split services were
// merged into docker-compose.yml (the old docker-compose.apps.yml is gone).

pub fn quickdev_compose_file() -> PathBuf {
    repo_root().join("docker-compose.dev.yml")
}

pub fn ldap_render_script() -> PathBuf {
    compose_dir().join("bin").join("ldap-render.sh")
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn roots_are_consistent() {
        assert_eq!(dev_and_test().file_name().unwrap(), "dev_and_test");
        assert_eq!(repo_root(), dev_and_test().parent().unwrap());
        assert_eq!(package_dir().parent().unwrap(), dev_and_test());
    }

    #[test]
    fn pos_state_is_canonical() {
        let target = pos_state_file();
        assert_eq!(target.parent().unwrap().file_name().unwrap(), "simulations");
        assert_eq!(target.parent().unwrap().parent().unwrap(), dev_and_test());
        assert!(!target.to_string_lossy().contains("dev_and_test/dev_and_test"));
    }

    #[test]
    fn registry_file_lives_in_package_dir() {
        assert_eq!(registry_file().parent().unwrap(), package_dir());
        assert!(registry_file().to_string_lossy().ends_with("cinema_containercontrol/container_registry.json"));
    }
}
