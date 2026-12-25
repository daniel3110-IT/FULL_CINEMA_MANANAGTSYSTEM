//! CinemaApp log streaming, shell and tool actions (Rev. 86).
//!
//! Blocking docker/log/shell work runs on the tokio runtime; the UI drains
//! the bounded LogPipeline every tick — the UI thread never blocks.

use eframe::egui;
use std::process::Stdio;

use tokio::io::{AsyncBufReadExt, BufReader};

use crate::app::{AppEvent, CinemaApp};
use crate::logs;
use crate::paths;

impl CinemaApp {
    pub fn show_logs(&mut self, sid: &str) {
        self.select_service(sid);
        self.add_source(sid);
        self.load_logs();
    }

    pub fn add_source(&mut self, sid: &str) {
        if self.registry.services.contains_key(sid) && !self.selected.iter().any(|s| s == sid) {
            self.selected.push(sid.to_string());
        }
    }

    pub fn remove_source(&mut self, sid: &str) {
        self.selected.retain(|s| s != sid);
    }

    fn tail_value(&self) -> u32 {
        if self.tail == "All" {
            0
        } else {
            self.tail.parse().unwrap_or(200)
        }
    }

    pub fn load_logs(&mut self) {
        if self.selected.is_empty() {
            self.status = "No log source selected — add a container first.".into();
            return;
        }
        let tail = self.tail_value();
        let commands = logs::build_log_commands(&self.registry, &self.selected, tail, false);
        self.pipeline.push(&format!(
            "\n--- {} (tail {}) ---\n",
            self.selected.join(", "),
            if tail == 0 { "all".to_string() } else { tail.to_string() }
        ));
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        self.rt.spawn(async move {
            for (argv, cwd) in commands {
                let res = transport.run(&argv, 45, Some(&cwd)).await;
                if res.out.is_empty() {
                    pipe.push(&format!("[rc={}]\n", res.rc));
                } else {
                    pipe.push(&format!("{}\n[rc={}]\n", res.out, res.rc));
                }
            }
        });
    }

    /// Abort all running log-stream tasks (kill_on_drop reaps the children).
    pub fn stop_stream(&mut self) {
        for handle in self.stream_handles.drain(..) {
            handle.abort();
        }
        self.streaming = false;
    }

    pub fn toggle_stream(&mut self, ctx: &egui::Context) {
        if self.streaming {
            self.stop_stream();
            self.status = "Log stream stopped.".into();
            return;
        }
        if self.selected.is_empty() {
            self.status = "No log source selected — add a container first.".into();
            return;
        }
        let commands =
            logs::build_log_commands(&self.registry, &self.selected, self.tail_value(), true);
        let transport = self.current_transport();
        let pipe = self.pipeline.clone();
        let tx = self.tx.clone();
        let ctx = ctx.clone();
        let mut handles = Vec::new();
        for (argv, cwd) in commands {
            let mut cmd = transport.command(&argv, Some(&cwd));
            cmd.stdin(Stdio::null())
                .stdout(Stdio::piped())
                .stderr(Stdio::piped());
            let pipe = pipe.clone();
            let tx = tx.clone();
            let ctx = ctx.clone();
            handles.push(self.rt.spawn(async move {
                match cmd.spawn() {
                    Ok(mut child) => {
                        let stdout = child.stdout.take();
                        let stderr = child.stderr.take();
                        let p1 = pipe.clone();
                        let out_task = tokio::spawn(async move {
                            if let Some(out) = stdout {
                                let mut lines = BufReader::new(out).lines();
                                while let Ok(Some(line)) = lines.next_line().await {
                                    p1.push(&format!("{line}\n"));
                                }
                            }
                        });
                        let p2 = pipe.clone();
                        let err_task = tokio::spawn(async move {
                            if let Some(err) = stderr {
                                let mut lines = BufReader::new(err).lines();
                                while let Ok(Some(line)) = lines.next_line().await {
                                    p2.push(&format!("{line}\n"));
                                }
                            }
                        });
                        let _ = out_task.await;
                        let _ = err_task.await;
                        let _ = child.wait().await;
                        pipe.push("\n[stream ended]\n");
                        let _ = tx.send(AppEvent::StreamState(false));
                        ctx.request_repaint();
                    }
                    Err(e) => {
                        pipe.push(&format!("[stream] spawn failed: {e}\n"));
                    }
                }
            }));
        }
        self.stream_handles = handles;
        self.streaming = true;
        self.status = format!("Streaming logs: {}", self.selected.join(", "));
        ctx.request_repaint();
    }

