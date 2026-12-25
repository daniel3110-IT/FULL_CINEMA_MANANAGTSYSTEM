//! Stack actions — the ONLY module issuing mutating docker commands (Rev. 86).
//!
//! Explicit service lists, profiles derived from the registry, LDIF render
//! before compose up, integration network guard, apps + quickdev stacks and
//! the host simulators.

use std::collections::HashMap;

use crate::logs::LogPipeline;
use crate::paths;
use crate::registry::Registry;
use crate::transport::{compose_argv, compose_env_file_for, compose_files_for, strv, Transport};

pub const DEV_PROFILES: [&str; 9] = [
    "tools", "identity", "nextcloud", "office", "mail", "sim", "sso", "erp", "sim-bus",
];
pub const INTEGRATION_NETWORK: &str = "cinemagsys_integration";
pub const SIM_TARGETS: [(&str, &[&str]); 2] = [
    ("sim-payment", &["paypal", "stripe", "credit_card"]),
    ("sim-mail", &["mail"]),
];

pub async fn ensure_network(transport: &Transport, log: &LogPipeline) {
    let res = transport
        .run(
            &strv(&["docker", "network", "inspect", INTEGRATION_NETWORK]),
            15,
            Some(&paths::repo_root()),
        )
        .await;
    if res.rc == 0 {
        return;
    }
    let res = transport
        .run(
            &strv(&["docker", "network", "create", INTEGRATION_NETWORK]),
            30,
            Some(&paths::repo_root()),
        )
        .await;
    let out = if res.out.is_empty() {
        "created".to_string()
    } else {
        res.out.clone()
    };
    log.push(&format!("[stack] network {INTEGRATION_NETWORK}: {out}\n"));
}

pub(crate) async fn simctl(
    transport: &Transport,
    verb: &str,
    sids: &[String],
    log: &LogPipeline,
) -> i32 {
    let mut targets: Vec<&str> = Vec::new();
    for sid in sids {
        if let Some((_, list)) = SIM_TARGETS.iter().find(|(id, _)| id == sid) {
            targets.extend(list.iter());
        }
    }
    let mut rc_total = 0;
    for target in targets {
        let argv = vec![
            "bash".to_string(),
            paths::simctl_script().display().to_string(),
            verb.to_string(),
            target.to_string(),
        ];
        let res = transport.run(&argv, 180, Some(&paths::dev_and_test())).await;
        log.push(&res.out);
        log.push("\n");
        if res.rc != 0 {
            rc_total = res.rc;
        }
    }
    rc_total
}

fn by_stack(registry: &Registry, sids: &[String]) -> HashMap<String, Vec<String>> {
    let mut groups: HashMap<String, Vec<String>> = HashMap::new();
    for sid in sids {
        if let Some(svc) = registry.services.get(sid) {
            groups.entry(svc.stack.clone()).or_default().push(sid.clone());
        }
    }
    groups
}

fn compose_names(registry: &Registry, sids: &[String]) -> Vec<String> {
    sids.iter()
        .filter_map(|s| registry.services.get(s))
        .map(|s| s.compose_service_name().to_string())
        .collect()
}

/// `--profile` flags derived from the registry (required for profile-gated services).
fn profile_args(registry: &Registry, sids: &[String]) -> Vec<String> {
    let mut profiles: Vec<String> = sids
        .iter()
        .filter_map(|s| registry.services.get(s))
        .filter_map(|s| s.profile.clone())
        .collect();
    profiles.sort();
    profiles.dedup();
    let mut args = Vec::new();
    for p in profiles {
        args.push("--profile".to_string());
        args.push(p);
    }
    args
}

