//! CinemaApp tool actions: endpoint opener, connection tests, IAM sync,
//! scenarios and seed runner (Rev. 86).

use eframe::egui;

use crate::app::{AppEvent, CinemaApp};
use crate::paths;
use crate::scenarios;
use crate::tools;

impl CinemaApp {
    // ------------------------------------------------------------ tools ---

    pub fn open_endpoint(&mut self, sid: &str, ctx: &egui::Context) {
        let Some(svc) = self.registry.services.get(sid).cloned() else {
            return;
        };
        let endpoint = self
            .snapshot
            .endpoints
            .get(sid)
            .cloned()
            .unwrap_or_else(|| svc.endpoint.clone());
        if endpoint.is_empty() {
            self.status = format!("{sid}: no endpoint registered.");
            return;
        }
        let url = if endpoint.starts_with("http") {
            endpoint
        } else if endpoint.starts_with("localhost") || endpoint.starts_with("127.") {
            format!("http://{endpoint}")
        } else {
            ctx.copy_text(endpoint.clone());
            self.status = format!("{sid}: internal endpoint {endpoint} copied.");
            return;
        };
        scenarios::open_url(&url);
        ctx.copy_text(url.clone());
        let state = self
            .snapshot
            .states
            .get(sid)
            .cloned()
            .unwrap_or_else(|| "off".into());
        let note = if crate::theme::is_live(&state) {
            ""
        } else {
            " (not running yet)"
        };
        self.status = format!("{sid}: opened {url}{note} · copied to clipboard");
    }

    pub fn run_connection_tests(&mut self) {
        self.status = "Connection tests running …".into();
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let model = crate::state_model::StateModel {
            switch: self.model.switch.clone(),
            state_path: self.model.state_path.clone(),
        };
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        self.rt.spawn(async move {
            let results = tools::connection_tests(&transport, &model, &registry).await;
            let summary = if results.is_empty() {
                "nothing enabled".to_string()
            } else {
                results
                    .iter()
                    .map(|(name, ok)| format!("{name}: {}", if *ok { "OK" } else { "FAIL" }))
                    .collect::<Vec<_>>()
                    .join("  |  ")
            };
            pipe.push(&format!("\n--- connection tests ---\n{summary}\n"));
            let _ = tx.send(AppEvent::Status(summary));
        });
    }

    pub fn run_iam_sync(&mut self) {
        if !self.model.effective(&self.registry, "ldap") {
            self.status = "LDAP is switched off — IAM sync skipped.".into();
            return;
        }
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        self.rt.spawn(async move {
            let rc = tools::iam_sync(&transport, &pipe).await;
            let _ = tx.send(AppEvent::Status(format!("IAM sync finished (rc={rc}).")));
        });
    }

    pub fn fire_scenario(&mut self, scenario: scenarios::Scenario) {
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        let name = scenario.name.to_string();
        self.rt.spawn(async move {
            let (ok, detail) = tokio::task::spawn_blocking(move || scenarios::fire(&scenario))
                .await
                .unwrap_or((false, "task failed".into()));
            pipe.push(&format!(
                "[scenario] {name} -> {} ({detail})\n",
                if ok { "OK" } else { "FAIL" }
            ));
            let _ = tx.send(AppEvent::Status(format!(
                "Scenario '{name}' {}: {detail}",
                if ok { "triggered" } else { "failed" }
            )));
        });
    }

    pub fn chaos_reset(&mut self) {
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        self.rt.spawn(async move {
            let (ok, detail) = tokio::task::spawn_blocking(scenarios::chaos_reset)
                .await
                .unwrap_or((false, "task failed".into()));
            pipe.push(&format!(
                "[scenario] reset -> {} ({detail})\n",
                if ok { "OK" } else { "FAIL" }
            ));
            let _ = tx.send(AppEvent::Status(format!("Chaos reset: {detail}")));
        });
    }

    pub fn launch_seed(&mut self, mode: &str) {
        let target = tools::SEED_TARGETS
            .get(self.dialogs.seed_target)
            .copied()
            .unwrap_or(5000);
        let modules: Vec<String> = if mode == "reset" {
            Vec::new()
        } else {
            tools::SEED_MODULES
                .iter()
                .enumerate()
                .filter(|(i, _)| self.dialogs.seed_modules[*i])
                .map(|(_, m)| m.to_string())
                .collect()
        };
        let argv = tools::seeds_build_argv(mode, target, &modules);
        self.pipeline
            .push(&format!("\n--- seed_massive ({mode}, target={target}) ---\n"));
        self.status = format!("seed_massive {mode} started (target={target}) …");
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        let mode_owned = mode.to_string();
        self.rt.spawn(async move {
            let res = transport
                .run(&argv, 1800, Some(&paths::repo_root()))
                .await;
            pipe.push(&format!("{}\n[seed] {mode_owned} rc={}\n", res.out, res.rc));
            let _ = tx.send(AppEvent::SeedDone {
                mode: mode_owned,
                rc: res.rc,
            });
        });
    }
}