    /// Lines currently shown in the Logs tab (filtered when a filter is active).
    pub fn visible_lines(&self) -> Vec<String> {
        let filter_active = !self.search.trim().is_empty() || self.level != "All";
        if filter_active {
            self.filtered.clone()
        } else {
            self.raw_lines.iter().cloned().collect()
        }
    }

    /// Recompute the filtered cache when search/level/raw lines changed.
    pub fn ensure_filter_cache(&mut self) {
        let filter_active = !self.search.trim().is_empty() || self.level != "All";
        if !filter_active {
            return;
        }
        let sig = (self.search.clone(), self.level.clone(), self.raw_lines.len());
        if sig != self.filter_sig || self.filtered.is_empty() {
            let all: Vec<String> = self.raw_lines.iter().cloned().collect();
            self.filtered = logs::filter_lines(&all, &self.search, &self.level);
            self.filter_sig = sig;
        }
    }

    fn visible_log_text(&self) -> String {
        self.visible_lines().join("\n")
    }

    pub fn copy_log(&mut self, ctx: &egui::Context) {
        let content = self.visible_log_text();
        if content.is_empty() {
            self.status = "Log is empty — nothing to copy.".into();
            return;
        }
        let lines = content.lines().count();
        ctx.copy_text(content);
        self.status = format!("Log copied ({lines} lines).");
    }

    pub fn save_log(&mut self) {
        let content = self.visible_log_text();
        if content.is_empty() {
            self.status = "Log is empty — nothing to save.".into();
            return;
        }
        let label = if self.selected.is_empty() {
            "stack".to_string()
        } else {
            self.selected.join("-")
        };
        let stamp = chrono::Local::now().format("%Y%m%d_%H%M%S").to_string();
        let dir = paths::logs_dir();
        if let Err(e) = std::fs::create_dir_all(&dir) {
            self.status = format!("Save failed: {e}");
            return;
        }
        let target = dir.join(format!("{label}_{stamp}.log"));
        match std::fs::write(&target, format!("{content}\n")) {
            Ok(()) => self.status = format!("Log saved: {}", target.display()),
            Err(e) => self.status = format!("Save failed: {e}"),
        }
    }

    pub fn clear_log(&mut self) {
        self.raw_lines.clear();
        self.filtered.clear();
        self.filter_sig = (String::new(), String::new(), 0);
    }

    // ------------------------------------------------------------ shell ---

    pub fn toggle_shell(&mut self, ctx: &egui::Context) {
        if self.shell.as_ref().map(|s| s.active()).unwrap_or(false) {
            self.close_shell();
            return;
        }
        let profile = self.current_profile();
        if profile.kind != "local" {
            self.status = "Shell is only available for the local profile.".into();
            return;
        }
        let Some(svc) = self.registry.services.get(&self.shell_pick) else {
            return;
        };
        let container = if svc.container_name.is_empty() {
            svc.id.clone()
        } else {
            svc.container_name.clone()
        };
        self.shell_lines.clear();
        let pipe = self.shell_pipe.clone();
        let ctx_cb = ctx.clone();
        match crate::shell::ShellSession::open(&container, move |text| {
            pipe.push(&text);
            ctx_cb.request_repaint();
        }) {
            Ok(session) => {
                self.shell = Some(session);
                self.status = format!("Shell attached: {container} (bash/sh)");
            }
            Err(e) => {
                self.status = format!("Shell failed: {e}");
            }
        }
    }

    pub fn close_shell(&mut self) {
        if let Some(mut session) = self.shell.take() {
            session.close();
        }
        self.status = "Shell closed.".into();
    }

    pub fn send_shell(&mut self, text: &str) {
        if let Some(session) = &self.shell {
            session.send(&format!("{text}\n"));
        }
    }
}