/// Start an explicit service list (profiles make services eligible).
pub async fn start_services(
    registry: &Registry,
    transport: &Transport,
    sids: &[String],
    log: &LogPipeline,
    build: bool,
) -> i32 {
    let mut rc_total = 0;
    let mut groups = by_stack(registry, sids);
    let mut compose_sids = groups.remove("dev").unwrap_or_default();
    compose_sids.extend(groups.remove("sim").unwrap_or_default());
    if !compose_sids.is_empty() {
        let (files, cwd) = compose_files_for("dev");
        let mut args = profile_args(registry, &compose_sids);
        args.push("up".into());
        args.push("-d".into());
        if build {
            args.push("--build".into());
        }
        args.extend(compose_names(registry, &compose_sids));
        ensure_network(transport, log).await;
        if compose_sids.iter().any(|s| s == "ldap") && paths::ldap_render_script().is_file() {
            let res = transport
                .run(
                    &strv(&["bash", &paths::ldap_render_script().display().to_string()]),
                    60,
                    Some(&paths::compose_dir()),
                )
                .await;
            log.push(&res.out);
            log.push("\n");
            if res.rc != 0 {
                return res.rc; // no bootstrap LDIFs -> ldap exits (1)
            }
        }
        let res = transport
            .run(
                &compose_argv(&files, Some(&paths::dev_env_file()), &args),
                600,
                Some(&cwd),
            )
            .await;
        let msg = if res.out.is_empty() {
            format!("[stack] started {} service(s)", compose_sids.len())
        } else {
            res.out.clone()
        };
        log.push(&msg);
        log.push("\n");
        if res.rc != 0 {
            // Rev. 94: "Start All" must never be blocked by ONE failing service.
            // The combined `up` aborts completely as soon as a single service
            // fails (build/pull/health error) — e.g. Dolibarr/Invoice Ninja were
            // never created because a simulator failed. Fall back to isolated
            // per-service starts: everything that CAN start will start.
            log.push(&format!(
                "[stack] combined start failed (rc {}) — retrying each service isolated\n",
                res.rc
            ));
            let env_file = paths::dev_env_file();
            let mut failed: Vec<String> = Vec::new();
            for sid in &compose_sids {
                let single = vec![sid.clone()];
                let mut one_args = profile_args(registry, &single);
                one_args.push("up".into());
                one_args.push("-d".into());
                if build {
                    one_args.push("--build".into());
                }
                one_args.extend(compose_names(registry, &single));
                let one = transport
                    .run(
                        &compose_argv(&files, Some(&env_file), &one_args),
                        600,
                        Some(&cwd),
                    )
                    .await;
                if one.rc != 0 {
                    failed.push(sid.clone());
                    log.push(&format!("[stack] {sid}: FAILED (rc {})\n", one.rc));
                    log.push(&one.out);
                    log.push("\n");
                } else {
                    log.push(&format!("[stack] {sid}: started (isolated)\n"));
                }
            }
            if failed.is_empty() {
                rc_total = 0;
            } else {
                rc_total = res.rc;
                log.push(&format!(
                    "[stack] isolated retry finished — failed service(s): {}\n",
                    failed.join(", ")
                ));
            }
        }
    }
    #[allow(clippy::single_element_loop)] // Rev. 87: apps merged into dev — quickdev stays the only extra stack
    for stack in ["quickdev"] {
        if let Some(ids) = groups.remove(stack) {
            let (files, cwd) = compose_files_for(stack);
            let mut args = profile_args(registry, &ids);
            args.push("up".into());
            args.push("-d".into());
            args.extend(compose_names(registry, &ids));
            let res = transport
                .run(
                    &compose_argv(&files, Some(&compose_env_file_for(stack)), &args),
                    600,
                    Some(&cwd),
                )
                .await;
            log.push(&res.out);
            log.push("\n");
            if res.rc != 0 {
                rc_total = res.rc;
            }
        }
    }
    if let Some(ids) = groups.remove("host-sim") {
        let rc = simctl(transport, "start", &ids, log).await;
        if rc != 0 {
            rc_total = rc;
        }
    }
    rc_total
}

pub async fn stop_services(
    registry: &Registry,
    transport: &Transport,
    sids: &[String],
    log: &LogPipeline,
) -> i32 {
    let mut rc_total = 0;
    let mut groups = by_stack(registry, sids);
    let mut compose_sids = groups.remove("dev").unwrap_or_default();
    compose_sids.extend(groups.remove("sim").unwrap_or_default());
    if !compose_sids.is_empty() {
        let (files, cwd) = compose_files_for("dev");
        let mut args = profile_args(registry, &compose_sids);
        args.push("stop".into());
        args.extend(compose_names(registry, &compose_sids));
        let res = transport
            .run(
                &compose_argv(&files, Some(&paths::dev_env_file()), &args),
                180,
                Some(&cwd),
            )
            .await;
        log.push(&res.out);
        log.push("\n");
        if res.rc != 0 {
            rc_total = res.rc;
        }
    }
    #[allow(clippy::single_element_loop)]
    for stack in ["quickdev"] {
        if let Some(ids) = groups.remove(stack) {
            let (files, cwd) = compose_files_for(stack);
            let mut args = profile_args(registry, &ids);
            args.push("stop".into());
            args.extend(compose_names(registry, &ids));
            let res = transport
                .run(
                    &compose_argv(&files, Some(&compose_env_file_for(stack)), &args),
                    180,
                    Some(&cwd),
                )
                .await;
            log.push(&res.out);
            log.push("\n");
            if res.rc != 0 {
                rc_total = res.rc;
            }
        }
    }
    if let Some(ids) = groups.remove("host-sim") {
        let rc = simctl(transport, "stop", &ids, log).await;
        if rc != 0 {
            rc_total = rc;
        }
    }
    rc_total
}

pub async fn restart_services(
    registry: &Registry,
    transport: &Transport,
    sids: &[String],
    log: &LogPipeline,
) -> i32 {
    let mut rc_total = 0;
    let mut groups = by_stack(registry, sids);
    let mut compose_sids = groups.remove("dev").unwrap_or_default();
    compose_sids.extend(groups.remove("sim").unwrap_or_default());
    if !compose_sids.is_empty() {
        let (files, cwd) = compose_files_for("dev");
        let mut args = profile_args(registry, &compose_sids);
        args.push("restart".into());
        args.extend(compose_names(registry, &compose_sids));
        let res = transport
            .run(
                &compose_argv(&files, Some(&paths::dev_env_file()), &args),
                300,
                Some(&cwd),
            )
            .await;
        log.push(&res.out);
        log.push("\n");
        if res.rc != 0 {
            rc_total = res.rc;
        }
    }
    #[allow(clippy::single_element_loop)]
    for stack in ["quickdev"] {
        if let Some(ids) = groups.remove(stack) {
            let (files, cwd) = compose_files_for(stack);
            let mut args = profile_args(registry, &ids);
            args.push("restart".into());
            args.extend(compose_names(registry, &ids));
            let res = transport
                .run(
                    &compose_argv(&files, Some(&compose_env_file_for(stack)), &args),
                    300,
                    Some(&cwd),
                )
                .await;
            log.push(&res.out);
            log.push("\n");
            if res.rc != 0 {
                rc_total = res.rc;
            }
        }
    }
    if let Some(ids) = groups.remove("host-sim") {
        simctl(transport, "stop", &ids, log).await;
        let rc = simctl(transport, "start", &ids, log).await;
        if rc != 0 {
            rc_total = rc;
        }
    }
    rc_total
}

