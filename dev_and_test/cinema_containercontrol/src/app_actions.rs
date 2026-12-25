//! CinemaApp action methods: docker mutations + profile switching (Rev. 86).
//!
//! Every blocking operation is spawned on the tokio runtime; results come
//! back through the AppEvent channel — the UI thread never blocks.

use crate::app::{AppEvent, CinemaApp};
use crate::state_model::StateModel;
use crate::stack_ops;

impl CinemaApp {
    /// Submit a labeled stack action with the non-blocking busy flag.
    pub fn spawn_action<F>(&mut self, label: &str, fut: F)
    where
        F: std::future::Future<Output = i32> + Send + 'static,
    {
        if self.busy {
            self.status = "Another stack operation is still running — please wait.".into();
            return;
        }
        self.busy = true;
        self.status = format!("{label} …");
        let tx = self.tx.clone();
        let label = label.to_string();
        self.rt.spawn(async move {
            let rc = fut.await;
            let _ = tx.send(AppEvent::ActionDone { label, rc });
        });
    }

    /// Snapshot the switch model for background tasks.
    fn model_snapshot(&self) -> StateModel {
        StateModel {
            switch: self.model.switch.clone(),
            state_path: self.model.state_path.clone(),
        }
    }

    pub fn service_action(&mut self, sid: &str, action: &str) {
        self.select_service(sid);
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let (sid, action) = (sid.to_string(), action.to_string());
        self.spawn_action(&format!("{action} {sid}"), async move {
            stack_ops::service_action(&registry, &transport, &sid, &action, &pipe).await
        });
    }

    pub fn group_action(&mut self, gid: &str, action: &str) {
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let model = self.model_snapshot();
        let (gid, action) = (gid.to_string(), action.to_string());
        self.spawn_action(&format!("{action} group {gid}"), async move {
            stack_ops::group_action(&registry, &model, &transport, &gid, &action, &pipe).await
        });
    }

    pub fn start_stack(&mut self) {
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let model = self.model_snapshot();
        self.spawn_action("start stack", async move {
            stack_ops::start_stack(&registry, &model, &transport, &pipe).await
        });
    }

    pub fn stop_all(&mut self) {
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        self.spawn_action("stop all", async move {
            stack_ops::stop_all(&registry, &transport, &pipe).await
        });
    }

    pub fn restart_selected(&mut self) {
        let registry = self.registry.clone();
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let model = self.model_snapshot();
        self.spawn_action("restart selected", async move {
            stack_ops::restart_effective(&registry, &model, &transport, &pipe).await
        });
    }

    pub fn on_toggle(&mut self, sid: &str, value: bool) {
        let next = self.model.set_switch(&self.registry, sid, value);
        self.status = format!(
            "{sid}: switch {} (applies on the next Start Stack)",
            if next { "ON" } else { "OFF" }
        );
    }

    pub fn apply_preset(&mut self, key: &str) {
        if key != "custom" {
            self.model.preset(&self.registry, key);
        }
        let label = self.model.preset_label(&self.registry);
        self.status = format!("Preset applied: {label}");
    }

    pub fn select_service(&mut self, sid: &str) {
        self.pick = sid.to_string();
    }

    pub fn switch_profile(&mut self, name: &str) {
        if name == self.profiles.active {
            return;
        }
        self.profiles.set_active(name);
        let profile = self.profiles.active_profile();
        *self.profile_shared.write().unwrap() = profile;
        self.stop_stream();
        self.status = format!("Profile switched: {name}");
        self.refresh.notify_one();
    }

    pub fn on_profiles_changed(&mut self) {
        let profile = self.profiles.active_profile();
        let current_name = self.current_profile().name;
        if profile.name != current_name {
            *self.profile_shared.write().unwrap() = profile;
            self.stop_stream();
            self.refresh.notify_one();
        } else {
            *self.profile_shared.write().unwrap() = profile;
        }
    }
}
