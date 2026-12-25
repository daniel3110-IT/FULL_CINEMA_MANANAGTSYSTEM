//! Headless diagnostics and CLI actions (Rev. 86).
//!
//! Handles: --self-check, --set-pos-bar <v>, --set-pos-karte <v>,
//! --sync-registry [--write], --list-profiles.
//! `run_cli` returns Some(rc) for CLI flags, or None when the GUI should start.

use crate::paths;
use crate::profiles::ProfileStore;
use crate::registry::Registry;
use crate::state_model::StateModel;
use crate::tools;
use crate::transport::Transport;

fn block_on<F: std::future::Future>(fut: F) -> F::Output {
    tokio::runtime::Builder::new_current_thread()
        .enable_all()
        .build()
        .expect("tokio runtime")
        .block_on(fut)
}

pub fn self_check() -> i32 {
    let mut problems: Vec<String> = Vec::new();
    println!("{} {} — self-check (Rev. 86, native Rust)", paths::APP_NAME, paths::APP_VERSION);
    let euid = unsafe { libc::geteuid() };
    println!(
        "  euid          : {euid} ({})",
        std::env::var("USER").unwrap_or_else(|_| "?".into())
    );
    println!("  gui toolkit   : eframe/egui (native Rust)");
    println!("  compose dir   : {}", paths::compose_dir().display());
    println!("  registry      : {}", paths::registry_file().display());
    println!("  config dir    : {}", paths::config_dir().display());
    if euid == 0 {
        problems.push("running as root — start the GUI without sudo".into());
    }
    if !paths::compose_dir().is_dir() {
        problems.push(format!(
            "dev compose dir missing: {}",
            paths::compose_dir().display()
        ));
    }
    match Registry::load() {
        Ok(registry) => {
            let model = StateModel::new(&registry);
            println!(
                "  services      : {} · preset {}",
                registry.services.len(),
                model.current_preset(&registry)
            );
            let groups = registry
                .groups
                .iter()
                .map(|g| format!("{}={}", g.id, registry.services_in_group(&g.id).len()))
                .collect::<Vec<_>>()
                .join(", ");
            println!("  groups        : {groups}");
        }
        Err(e) => problems.push(format!("registry/model error: {e}")),
    }
    let transport = Transport::new(crate::profiles::ConnectionProfile::default());
    let (ver, comp) = block_on(async {
        (transport.docker_version().await, transport.compose_version().await)
    });
    println!(
        "  docker        : {}",
        if ver.rc == 0 { ver.out.clone() } else { format!("unavailable ({})", ver.out) }
    );
    if ver.rc != 0 {
        problems.push(format!("docker CLI unusable: {}", ver.out));
    }
    println!(
        "  compose       : {}",
        if comp.rc == 0 { comp.out.clone() } else { "MISSING".into() }
    );
    if comp.rc != 0 {
        problems.push("docker compose plugin unavailable".into());
    }
    let karte = tools::pos_read("karte");
    let bar = tools::pos_read("bar");
    let pos_ok = tools::pos_write(&karte, "karte") && tools::pos_write(&bar, "bar");
    println!(
        "  pos-simulation: {} (bar={bar} · karte={karte}{})",
        paths::pos_state_file().display(),
        if pos_ok { "" } else { " — WRITE FAILED" }
    );
    if !pos_ok {
        problems.push(format!(
            "POS simulation state file not writable: {}",
            paths::pos_state_file().display()
        ));
    }
    println!("  sso           : {}", tools::sso_verify_text());
    if problems.is_empty() {
        println!("\nself-check: OK");
        return 0;
    }
    println!("\nPROBLEMS");
    for problem in &problems {
        println!("  - {problem}");
    }
    1
}

pub fn sync_registry(write: bool) -> i32 {
    block_on(async {
        let registry = match Registry::load() {
            Ok(r) => r,
            Err(e) => {
                println!("ERROR: {e}");
                return 1;
            }
        };
        let transport = Transport::new(crate::profiles::ConnectionProfile::default());
        let reports = crate::compose_sync::audit(&registry, &transport).await;
        let mut drift = false;
        for report in &reports {
            println!(
                "[{}] {}",
                report.stack,
                if report.clean() { "clean" } else { "DRIFT" }
            );
            for name in &report.missing_in_registry {
                println!("  + compose service not in registry: {name}");
                drift = true;
            }
            for sid in &report.missing_in_compose {
                println!("  - registry entry not in compose : {sid}");
                drift = true;
            }
        }
        if !drift {
            println!("Registry and compose files are in sync.");
            return 0;
        }
        if !write {
            println!("\nDry run — re-run with --write to append missing services.");
            return 0;
        }
        let added = crate::compose_sync::adopt(&registry, &reports);
        println!(
            "\nAdded {} service(s): {}",
            added.len(),
            if added.is_empty() { "(none)".to_string() } else { added.join(", ") }
        );
        0
    })
}

pub fn list_profiles() -> i32 {
    let store = ProfileStore::load();
    for profile in &store.profiles {
        let marker = if profile.name == store.active { "*" } else { " " };
        println!(
            "{marker} {} [{}] host={}",
            profile.name,
            profile.kind,
            if profile.host.is_empty() { "-" } else { &profile.host }
        );
    }
    0
}

/// Execute a headless CLI flag; returns None when the GUI should start.
pub fn run_cli(args: &[String]) -> Option<i32> {
    if let Some(idx) = args.iter().position(|a| a == "--set-pos-bar") {
        let outcome = args.get(idx + 1).cloned().unwrap_or_default();
        if outcome.is_empty() || !tools::pos_write(&outcome, "bar") {
            eprintln!("ERROR: --set-pos-bar needs an outcome: ok|reject");
            return Some(2);
        }
        println!("POS-Simulation: Bar → {outcome} ({})", paths::pos_state_file().display());
        return Some(0);
    }
    if let Some(idx) = args.iter().position(|a| a == "--set-pos-karte") {
        let outcome = args.get(idx + 1).cloned().unwrap_or_default();
        if outcome.is_empty() || !tools::pos_write(&outcome, "karte") {
            eprintln!("ERROR: --set-pos-karte needs an outcome: ok|reject|timeout");
            return Some(2);
        }
        println!(
            "POS-Simulation: Karte → {outcome} ({})",
            paths::pos_state_file().display()
        );
        return Some(0);
    }
    if args.iter().any(|a| a == "--self-check") {
        return Some(self_check());
    }
    if args.iter().any(|a| a == "--sync-registry") {
        return Some(sync_registry(args.iter().any(|a| a == "--write")));
    }
    if args.iter().any(|a| a == "--list-profiles") {
        return Some(list_profiles());
    }
    None
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn run_cli_returns_none_for_gui_start() {
        assert!(run_cli(&[]).is_none());
        assert!(run_cli(&["--allow-root".to_string()]).is_none());
    }

    #[test]
    fn invalid_pos_outcome_returns_rc_2() {
        let args = vec!["--set-pos-bar".to_string(), "bogus".to_string()];
        assert_eq!(run_cli(&args), Some(2));
    }
}
