//! Stack-level actions: start_stack, stop_all, per-service/group actions (Rev. 86).

use crate::actions::{
    restart_services, simctl, start_services, stop_services, DEV_PROFILES,
};
use crate::logs::LogPipeline;
use crate::paths;
use crate::registry::Registry;
use crate::state_model::StateModel;
use crate::transport::{compose_argv, compose_env_file_for, compose_files_for, strv, Transport};
/// Write integration flags, then start exactly the effective services.
pub async fn start_stack(
    registry: &Registry,
    model: &StateModel,
    transport: &Transport,
    log: &LogPipeline,
) -> i32 {
    match model.write_integrations_json(registry) {
        Ok(written) => log.push(&format!(
            "[stack] integration flags written: {}\n",
            written.display()
        )),
        Err(e) => log.push(&format!("[stack] integration flags failed: {e}\n")),
    }
    let plan = model.plan(registry);
    let summary = if plan.is_empty() {
        "nothing switched on".to_string()
    } else {
        plan.iter()
            .map(|(k, v)| format!("{k}={}", v.len()))
            .collect::<Vec<_>>()
            .join(", ")
    };
    log.push(&format!("[stack] plan: {summary}\n"));
    let sids: Vec<String> = plan.into_iter().flat_map(|(_, ids)| ids).collect();
    if sids.is_empty() {
        return 0;
    }
    start_services(registry, transport, &sids, log, true).await
}

/// Stop host simulators, down every dev project, remove project leftovers.
pub async fn stop_all(_registry: &Registry, transport: &Transport, log: &LogPipeline) -> i32 {
    let mut rc_total = simctl(
        transport,
        "stop",
        &["sim-payment".to_string(), "sim-mail".to_string()],
        log,
    )
    .await;
    let mut down: Vec<String> = Vec::new();
    for profile in DEV_PROFILES {
        down.push("--profile".into());
        down.push(profile.to_string());
    }
    down.push("down".into());
    down.push("--remove-orphans".into());
    let (files, cwd) = compose_files_for("dev");
    let res = transport
        .run(
            &compose_argv(&files, Some(&paths::dev_env_file()), &down),
            300,
            Some(&cwd),
        )
        .await;
    log.push(&res.out);
    log.push("\n");
    if res.rc != 0 {
        rc_total = res.rc;
    }
    // Rev. 87: apps-split services are part of the main dev project now.
    let optional: [(&str, std::path::PathBuf); 1] = [
        ("quickdev", paths::quickdev_compose_file()),
    ];
    for (stack, marker) in optional {
        if !marker.is_file() {
            continue;
        }
        let (files, cwd) = compose_files_for(stack);
        let mut args: Vec<String> = Vec::new();
        if stack == "quickdev" {
            args.push("--profile".into());
            args.push("tools".into());
        }
        args.push("down".into());
        args.push("--remove-orphans".into());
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
    for project in [
        "cinehaus-dev",
        "cinehaus-apps",
        "cinehaus-quickdev",
        "cinemagsys-dev",
        "cinemagsys-apps",
    ] {
        let filter = format!("label=com.docker.compose.project={project}");
        let res = transport
            .run(
                &strv(&["docker", "ps", "-aq", "--filter", &filter]),
                30,
                Some(&paths::repo_root()),
            )
            .await;
        let leftovers: Vec<&str> = if res.rc == 0 {
            res.out.split_whitespace().collect()
        } else {
            Vec::new()
        };
        if !leftovers.is_empty() {
            let mut argv = strv(&["docker", "rm", "-f"]);
            argv.extend(leftovers.iter().map(|s| s.to_string()));
            let res = transport
                .run(&argv, 120, Some(&paths::repo_root()))
                .await;
            log.push(&res.out);
            log.push("\n");
            log.push(&format!(
                "[stack] {} leftover {project} container(s) removed.\n",
                leftovers.len()
            ));
        }
    }
    rc_total
}

pub async fn service_action(
    registry: &Registry,
    transport: &Transport,
    sid: &str,
    action: &str,
    log: &LogPipeline,
) -> i32 {
    let sids = vec![sid.to_string()];
    match action {
        "start" => start_services(registry, transport, &sids, log, false).await,
        "stop" => stop_services(registry, transport, &sids, log).await,
        "restart" => restart_services(registry, transport, &sids, log).await,
        _ => 2,
    }
}

pub async fn group_action(
    registry: &Registry,
    model: &StateModel,
    transport: &Transport,
    gid: &str,
    action: &str,
    log: &LogPipeline,
) -> i32 {
    let sids = model.effective_in_group(registry, gid);
    if sids.is_empty() {
        log.push(&format!(
            "[stack] group {gid}: no effective services switched on.\n"
        ));
        return 0;
    }
    if action == "start" {
        start_services(registry, transport, &sids, log, false).await
    } else {
        stop_services(registry, transport, &sids, log).await
    }
}

pub async fn restart_effective(
    registry: &Registry,
    model: &StateModel,
    transport: &Transport,
    log: &LogPipeline,
) -> i32 {
    // Rev. 87: the split-stack apps containers (public-web/admin-suite/pos-kiosk/
    // cinema-control/core-api) are restarted too — previously only dev/sim.
    let sids: Vec<String> = registry
        .all()
        .into_iter()
        .filter(|svc| {
            model.effective(registry, &svc.id)
                && matches!(svc.stack.as_str(), "dev" | "sim" | "apps")
        })
        .map(|svc| svc.id.clone())
        .collect();
    if sids.is_empty() {
        log.push("[stack] nothing switched on to restart.\n");
        return 0;
    }
    restart_services(registry, transport, &sids, log).await
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn unknown_service_action_returns_rc_2() {
        let reg = Registry::load().expect("registry loadable");
        let transport = Transport::new(crate::profiles::ConnectionProfile::default());
        let log = LogPipeline::new();
        let rt = tokio::runtime::Builder::new_current_thread()
            .enable_all()
            .build()
            .unwrap();
        let rc = rt.block_on(service_action(&reg, &transport, "web", "bogus", &log));
        assert_eq!(rc, 2);
    }
}
