//! Main application state and eframe::App implementation (Rev. 86).
//!
//! Thread rule: workers never touch egui. Every result is posted through one
//! event channel that the update() tick drains (100 ms repaint cadence) —
//! the proven Rev. 43 model, now on tokio + egui.

use eframe::egui;
use std::collections::{HashMap, HashSet, VecDeque};
use std::sync::atomic::AtomicBool;
use std::sync::mpsc::{channel, Receiver, Sender};
use std::sync::{Arc, Mutex, RwLock};
use std::time::{Duration, Instant};

use tokio::sync::Notify;
use tokio::task::JoinHandle;

use crate::logs::{LogPipeline, LOG_FLUSH_LINES, LOG_MAX_LINES};
use crate::poller::{collect_snapshot, StatusSnapshot};
use crate::profiles::{ConnectionProfile, ProfileStore};
use crate::registry::Registry;
use crate::state_model::StateModel;
use crate::theme;
use crate::transport::Transport;

pub const UI_TICK: Duration = Duration::from_millis(100);

#[derive(Clone, Copy, PartialEq, Eq, Default)]
pub enum Tab {
    #[default]
    Logs,
    Shell,
}

/// Background → UI events drained on the egui update tick.
pub enum AppEvent {
    Snapshot(Box<StatusSnapshot>),
    ActionDone { label: String, rc: i32 },
    StreamState(bool),
    Status(String),
    ProfileTest(bool, String),
    SeedDone { mode: String, rc: i32 },
}

/// Profile editor dialog state (all fields as plain strings).
#[derive(Default)]
pub struct ProfileEditor {
    pub selected: String,
    pub name: String,
    pub kind: usize,
    pub host: String,
    pub port: String,
    pub ssh_user: String,
    pub ssh_key: String,
    pub docker_context: String,
    pub compose_dir: String,
    pub env_text: String,
    pub result: String,
    pub result_kind: u8,
}

/// All dialog visibility flags and transient dialog data.
pub struct DialogState {
    pub profiles_open: bool,
    pub pos_open: bool,
    pub sso_open: bool,
    pub info_open: bool,
    pub help_open: bool,
    pub scenarios_open: bool,
    pub seeds_open: bool,
    pub quicklaunch_open: bool,
    pub confirm_stop_all: bool,
    pub editor: ProfileEditor,
    pub seed_target: usize,
    pub seed_modules: [bool; 5],
}

impl Default for DialogState {
    fn default() -> Self {
        Self {
            profiles_open: false,
            pos_open: false,
            sso_open: false,
            info_open: false,
            help_open: false,
            scenarios_open: false,
            seeds_open: false,
            quicklaunch_open: false,
            confirm_stop_all: false,
            editor: ProfileEditor::default(),
            seed_target: 0,
            seed_modules: [true; 5],
        }
    }
}

pub struct CinemaApp {
    pub registry: Arc<Registry>,
    pub model: StateModel,
    pub profiles: ProfileStore,
    pub profile_shared: Arc<RwLock<ConnectionProfile>>,
    pub snapshot: StatusSnapshot,
    pub pipeline: Arc<LogPipeline>,
    pub shell_pipe: Arc<LogPipeline>,
    pub tx: Sender<AppEvent>,
    pub rx: Receiver<AppEvent>,
    pub rt: tokio::runtime::Runtime,
    pub refresh: Arc<Notify>,
    pub stream_handles: Vec<JoinHandle<()>>,
    pub streaming: bool,
    pub shell: Option<crate::shell::ShellSession>,
    pub busy: bool,
    pub status: String,
    pub last_poll: String,
    pub expanded_groups: HashSet<String>,
    pub expanded_subs: HashSet<String>,
    pub selected: Vec<String>,
    pub raw_lines: VecDeque<String>,
    pub shell_lines: VecDeque<String>,
    pub filtered: Vec<String>,
    pub filter_sig: (String, String, usize),
    pub search: String,
    pub level: String,
    pub tail: String,
    pub pick: String,
    pub shell_pick: String,
    pub shell_input: String,
    pub terminal_visible: bool,
    pub tab: Tab,
    pub stats: Arc<Mutex<HashMap<String, (String, String)>>>,
    pub stats_at: Arc<Mutex<Option<Instant>>>,
    pub stats_busy: Arc<AtomicBool>,
    pub want_stats: bool,
    pub dialogs: DialogState,
}

