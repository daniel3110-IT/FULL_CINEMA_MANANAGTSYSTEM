//! Cinema ContainerControl — native Rust Desktop GUI entry point (Rev. 86).
//!
//! Successor of the Python/CustomTkinter package (legacy archive removed in Rev. 87).
//!
//! Run (as your own user — Docker access comes from the `docker` group):
//!     cargo run --release
//!
//! Headless CLI:
//!     … --self-check                        environment + docker + POS diagnostics
//!     … --set-pos-bar ok|reject              POS simulation (cash)
//!     … --set-pos-karte ok|reject|timeout    POS simulation (card)
//!     … --sync-registry [--write]            registry <-> compose drift audit / adopt
//!     … --list-profiles                      configured connection profiles
//!     … --allow-root                         debug only — never run as root normally

mod actions;
mod app;
mod app_actions;
mod app_logs;
mod app_tools;
mod compose_sync;
mod logs;
mod mini_http;
mod paths;
mod poller;
mod profiles;
mod registry;
mod scenarios;
mod selfcheck;
mod shell;
mod stack_ops;
mod state_model;
mod theme;
mod tools;
mod transport;
mod ui;

use std::process::ExitCode;

fn main() -> ExitCode {
    let args: Vec<String> = std::env::args().skip(1).collect();
    if let Some(code) = selfcheck::run_cli(&args) {
        return ExitCode::from(code as u8);
    }
    #[cfg(unix)]
    {
        if unsafe { libc::geteuid() } == 0 && !args.iter().any(|a| a == "--allow-root") {
            eprintln!("ERROR: running as root is not supported — start without sudo.");
            return ExitCode::from(2);
        }
    }
    let registry = match registry::Registry::load() {
        Ok(r) => r,
        Err(e) => {
            eprintln!("ERROR: registry not loadable: {e}");
            return ExitCode::from(1);
        }
    };
    match app::run_gui(registry) {
        Ok(()) => ExitCode::SUCCESS,
        Err(e) => {
            eprintln!("ERROR: GUI failed: {e}");
            ExitCode::from(1)
        }
    }
}