impl CinemaApp {
    pub fn new(cc: &eframe::CreationContext<'_>, registry: Registry) -> Self {
        let ctx = cc.egui_ctx.clone();
        ctx.set_visuals(egui::Visuals::dark());
        // Rev. 87: larger base fonts, hit targets and spacing (UI ergonomics).
        theme::apply_ui_scale(&ctx);
        let registry = Arc::new(registry);
        let model = StateModel::new(&registry);
        let profiles = ProfileStore::load();
        let active = profiles.active_profile();
        let profile_shared = Arc::new(RwLock::new(active));
        let (tx, rx) = channel::<AppEvent>();
        let rt = tokio::runtime::Builder::new_multi_thread()
            .worker_threads(2)
            .enable_all()
            .build()
            .expect("tokio runtime");
        let expanded_groups: HashSet<String> =
            registry.groups.iter().map(|g| g.id.clone()).collect();
        let mut expanded_subs: HashSet<String> = HashSet::new();
        for g in &registry.groups {
            for (sg, _t) in &g.subgroups {
                expanded_subs.insert(format!("{}/{}", g.id, sg));
            }
        }
        let refresh = Arc::new(Notify::new());
        let app = Self {
            registry,
            model,
            profiles,
            profile_shared,
            snapshot: StatusSnapshot::default(),
            pipeline: Arc::new(LogPipeline::new()),
            shell_pipe: Arc::new(LogPipeline::new()),
            tx,
            rx,
            rt,
            refresh,
            stream_handles: Vec::new(),
            streaming: false,
            shell: None,
            busy: false,
            status: "Ready. Toggle services, then press Start Stack.".into(),
            last_poll: String::new(),
            expanded_groups,
            expanded_subs,
            selected: Vec::new(),
            raw_lines: VecDeque::new(),
            shell_lines: VecDeque::new(),
            filtered: Vec::new(),
            filter_sig: (String::new(), "All".into(), 0),
            search: String::new(),
            level: "All".into(),
            tail: "200".into(),
            // Rev. 87: `web` (monolith) was removed from the registry — the
            // public split-stack container is the default logs/shell target.
            pick: "public-web".into(),
            shell_pick: "public-web".into(),
            shell_input: String::new(),
            terminal_visible: true,
            tab: Tab::Logs,
            stats: Arc::new(Mutex::new(HashMap::new())),
            stats_at: Arc::new(Mutex::new(None)),
            stats_busy: Arc::new(AtomicBool::new(false)),
            want_stats: false,
            dialogs: DialogState::default(),
        };
        app.spawn_poller(&ctx);
        app
    }

    /// Start the single-flight status poller loop (3 s → 10 s back-off).
    pub fn spawn_poller(&self, ctx: &egui::Context) {
        let registry = self.registry.clone();
        let profile = self.profile_shared.clone();
        let refresh = self.refresh.clone();
        let tx = self.tx.clone();
        let ctx = ctx.clone();
        self.rt.spawn(async move {
            let mut errors: u32 = 0;
            loop {
                let current = profile.read().unwrap().clone();
                let transport = Transport::new(current);
                let snapshot = collect_snapshot(&registry, &transport).await;
                errors = if snapshot.error.is_empty() { 0 } else { errors + 1 };
                let _ = tx.send(AppEvent::Snapshot(Box::new(snapshot)));
                ctx.request_repaint();
                let wait = if errors > 0 { 10 } else { 3 };
                tokio::select! {
                    _ = tokio::time::sleep(Duration::from_secs(wait)) => {}
                    _ = refresh.notified() => {}
                }
            }
        });
    }

    pub fn current_profile(&self) -> ConnectionProfile {
        self.profile_shared.read().unwrap().clone()
    }

    pub fn current_transport(&self) -> Transport {
        Transport::new(self.current_profile())
    }

    /// Ask the poller for an immediate refresh.
    pub fn request_refresh(&mut self) {
        self.status = "Refreshing container status …".into();
        self.refresh.notify_one();
    }

    fn poll_events(&mut self) {
        while let Ok(event) = self.rx.try_recv() {
            match event {
                AppEvent::Snapshot(snap) => {
                    if let Some(stamp) = epoch_to_hms(snap.polled_at) {
                        self.last_poll = stamp;
                    }
                    self.snapshot = *snap;
                }
                AppEvent::ActionDone { label, rc } => {
                    self.busy = false;
                    self.pipeline.push(&format!("[ui] {label} → rc={rc}\n"));
                    self.status = format!("{label} finished (rc={rc}).");
                    self.request_refresh();
                }
                AppEvent::StreamState(active) => {
                    self.streaming = active;
                    if !active {
                        self.status = "Log stream ended.".into();
                    }
                }
                AppEvent::Status(text) => self.status = text,
                AppEvent::ProfileTest(ok, text) => {
                    self.dialogs.editor.result = text;
                    self.dialogs.editor.result_kind = if ok { 1 } else { 2 };
                }
                AppEvent::SeedDone { mode, rc } => {
                    self.status = format!("seed_massive {mode} finished (rc={rc}).");
                    self.request_refresh();
                }
            }
        }
    }

    fn drain_logs(&mut self) {
        let batch = self.pipeline.drain_batch(LOG_FLUSH_LINES);
        if !batch.is_empty() {
            self.raw_lines.extend(batch);
            while self.raw_lines.len() > LOG_MAX_LINES {
                self.raw_lines.pop_front();
            }
        }
        let shell_batch = self.shell_pipe.drain_batch(120);
        if !shell_batch.is_empty() {
            self.shell_lines.extend(shell_batch);
            while self.shell_lines.len() > 4000 {
                self.shell_lines.pop_front();
            }
        }
    }
}

/// Format an epoch timestamp as local HH:MM:SS.
pub fn epoch_to_hms(epoch: f64) -> Option<String> {
    if epoch <= 0.0 {
        return None;
    }
    let secs = epoch as i64;
    let dt = chrono::DateTime::from_timestamp(secs, 0)?;
    let local = dt.with_timezone(&chrono::Local);
    Some(local.format("%H:%M:%S").to_string())
}

impl eframe::App for CinemaApp {
    fn update(&mut self, ctx: &egui::Context, _frame: &mut eframe::Frame) {
        self.poll_events();
        self.drain_logs();
        self.draw_ui(ctx);
        self.maybe_spawn_stats();
        ctx.request_repaint_after(UI_TICK);
    }
}

/// Launch the native GUI (blocks until the window closes).
pub fn run_gui(registry: Registry) -> Result<(), String> {
    use eframe::egui::ViewportBuilder;
    let title = format!(
        "{} {} — dev container administration",
        crate::paths::APP_NAME,
        crate::paths::APP_VERSION
    );
    let options = eframe::NativeOptions {
        viewport: ViewportBuilder::default()
            .with_title(title)
            // Rev. 87: roomier default window for the larger UI scale.
            .with_inner_size([1480.0, 960.0])
            .with_min_inner_size([1180.0, 760.0]),
        ..Default::default()
    };
    eframe::run_native(
        "cinema-containercontrol",
        options,
        Box::new(move |cc| Ok(Box::new(CinemaApp::new(cc, registry)))),
    )
    .map_err(|e| format!("eframe: {e:?}"))
}
