#!/usr/bin/env python3
"""
CINEHAUS Control Center – Rev. 43 (sidebar + control panel).

Layout (sidebar + one main column)
    sidebar     brand · running counter · service list (state dots) · nav
    header      title · preset · Start / Stop / Refresh
    banner      only visible on privilege or docker problems
    containers  per-container ON/OFF switches (single source of truth:
                dev_and_test/tools_dev/stack_registry.json → dev_and_test/tools_dev/stack_model.py)
    console     docker log tail / live stream for the selected row
    status      last action + last poll time

Rev. 43 – what was removed and why
  * RAM budget strip (progress bar, planned-GB label, flag preview) and the
    CPU/RAM/Disk gauges: not needed to operate the stack. The budget guard
    still asks before an over-budget start (F-12) – it has no bar any more.
  * Consequently the /proc sampler thread, `Metrics`, `Gauge`, the pure
    /proc helpers and the integration-flag preview line are gone; nothing is
    sampled any more.
  * "Admin" per-row button: it opened exactly the endpoint link (or
    phpMyAdmin for db) and silently rewrote the log target – dead coupling.
  * Sidebar "Host metrics / x % RAM" footer, unused `urllib.request` import,
    and the duplicated `_poll_*` chains.
  * `sudo` requirement: the GUI never needs root. Started via `sudo` it drops
    the privileges and re-execs itself as `$SUDO_USER` (`--allow-root` skips
    that, debug only), so switch state, logs and the X session stay with the
    desktop user instead of root.

Stability / threading model
  * Tk is touched by the main thread only: every worker result is handed
    over through one bounded callback queue drained by a 100 ms tick.
  * Status: one daemon poller with single-flight semantics (the next poll
    starts only after the previous docker call returned).
  * Stack actions: a bounded ThreadPoolExecutor (4 workers) plus a
    non-blocking lock, so two `compose up` runs can never overlap
    (Rev. 40 "No such container" bug); buttons disable while busy.
  * Logs: bounded queue (drop-oldest), line cap in the textbox, stream
    token so stale readers cannot write into a new stream, process group
    kill on stop/close.

Run (as your own user – Docker access comes from the `docker` group):
    python3 dev_and_test/tools_dev/cinehaus_control_gui.py
    python3 dev_and_test/tools_dev/cinehaus_control_gui.py            # repo-root compat symlink

The dev compose project is found automatically (Rev. 47):
dev_and_test/docker_dev/ (current layout), <repo>/docker/dev (symlink) or
<checkout>/docker/dev (legacy layout). CINEHAUS_COMPOSE_DIR overrides it.

Headless diagnostics (no X server, no Tk needed):
    python3 dev_and_test/tools_dev/cinehaus_control_gui.py --self-check

Requirements: python3-tk + customtkinter, Docker Engine with the compose
plugin, and your user in the `docker` group. The GUI never talks to the
Docker socket – all container calls go through dev_and_test/tools_dev/stack_executor.py.
"""

from __future__ import annotations

import contextlib
import datetime as _dt
import json
import os
import queue
import signal
import subprocess
import sys
import threading
import time
import traceback
import webbrowser
from collections.abc import Callable, Sequence
from concurrent.futures import ThreadPoolExecutor
from dataclasses import dataclass, field
from typing import Any

import stack_executor as executor  # subprocess → docker CLI only (audit §4.1)
from stack_model import (COMPOSE_DIR, COMPOSE_DIR_CANDIDATES, REPO_ROOT,
                         StackModel)

# ---------------------------------------------------------------------------
# Tk / customtkinter are imported defensively: `--self-check` has to work on
# a headless server (CI) where no X server and no Tk bindings exist.
# ---------------------------------------------------------------------------
try:
    import tkinter as tk
    from tkinter import messagebox
except ModuleNotFoundError:              # pragma: no cover – headless
    tk = None                            # type: ignore[assignment]
    messagebox = None                    # type: ignore[assignment]

try:
    import customtkinter as ctk
except ModuleNotFoundError:              # pragma: no cover – headless
    ctk = None                           # type: ignore[assignment]

GUI_TOOLKIT_MISSING = (
    "python3-tk is not installed" if tk is None
    else ("customtkinter is not installed" if ctk is None else "")
)
# Stub base keeps the class definition importable without a GUI toolkit.
_WINDOW_BASE: Any = ctk.CTk if ctk is not None else object

# Rev. 47: COMPOSE_DIR comes from stack_model (layout-aware: dev_and_test/
# docker_dev in the consolidated tree, dev_and_test/docker_dev in the legacy layout).
LOG_DIR = REPO_ROOT / "logs"

# ---- colours (dark theme) -------------------------------------------------
# Rev. 83 (S7): Boutique Cinema palette — obsidian/velvet + champagne gold
# (aligned with app/assets/css/tokens.css: #0b0d12 / #141821 / #d4af37 / #e5c158).
ACCENT = "#d4af37"
ACCENT_HOVER = "#e5c158"
WINDOW_BG = "#0b0d12"
CARD_BG = "#141821"
ROW_BG = "#1c2230"
ROW_SELECTED = "#3a3220"
ROW_DISABLED = "#15171d"
TEXT_MAIN = "#eef1f8"
TEXT_DIM = "#9aa3b5"
OK_GREEN = "#34d399"
WARN_YELLOW = "#e5c158"
OVER_RED = "#f87171"
BANNER_BG = "#3a2a12"
DOT_OFF = "#4a4a55"
BTN_STOP = "#a8433e"
BTN_STOP_HOVER = "#8f3733"
BTN_RESTART = "#b07a35"
BTN_RESTART_HOVER = "#96662c"
BTN_LOGS = "#3f639c"
BTN_LOGS_HOVER = "#35547f"
BTN_START = "#2e9e5b"
BTN_START_HOVER = "#26844c"
BTN_GLOBAL = "#2e2e38"
BTN_GLOBAL_HOVER = "#3c3c48"
TERM_BG = "#141019"
TERM_FG = "#e8e2d6"
SIDEBAR_BG = "#1a1a21"
MONO_FAMILY = "DejaVu Sans Mono"

STATE_COLORS = {
    "running": OK_GREEN, "healthy": OK_GREEN, "starting": WARN_YELLOW,
    "restarting": WARN_YELLOW, "created": WARN_YELLOW, "paused": WARN_YELLOW,
    "off": DOT_OFF, "exited": OVER_RED, "dead": OVER_RED,
    "unreachable": OVER_RED, "unknown": TEXT_DIM,
}
TIER_LABELS = {"core": "CORE", "tool": "TOOL", "integration": "INT"}
ICONS = {
    "web": "🌐", "db": "🗄️", "phpmyadmin": "🧰", "nextcloud": "☁️",
    "ldap": "🔑", "lam": "🗝️", "collabora": "📝", "coturn": "📞",
    "stalwart-mail": "✉️", "sim-payment": "💳", "sim-mail": "📨",
}
# ---- Rev. 60C (T4.3) / Rev. 71 (S4): grouped service categories -----------
# Group ids mirror stack_registry.json `group` values (SPEC_control_gui_upgrade §2.1).
SERVICE_GROUPS = (
    ("core", "1 · Core Stack"),
    ("identity", "2 · Identity & Groupware"),
    ("email", "3 · Mail"),
    ("erp", "4 · ERP & Invoicing"),
    ("tools", "5 · Tools & Simulation"),
    ("sim_hardware", "6 · Simulators — Hardware"),
    ("sim_pos", "7 · Simulators — POS"),
    ("sim_gate", "8 · Simulators — Gate"),
    ("sim_chaos", "9 · Simulators — Chaos"),
    ("sim_foyer", "10 · Simulators — Foyer/A11y"),
    ("sim_data", "11 · Simulators — Data"),
)
SERVICE_GROUP_MAP = {
    # Rev. 67 (WP4): phpMyAdmin joins Core (next to MariaDB); Redis joins
    # Identity & Groupware (next to Collabora) — matches stack_registry.json.
    "web": "core", "db": "core", "phpmyadmin": "core",
    "ldap": "identity", "lam": "identity", "nextcloud": "identity",
    "nextcloud-db": "identity", "collabora": "identity", "stalwart-mail": "email",
    "redis": "identity", "mqtt": "tools", "dozzle": "tools",
    "dolibarr": "erp", "invoice-ninja": "erp",
}


def service_group(sid: str, service: Any = None) -> str:
    """Group id: explicit registry `group` first, then the static map (else group 3)."""
    gruppe = str(getattr(service, "group", "") or "")
    if gruppe in {g for g, _label in SERVICE_GROUPS}:
        return gruppe
    return SERVICE_GROUP_MAP.get(sid, "tools")


# ---- Rev. 60C (T4.4): POS payment simulator (Bar & Karte outcomes) --------
POS_SIM_PATH = REPO_ROOT / "dev_and_test" / "simulations" / "pos_terminal_state.json"
POS_SIM_OUTCOMES = {"karte": ("ok", "reject", "timeout"), "bar": ("ok", "reject")}


def _pos_sim_state() -> dict[str, str]:
    """Whole simulator state (defaults: karte=ok, bar=ok)."""
    zustand = {"karte": "ok", "bar": "ok"}
    try:
        data = json.loads(POS_SIM_PATH.read_text(encoding="utf-8"))
    except (OSError, ValueError, AttributeError, TypeError):
        return zustand
    if isinstance(data, dict):
        for art, erlaubt in POS_SIM_OUTCOMES.items():
            wert = str(data.get(art, "ok"))
            if wert in erlaubt:
                zustand[art] = wert
    return zustand


def pos_sim_read(art: str = "karte") -> str:
    """Current simulated outcome for a payment type ('karte' or 'bar')."""
    return _pos_sim_state().get(art, "ok")


def pos_sim_write(outcome: str, art: str = "karte") -> bool:
    """Atomically write one simulated outcome (temp file + os.replace)."""
    if art not in POS_SIM_OUTCOMES or outcome not in POS_SIM_OUTCOMES[art]:
        return False
    zustand = _pos_sim_state()
    zustand[art] = outcome
    zustand["updated"] = _dt.datetime.now().isoformat(timespec="seconds")
    tmp = POS_SIM_PATH.with_suffix(".json.tmp")
    try:
        POS_SIM_PATH.parent.mkdir(parents=True, exist_ok=True)
        tmp.write_text(json.dumps(zustand), encoding="utf-8")
        os.replace(tmp, POS_SIM_PATH)
        return True
    except OSError:
        return False


# ---- Rev. 72 (Slice 3): LDAP SSO bridge helpers -----------------------------
SSO_INTEGRATIONS_PATH = REPO_ROOT / "dev_and_test" / "docker_dev" / "integrations.json"
SSO_ENV_PATH = REPO_ROOT / "dev_and_test" / "docker_dev" / ".env"


def _sso_env_wert(key: str) -> str:
    """Value of KEY=... in dev_and_test/docker_dev/.env ('' when missing)."""
    try:
        for line in SSO_ENV_PATH.read_text(encoding="utf-8").splitlines():
            if line.strip().startswith(key + "="):
                return line.split("=", 1)[1].strip().strip('"').strip("'")
    except OSError:
        return ""
    return ""


def sso_flag_read() -> bool:
    """Current `sso` integration flag in integrations.json."""
    try:
        data = json.loads(SSO_INTEGRATIONS_PATH.read_text(encoding="utf-8"))
        return bool((data.get("flags") or {}).get("sso", False))
    except (OSError, ValueError, AttributeError, TypeError):
        return False


def sso_flag_write(enabled: bool) -> bool:
    """Set the `sso` flag in integrations.json (atomic temp-file replace)."""
    try:
        data = json.loads(SSO_INTEGRATIONS_PATH.read_text(encoding="utf-8"))
    except (OSError, ValueError):
        data = {"version": 1, "flags": {}}
    if not isinstance(data, dict):
        data = {"version": 1, "flags": {}}
    flags = data.get("flags")
    if not isinstance(flags, dict):
        flags = {}
    flags["sso"] = bool(enabled)
    data["flags"] = flags
    tmp = SSO_INTEGRATIONS_PATH.with_suffix(".json.tmp")
    try:
        tmp.write_text(json.dumps(data, indent=2) + "\n", encoding="utf-8")
        os.replace(tmp, SSO_INTEGRATIONS_PATH)
        return True
    except OSError:
        return False


def sso_env_secret_present() -> bool:
    """CINEHAUS_SSO_SECRET set (min 16 chars) in the dev .env?"""
    return len(_sso_env_wert("CINEHAUS_SSO_SECRET")) >= 16


def sso_verify_text() -> str:
    """Compact SSO verification summary (flag · secret · handoff consumer)."""
    flag = "ON" if sso_flag_read() else "OFF"
    secret = "set" if sso_env_secret_present() else "MISSING (CINEHAUS_SSO_SECRET)"
    handoff = ("configured" if _sso_env_wert("CINEHAUS_SSO_HANDOFF_URL")
               else "not configured")
    return f"SSO flag: {flag}  |  secret: {secret}  |  handoff: {handoff}"


PRESET_LABELS = {"full": "Full", "core": "Core only", "custom": "Custom"}
PRESET_KEYS = {label: key for key, label in PRESET_LABELS.items()}

# Column weights are shared by the header row and the data rows so that the
# columns stay aligned without a table widget.
COLUMN_WEIGHTS = (1, 1, 5, 2, 2, 3, 4)

# ---- timings / limits -----------------------------------------------------
STATUS_INTERVAL_S = 5.0         # docker calls are expensive → slower cadence
UI_TICK_MS = 100                # callback + log flush cadence
CALLBACK_BUDGET = 64            # max UI callbacks per tick (input stays live)
LOG_QUEUE_LIMIT = 4000          # bounded queue: a chatty stream cannot eat RAM
LOG_FLUSH_LINES = 250           # lines inserted per tick
LOG_MAX_LINES = 5000            # textbox cap (oldest lines get trimmed)
STREAM_TAIL = 50
STREAM_GRACE_S = 2.0            # SIGTERM → SIGKILL grace for `compose logs -f`
TAIL_DEFAULT = 200
TAIL_MAX = 5000


# ---------------------------------------------------------------------------
# Pure helpers – no Tk, no subprocess (except _docker_version), unit-testable
# ---------------------------------------------------------------------------
def state_color(state: str) -> str:
    return STATE_COLORS.get(state, TEXT_DIM)


def privilege_message() -> str:
    """Empty for a normal user; an actionable warning when started as root."""
    if os.geteuid() != 0:
        return ""
    return ("Running as root is not supported – Docker access comes from the "
            "'docker' group (sudo usermod -aG docker $USER). Start this GUI "
            "without sudo.")


def _docker_version() -> tuple[int, str]:
    """Docker server version probe – (rc, text); never raises."""
    try:
        proc = subprocess.run(
            ["docker", "version", "--format", "{{.Server.Version}}"],
            capture_output=True, text=True, timeout=8,
        )
        return proc.returncode, (proc.stdout or proc.stderr).strip()
    except FileNotFoundError:
        return 127, "docker not found in PATH"
    except subprocess.TimeoutExpired:
        return 124, "docker version timed out"
    except OSError as exc:
        return 1, f"docker probe failed: {exc}"


# ---------------------------------------------------------------------------
# Status snapshot handed from the poller thread to the UI thread
# ---------------------------------------------------------------------------
@dataclass(frozen=True)
class StatusSnapshot:
    states: dict[str, str] = field(default_factory=dict)
    endpoints: dict[str, str] = field(default_factory=dict)
    running: int = 0
    error: str = ""


class TaskRunner:
    """Bounded worker pool with one thread-safe bridge to the Tk main loop.

    Workers never touch widgets: they either return immediately or post a
    zero-argument callback. `drain()` is called from the UI tick and is the
    only place where those callbacks run.
    """

    def __init__(self, workers: int = 4) -> None:
        self._pool = ThreadPoolExecutor(max_workers=workers,
                                        thread_name_prefix="ch-task")
        self._callbacks: queue.Queue[Callable[[], None]] = queue.Queue()
        self._on_error: Callable[[str], None] | None = None
        self._closed = False

    def set_on_error(self, callback: Callable[[str], None]) -> None:
        self._on_error = callback

    def submit(self, fn: Callable[[], None]) -> None:
        if not self._closed:
            self._pool.submit(self._guard, fn)

    def post(self, callback: Callable[[], None]) -> None:
        if not self._closed:
            self._callbacks.put(callback)

    def post_error(self, text: str) -> None:
        on_error = self._on_error
        if on_error is None or self._closed:
            print(text, file=sys.stderr)
            return
        self._callbacks.put(lambda: on_error(text))

    def _guard(self, fn: Callable[[], None]) -> None:
        try:
            fn()
        except Exception:                       # noqa: BLE001 – never kill the UI
            self.post_error("worker failed:\n" + traceback.format_exc(limit=2))

    def drain(self, budget: int = CALLBACK_BUDGET) -> None:
        for _ in range(budget):
            try:
                callback = self._callbacks.get_nowait()
            except queue.Empty:
                return
            try:
                callback()
            except Exception:                   # noqa: BLE001 – keep the loop alive
                traceback.print_exc()

    def shutdown(self) -> None:
        self._closed = True
        self._pool.shutdown(wait=False, cancel_futures=True)


# ---------------------------------------------------------------------------
# Main window
# ---------------------------------------------------------------------------
class ControlCenter(_WINDOW_BASE):
    """Sidebar + control panel – see the module docstring."""

    def __init__(self) -> None:
        super().__init__()
        self.title("CINEHAUS Control Center – dev stack")
        self.geometry("1180x860")
        self.minsize(1000, 700)
        self.configure(fg_color=WINDOW_BG)

        # ---- model / worker bridge -------------------------------------
        self.model = StackModel()
        self.runner = TaskRunner()
        self.runner.set_on_error(self._on_worker_error)

        # ---- UI state ---------------------------------------------------
        self.status_map: dict[str, str] = {}
        self.endpoint_map: dict[str, str] = {}
        self.rows: dict[str, dict[str, Any]] = {}
        self.side_items: dict[str, dict[str, Any]] = {}
        self._action_lock = threading.Lock()
        self._action_buttons: list[Any] = []

        # ---- log pipeline (bounded) -------------------------------------
        self.log_queue: queue.Queue[str] = queue.Queue(maxsize=LOG_QUEUE_LIMIT)
        self.log_stream: subprocess.Popen[str] | None = None
        self._stream_token = 0
        self._closing = False
        self._dropped_log_lines = 0
        self._log_lines = 0

        # ---- background control -----------------------------------------
        self._stop = threading.Event()
        self._status_now = threading.Event()
        self._docker_error = ""
        self._privilege_warning = privilege_message()

        # ---- fonts / variables -------------------------------------------
        self.font_title = ctk.CTkFont(size=18, weight="bold")
        self.font_section = ctk.CTkFont(size=14, weight="bold")
        self.font_mono = ctk.CTkFont(family=MONO_FAMILY, size=11)
        self.log_service = tk.StringVar(value=self.model.ordered_ids()[0])
        self.tail_lines = tk.StringVar(value=str(TAIL_DEFAULT))
        self.preset_var = tk.StringVar(
            value=PRESET_LABELS[self.model.current_preset()])
        self.last_poll_var = tk.StringVar(value="")
        self.switch_vars: dict[str, tk.BooleanVar] = {}

        # ---- build + start ------------------------------------------------
        self._build_ui()
        self._apply_row_states()
        self._refresh_banner()
        self.set_status("Ready. Switch rows, then press “Start stack”.")
        self.protocol("WM_DELETE_WINDOW", self.on_close)
        self.after(UI_TICK_MS, self._tick)
        self._start_background()

    # ------------------------------------------------------------- layout --
    def _build_ui(self) -> None:
        self.grid_columnconfigure(1, weight=1)
        self.grid_rowconfigure(2, weight=5)      # container table grows first
        self.grid_rowconfigure(3, weight=4)      # console second
        self._build_sidebar()
        self._build_header()
        self._build_banner()
        self._build_containers()
        self._build_console()
        self._build_statusbar()

    # ------------------------------------------------------------ sidebar --
    def _build_sidebar(self) -> None:
        bar = ctk.CTkFrame(self, width=236, corner_radius=0, fg_color=SIDEBAR_BG)
        bar.grid(row=0, column=0, rowspan=5, sticky="ns")
        bar.grid_propagate(False)
        bar.grid_columnconfigure(0, weight=1)
        bar.grid_rowconfigure(1, weight=1)

        brand = ctk.CTkFrame(bar, fg_color="transparent")
        brand.grid(row=0, column=0, sticky="ew", padx=12, pady=(14, 6))
        ctk.CTkLabel(brand, text="🎬  CINEHAUS", anchor="w",
                     font=ctk.CTkFont(size=16, weight="bold"),
                     text_color=TEXT_MAIN).pack(anchor="w")
        self.side_running_label = ctk.CTkLabel(
            brand, text=f"dev_and_test/docker_dev · –/{len(self.model.services)} running",
            anchor="w", font=ctk.CTkFont(size=11), text_color=TEXT_DIM)
        self.side_running_label.pack(anchor="w", pady=(2, 0))

        self.side_list = ctk.CTkFrame(bar, fg_color="transparent")
        self.side_list.grid(row=1, column=0, sticky="nsew", padx=6)
        for sid in self.model.ordered_ids():
            self._build_side_item(sid)

        nav = ctk.CTkFrame(bar, fg_color="transparent")
        nav.grid(row=2, column=0, sticky="ew", padx=6, pady=(4, 12))
        for text, command in (("Scenarios", self.open_scenarios),
                              ("Seeds", self.open_seeds),
                              ("Logs filter", self.open_logs_tab),
                              ("Quick Launch", self.open_quicklaunch),
                              ("Connection tests", self.run_tests),
                              ("IAM sync", self.iam_sync),
                              ("Help", self.show_help)):
            ctk.CTkButton(nav, text=text, anchor="w", height=30,
                          fg_color="transparent", hover_color=ROW_BG,
                          text_color=TEXT_MAIN, font=ctk.CTkFont(size=11),
                          command=command).pack(fill="x", pady=1)

        # Rev. 60C (T4.4): POS simulator panel — writes pos_terminal_state.json.
        pos_box = ctk.CTkFrame(bar, fg_color="transparent")
        pos_box.grid(row=3, column=0, sticky="ew", padx=12, pady=(0, 12))
        ctk.CTkLabel(pos_box, text="POS-Simulation", anchor="w",
                     font=ctk.CTkFont(size=11, weight="bold"),
                     text_color=TEXT_MAIN).pack(anchor="w")
        ctk.CTkLabel(pos_box, text="Bar", anchor="w",
                     font=ctk.CTkFont(size=10),
                     text_color=TEXT_DIM).pack(anchor="w", pady=(4, 0))
        self.pos_sim_bar_var = tk.StringVar(value=pos_sim_read("bar"))
        ctk.CTkSegmentedButton(
            pos_box, values=list(POS_SIM_OUTCOMES["bar"]), variable=self.pos_sim_bar_var,
            command=lambda value: self.set_pos_sim(value, "bar"),
            font=ctk.CTkFont(size=10), height=26,
        ).pack(fill="x", pady=(2, 0))
        ctk.CTkLabel(pos_box, text="Karte", anchor="w",
                     font=ctk.CTkFont(size=10),
                     text_color=TEXT_DIM).pack(anchor="w", pady=(6, 0))
        self.pos_sim_var = tk.StringVar(value=pos_sim_read("karte"))
        ctk.CTkSegmentedButton(
            pos_box, values=list(POS_SIM_OUTCOMES["karte"]), variable=self.pos_sim_var,
            command=lambda value: self.set_pos_sim(value, "karte"),
            font=ctk.CTkFont(size=10), height=26,
        ).pack(fill="x", pady=(2, 0))

        # Rev. 61: dedicated simulator container quick controls (profile "sim").
        sim_row = ctk.CTkFrame(pos_box, fg_color="transparent")
        sim_row.pack(fill="x", pady=(6, 0))
        ctk.CTkButton(sim_row, text="Sim ▶", width=64, height=24,
                      fg_color=BTN_START, hover_color=BTN_START_HOVER,
                      font=ctk.CTkFont(size=10),
                      command=lambda: self.service_action("pos-simulator", "start")).pack(side="left", padx=(0, 4))
        ctk.CTkButton(sim_row, text="Sim ■", width=64, height=24,
                      fg_color=BTN_GLOBAL, hover_color=BTN_GLOBAL_HOVER,
                      font=ctk.CTkFont(size=10),
                      command=lambda: self.service_action("pos-simulator", "stop")).pack(side="left")

        # Rev. 72 (Slice 3): SSO & external services — belongs to the
        # "2 · Identity & Groupware" service group (LDAP · Nextcloud · SSO).
        sso_box = ctk.CTkFrame(bar, fg_color="transparent")
        sso_box.grid(row=4, column=0, sticky="ew", padx=12, pady=(0, 12))
        ctk.CTkLabel(sso_box, text="SSO & Externe Services", anchor="w",
                     font=ctk.CTkFont(size=11, weight="bold"),
                     text_color=TEXT_MAIN).pack(anchor="w")
        ctk.CTkLabel(sso_box, text="LDAP-SSO-Bridge (Flag sso)", anchor="w",
                     font=ctk.CTkFont(size=10),
                     text_color=TEXT_DIM).pack(anchor="w", pady=(4, 0))
        self.sso_var = tk.StringVar(value="ON" if sso_flag_read() else "OFF")
        ctk.CTkSegmentedButton(
            sso_box, values=["ON", "OFF"], variable=self.sso_var,
            command=lambda value: self.set_sso_flag(value == "ON"),
            font=ctk.CTkFont(size=10), height=26,
        ).pack(fill="x", pady=(2, 0))
        ctk.CTkButton(
            sso_box, text="SSO prüfen", height=24, fg_color=BTN_GLOBAL,
            hover_color=BTN_GLOBAL_HOVER, font=ctk.CTkFont(size=10),
            command=self.verify_sso).pack(fill="x", pady=(4, 0))

    # ---- Rev. 71 (S4/S11): gui_tabs windows ---------------------------------
    def open_scenarios(self) -> None:
        """Open the Scenarios window (chaos/simulator triggers)."""
        from gui_tabs import scenarios
        scenarios.open_window(self)

    def open_seeds(self) -> None:
        """Open the Seeds window (massive seed runner)."""
        from gui_tabs import seeds
        seeds.open_window(self)

    def open_logs_tab(self) -> None:
        """Open the Logs filter window."""
        from gui_tabs import logs as logs_tab
        logs_tab.open_window(self)

    def open_quicklaunch(self) -> None:
        """Open the Quick Launch window (UI targets + simulators)."""
        from gui_tabs import quicklaunch
        quicklaunch.open_window(self)

    def set_sso_flag(self, enabled: bool) -> None:
        """Rev. 72 (Slice 3): toggle the `sso` flag in integrations.json."""
        ok = sso_flag_write(enabled)
        self.set_status(
            f"SSO integration {'ON' if enabled else 'OFF'}"
            + ("" if ok else " (Schreiben fehlgeschlagen)")
        )

    def verify_sso(self) -> None:
        """Rev. 72 (Slice 3): verify flag + secret + handoff + live status endpoint."""
        text = sso_verify_text()
        self.set_status(text)
        self._queue_log("\n--- SSO verification ---\n" + text + "\n")

        def task() -> None:
            if self.model.effective("web"):
                ok = executor.probe_url(
                    "http://127.0.0.1:8081/index.php?seite=sso&aktion=status")
                detail = "status endpoint: OK" if ok else "status endpoint: FAIL"
            else:
                detail = "web row OFF – status probe skipped"
            self.runner.post(lambda: self.set_status(detail + "  |  " + text))
            self._queue_log("SSO: " + detail + "\n")

        self.runner.submit(task)

    def set_pos_sim(self, outcome: str, art: str = "karte") -> None:
        """Persist the simulated payment outcome (Rev. 60C, T4.4)."""
        ok = pos_sim_write(outcome, art)
        label = "Bar" if art == "bar" else "Karte"
        self.set_status(
            f"POS-Simulation: {label} → {outcome}"
            + ("" if ok else " (Schreiben fehlgeschlagen)")
        )

    def _build_side_item(self, sid: str) -> None:
        service = self.model.service(sid)
        item = ctk.CTkFrame(self.side_list, fg_color="transparent",
                            corner_radius=8, border_width=0, border_color=ACCENT)
        item.pack(fill="x", pady=1)
        item.grid_columnconfigure(1, weight=1)

        icon = ctk.CTkLabel(item, text=ICONS.get(sid, "📦"),
                            font=ctk.CTkFont(size=14))
        icon.grid(row=0, column=0, rowspan=2, padx=(8, 6), pady=4)
        name = ctk.CTkLabel(item, text=service.label, anchor="w",
                            font=ctk.CTkFont(size=11), text_color=TEXT_MAIN)
        name.grid(row=0, column=1, sticky="w")
        state = ctk.CTkLabel(item, text="off", anchor="w",
                             font=ctk.CTkFont(size=10), text_color=DOT_OFF)
        state.grid(row=1, column=1, sticky="w", pady=(0, 3))
        dot = ctk.CTkLabel(item, text="●", font=ctk.CTkFont(size=10),
                           text_color=DOT_OFF)
        dot.grid(row=0, column=2, rowspan=2, padx=(0, 8))

        for widget in (item, icon, name, state, dot):
            widget.bind("<Button-1>",
                        lambda _e, sid=sid: self._select_service(sid))
            widget.bind("<Double-Button-1>",
                        lambda _e, sid=sid: self.show_logs(sid))
        self.side_items[sid] = {"frame": item, "state": state, "dot": dot,
                                "name": name}

    def _build_header(self) -> None:
        head = ctk.CTkFrame(self, fg_color="transparent")
        head.grid(row=0, column=1, sticky="ew", padx=14, pady=(12, 4))
        head.grid_columnconfigure(0, weight=1)

        titles = ctk.CTkFrame(head, fg_color="transparent")
        titles.grid(row=0, column=0, sticky="w")
        ctk.CTkLabel(titles, text="Control Center", anchor="w",
                     font=self.font_title, text_color=TEXT_MAIN).pack(anchor="w")
        ctk.CTkLabel(titles, anchor="w", text_color=TEXT_DIM,
                     font=ctk.CTkFont(size=11),
                     text="per-container switches · Start/Stop · logs").pack(
            anchor="w", pady=(2, 0))

        controls = ctk.CTkFrame(head, fg_color="transparent")
        controls.grid(row=0, column=1, sticky="e")
        ctk.CTkSegmentedButton(
            controls, values=list(PRESET_LABELS.values()),
            variable=self.preset_var, command=self.apply_preset,
            selected_color=ACCENT, selected_hover_color=ACCENT_HOVER,
            font=ctk.CTkFont(size=11), height=30,
        ).pack(side="left", padx=(0, 10))

        self.start_button = ctk.CTkButton(
            controls, text="▶  Start stack", width=136, height=32,
            fg_color=BTN_START, hover_color=BTN_START_HOVER,
            command=self.start_stack)
        self.start_button.pack(side="left", padx=4)
        self.stop_button = ctk.CTkButton(
            controls, text="■  Stop all", width=108, height=32,
            fg_color=BTN_GLOBAL, hover_color=BTN_GLOBAL_HOVER,
            command=self.stop_all)
        self.stop_button.pack(side="left", padx=4)
        ctk.CTkButton(
            controls, text="⟳", width=36, height=32, fg_color=BTN_GLOBAL,
            hover_color=BTN_GLOBAL_HOVER,
            command=self.request_status_refresh).pack(side="left", padx=(4, 0))
        self._action_buttons.extend((self.start_button, self.stop_button))

    def _build_banner(self) -> None:
        """Thin warning strip – hidden until privilege/docker issues appear."""
        self.banner = ctk.CTkLabel(
            self, text="", anchor="w", fg_color=BANNER_BG,
            text_color=WARN_YELLOW, corner_radius=8, padx=12, pady=8,
            font=ctk.CTkFont(size=11))
        self.banner.grid(row=1, column=1, sticky="ew", padx=14, pady=(0, 4))
        self.banner.grid_remove()

    # ------------------------------------------------------ services table --
    def _build_containers(self) -> None:
        card = ctk.CTkFrame(self, fg_color=CARD_BG, corner_radius=12)
        card.grid(row=2, column=1, sticky="nsew", padx=14, pady=(4, 6))
        card.grid_columnconfigure(0, weight=1)
        card.grid_rowconfigure(2, weight=1)

        heading = ctk.CTkFrame(card, fg_color="transparent")
        heading.grid(row=0, column=0, sticky="ew", padx=14, pady=(10, 2))
        ctk.CTkLabel(heading, text="Per-container switches", anchor="w",
                     font=self.font_section,
                     text_color=TEXT_MAIN).pack(side="left")
        ctk.CTkLabel(heading, anchor="w", text_color=TEXT_DIM,
                     font=ctk.CTkFont(size=10),
                     text="OFF = not started · click a row to pick its log").pack(
            side="left", padx=(10, 0))

        col_head = ctk.CTkFrame(card, fg_color="transparent")
        # Right padding mirrors the scrollbar so header and rows line up.
        col_head.grid(row=1, column=0, sticky="ew", padx=(14, 30))
        titles = ("ON", "Tier", "Service", "Status", "RAM est.", "Endpoint",
                  "Actions")
        for column, (text, weight) in enumerate(zip(titles, COLUMN_WEIGHTS, strict=False)):
            col_head.grid_columnconfigure(column, weight=weight)
            ctk.CTkLabel(col_head, text=text, anchor="w", text_color=TEXT_DIM,
                         font=ctk.CTkFont(size=11, weight="bold")).grid(
                row=0, column=column, sticky="ew", padx=6)

        rows_box = ctk.CTkScrollableFrame(card, fg_color="transparent",
                                          corner_radius=0)
        rows_box.grid(row=2, column=0, sticky="nsew", padx=10,
                      pady=(2, 8))
        # Rev. 60C (T4.3): render rows in three groups.
        gruppen_reihenfolge = [g for g, _label in SERVICE_GROUPS]
        geordnet = sorted(
            self.model.ordered_ids(),
            key=lambda s: gruppen_reihenfolge.index(service_group(s, self.model.service(s))),
        )
        letzte_gruppe = None
        for sid in geordnet:
            gruppe = service_group(sid, self.model.service(sid))
            if gruppe != letzte_gruppe:
                gruppen_label = dict(SERVICE_GROUPS).get(gruppe, gruppe)
                ctk.CTkLabel(rows_box, text=gruppen_label, anchor="w",
                             font=ctk.CTkFont(size=11, weight="bold"),
                             text_color=ACCENT).pack(fill="x", padx=8, pady=(8, 2))
                letzte_gruppe = gruppe
            self._build_row(rows_box, sid)

    def _build_row(self, parent: Any, sid: str) -> None:
        service = self.model.service(sid)
        row = ctk.CTkFrame(parent, corner_radius=8, fg_color=ROW_BG,
                           border_width=0, border_color=ACCENT)
        row.pack(fill="x", pady=2, padx=4)
        for column, weight in enumerate(COLUMN_WEIGHTS):
            row.grid_columnconfigure(column, weight=weight)

        var = tk.BooleanVar(value=self.model.switch.get(sid, False))
        self.switch_vars[sid] = var
        switch = ctk.CTkSwitch(row, text="", variable=var, width=44,
                               onvalue=True, offvalue=False,
                               command=lambda name=sid: self.on_toggle(name))
        switch.grid(row=0, column=0, padx=(10, 4), pady=8)
        if service.locked:
            switch.select()
            switch.configure(state="disabled")

        ctk.CTkLabel(row, text=TIER_LABELS.get(service.tier, service.tier.upper()),
                     anchor="w", font=ctk.CTkFont(size=10, weight="bold"),
                     text_color=ACCENT if service.tier == "core" else TEXT_DIM
                     ).grid(row=0, column=1, sticky="ew", padx=4)

        title = ctk.CTkLabel(row, text=f"{ICONS.get(sid, '📦')}  {service.label}",
                             anchor="w", text_color=TEXT_MAIN,
                             font=ctk.CTkFont(size=12))
        title.grid(row=0, column=2, sticky="ew", padx=6)

        state_label = ctk.CTkLabel(row, text="● unknown", anchor="w",
                                   text_color=TEXT_DIM,
                                   font=ctk.CTkFont(size=11))
        state_label.grid(row=0, column=3, sticky="ew", padx=6)

        ctk.CTkLabel(row, text=service.ram_label, anchor="w",
                     text_color=TEXT_DIM, font=self.font_mono).grid(
            row=0, column=4, sticky="ew", padx=6)

        endpoint_text = service.endpoint or "–"
        endpoint_button = ctk.CTkButton(
            row, text=endpoint_text, anchor="w", fg_color="transparent",
            hover_color=ROW_SELECTED, text_color=TEXT_DIM, height=26,
            font=self.font_mono,
            command=lambda name=sid: self.open_endpoint(name))
        endpoint_button.grid(row=0, column=5, sticky="ew", padx=6)

        actions = ctk.CTkFrame(row, fg_color="transparent")
        actions.grid(row=0, column=6, sticky="e", padx=(4, 10))
        row_buttons = [
            self._row_button(actions, "Start", BTN_START, BTN_START_HOVER,
                             lambda name=sid: self.service_action(name, "start")),
            self._row_button(actions, "Stop", BTN_STOP, BTN_STOP_HOVER,
                             lambda name=sid: self.service_action(name, "stop")),
            self._row_button(actions, "Restart", BTN_RESTART,
                             BTN_RESTART_HOVER,
                             lambda name=sid: self.service_action(name, "restart")),
            self._row_button(actions, "Logs", BTN_LOGS, BTN_LOGS_HOVER,
                             lambda name=sid: self.show_logs(name)),
        ]

        for widget in (row, title, state_label):
            widget.bind("<Button-1>",
                        lambda _e, name=sid: self._select_service(name))
            widget.bind("<Double-Button-1>",
                        lambda _e, name=sid: self.show_logs(name))
        self.rows[sid] = {"frame": row, "title": title, "state": state_label,
                          "url": endpoint_button, "endpoint": endpoint_text,
                          "buttons": row_buttons}

    @staticmethod
    def _row_button(parent: Any, text: str, color: str, hover: str,
                    command: Callable[[], None]) -> Any:
        button = ctk.CTkButton(parent, text=text, width=58, height=26,
                               font=ctk.CTkFont(size=10), fg_color=color,
                               hover_color=hover, command=command)
        button.pack(side="left", padx=2)
        return button

    # ------------------------------------------------------------ console --
    def _build_console(self) -> None:
        card = ctk.CTkFrame(self, fg_color=CARD_BG, corner_radius=12)
        card.grid(row=3, column=1, sticky="nsew", padx=14, pady=(0, 6))
        card.grid_columnconfigure(0, weight=1)
        card.grid_rowconfigure(1, weight=1)

        bar = ctk.CTkFrame(card, fg_color="transparent")
        bar.grid(row=0, column=0, sticky="ew", padx=14, pady=(10, 4))
        ctk.CTkLabel(bar, text="Logs", anchor="w", font=self.font_section,
                     text_color=TEXT_MAIN).pack(side="left", padx=(0, 10))
        self.log_picker = ctk.CTkOptionMenu(
            bar, variable=self.log_service, values=self.model.ordered_ids(),
            width=150, fg_color=BTN_GLOBAL, button_color=BTN_GLOBAL_HOVER,
            command=lambda _value: self._update_log_hint())
        self.log_picker.pack(side="left")
        ctk.CTkLabel(bar, text="tail", text_color=TEXT_DIM).pack(
            side="left", padx=(10, 4))
        ctk.CTkEntry(bar, textvariable=self.tail_lines, width=60,
                     fg_color=ROW_BG, border_color=ROW_BG).pack(side="left")
        ctk.CTkButton(bar, text="Load", width=64, height=28, fg_color=BTN_LOGS,
                      hover_color=BTN_LOGS_HOVER,
                      command=self.load_logs).pack(side="left", padx=(6, 2))
        self.stream_button = ctk.CTkButton(
            bar, text="Stream", width=94, height=28, fg_color=BTN_LOGS,
            hover_color=BTN_LOGS_HOVER, command=self.toggle_stream)
        self.stream_button.pack(side="left", padx=2)
        ctk.CTkButton(bar, text="Copy", width=64, height=28,
                      fg_color=BTN_GLOBAL, hover_color=BTN_GLOBAL_HOVER,
                      command=self.copy_log).pack(side="left", padx=2)
        ctk.CTkButton(bar, text="Save", width=64, height=28,
                      fg_color=BTN_GLOBAL, hover_color=BTN_GLOBAL_HOVER,
                      command=self.save_log).pack(side="left", padx=2)
        ctk.CTkButton(bar, text="Clear", width=64, height=28,
                      fg_color=BTN_GLOBAL, hover_color=BTN_GLOBAL_HOVER,
                      command=self.clear_log).pack(side="right")

        self.log_text = ctk.CTkTextbox(card, fg_color=TERM_BG,
                                       text_color=TERM_FG, font=self.font_mono,
                                       corner_radius=8, wrap="none")
        self.log_text.grid(row=1, column=0, sticky="nsew", padx=14, pady=(0, 4))
        self.log_text.configure(state="disabled")

        self.log_hint = ctk.CTkLabel(card, text="", anchor="w",
                                     text_color=TEXT_DIM,
                                     font=ctk.CTkFont(size=10))
        self.log_hint.grid(row=2, column=0, sticky="ew", padx=16, pady=(0, 8))
        self.log_service.trace_add("write", lambda *_a: self._update_log_hint())
        self._update_log_hint()

    def _build_statusbar(self) -> None:
        bar = ctk.CTkFrame(self, fg_color="transparent")
        bar.grid(row=4, column=1, sticky="ew", padx=14, pady=(0, 8))
        bar.grid_columnconfigure(0, weight=1)
        self.status_label = ctk.CTkLabel(bar, text="Ready.", anchor="w",
                                         text_color=TEXT_DIM,
                                         font=ctk.CTkFont(size=11))
        self.status_label.grid(row=0, column=0, sticky="ew")
        ctk.CTkLabel(bar, textvariable=self.last_poll_var, anchor="e",
                     text_color=TEXT_DIM,
                     font=ctk.CTkFont(size=10)).grid(
            row=0, column=1, sticky="e", padx=(10, 0))


    def set_status(self, text: str) -> None:
        self.status_label.configure(text=text)

    # ------------------------------------------------------- background ----
    def _start_background(self) -> None:
        """One status poller – daemon thread; no metrics sampler any more."""
        threading.Thread(target=self._status_loop, name="ch-status",
                         daemon=True).start()

    def _tick(self) -> None:
        """Single UI tick: worker callbacks, then the log batch."""
        self.runner.drain()
        self._flush_log()
        if not self._closing:
            self.after(UI_TICK_MS, self._tick)

    def _on_worker_error(self, text: str) -> None:
        self._queue_log(text + "\n")
        self.set_status("Background task failed – details in the log pane.")
        self._set_busy(False)

    # ------------------------------------------------------------- status --
    def request_status_refresh(self) -> None:
        self.set_status("Refreshing container status …")
        self._status_now.set()

    def _status_loop(self) -> None:
        """Poll at once, then every STATUS_INTERVAL_S – single flight."""
        while not self._stop.is_set():
            try:
                snapshot = self._collect_status()
            except Exception:                   # noqa: BLE001 – keep polling
                snapshot = StatusSnapshot(
                    error="status poll failed: " + traceback.format_exc(limit=1))
            self.runner.post(lambda snap=snapshot: self._apply_status(snap))
            self._status_now.wait(timeout=STATUS_INTERVAL_S)
            self._status_now.clear()

    def _collect_status(self) -> StatusSnapshot:
        """Runs in the status thread – docker CLI only, never touches Tk."""
        states: dict[str, str] = {}
        endpoints: dict[str, str] = {}
        error = ""
        rc, out = executor.compose("ps", "--format", "json", timeout=30)
        if rc == 0:
            for line in out.splitlines():
                line = line.strip()
                if not line:
                    continue
                try:
                    entry = json.loads(line)
                except json.JSONDecodeError:
                    continue
                name = str(entry.get("Service") or "")
                if name not in self.model.services:
                    continue
                states[name] = str(entry.get("State", "unknown"))
                for publisher in entry.get("Publishers") or []:
                    port = None
                    if isinstance(publisher, dict):
                        port = publisher.get("PublishedPort")
                    elif isinstance(publisher, str) and "->" in publisher:
                        tail = publisher.split("->", 1)[0].rsplit(":", 1)[-1]
                        port = int(tail) if tail.isdigit() else None
                    if port:
                        http = name in ("web", "phpmyadmin", "nextcloud", "lam",
                                        "stalwart-mail")
                        endpoints[name] = (f"http://localhost:{port}" if http
                                           else f"localhost:{port}")
                        break
        elif rc == 127:
            error = "docker CLI not found in PATH – install Docker Engine."
        elif "permission denied" in out.lower():
            error = ("docker: permission denied – your user is not in the "
                     "'docker' group (sudo usermod -aG docker $USER, then "
                     "log out and in again).")
        else:
            error = f"'docker compose ps' failed (rc={rc}) – see the log pane."

        rc, names_out = executor.run(["docker", "ps", "--format", "{{.Names}}"],
                                     timeout=20, cwd=executor.REPO_ROOT)
        running_names = set(names_out.split()) if rc == 0 else set()
        if any(f"cinehaus-sim-{sim}" in running_names
               for sim in ("paypal", "stripe", "credit_card")):
            states["sim-payment"] = "running"
        if "cinehaus-sim-mail" in running_names:
            states["sim-mail"] = "running"
        running = sum(1 for state in states.values() if state == "running")
        return StatusSnapshot(states=states, endpoints=endpoints,
                              running=running, error=error)

    def _apply_status(self, snapshot: StatusSnapshot) -> None:
        self.status_map = snapshot.states
        self.endpoint_map = snapshot.endpoints
        total = len(self.model.services)
        self.side_running_label.configure(
            text=f"dev_and_test/docker_dev · {snapshot.running}/{total} running")
        for sid, row in self.rows.items():
            state = snapshot.states.get(sid, "off")
            live = state in ("running", "healthy")
            endpoint = row["endpoint"]
            if live:
                endpoint = snapshot.endpoints.get(sid) or endpoint
            row["state"].configure(text=f"● {state}", text_color=state_color(state))
            row["url"].configure(text=endpoint,
                                 text_color=ACCENT if live else TEXT_DIM)
            side = self.side_items[sid]
            side["dot"].configure(text_color=state_color(state))
            side["state"].configure(text=state, text_color=state_color(state))
        self._docker_error = snapshot.error
        self._refresh_banner()
        self.last_poll_var.set("last poll " + time.strftime("%H:%M:%S"))

    def _refresh_banner(self) -> None:
        messages = [text for text in (self._privilege_warning, self._docker_error)
                    if text]
        if messages:
            self.banner.configure(text="\n".join(messages))
            self.banner.grid()
        else:
            self.banner.grid_remove()

    # ------------------------------------------------- switches / presets --
    def on_toggle(self, sid: str) -> None:
        value = bool(self.switch_vars[sid].get())
        self.model.set_switch(sid, value)
        self._restore_preset_label()
        self._apply_row_states()
        self.set_status(f"{sid}: switch {'ON' if value else 'OFF'} "
                        "(applies on the next “Start stack”)")

    def apply_preset(self, name: str) -> None:
        key = PRESET_KEYS.get(name, "custom")
        if key != "custom":
            self.model.preset(key)
        for sid, var in self.switch_vars.items():
            var.set(self.model.switch.get(sid, False))
        self._restore_preset_label()
        self._apply_row_states()
        self.set_status(f"Preset applied: {name}")

    def _restore_preset_label(self) -> None:
        self.preset_var.set(PRESET_LABELS[self.model.current_preset()])

    def _apply_row_states(self) -> None:
        for sid, row in self.rows.items():
            disabled = self.model.disabled_by_dependency(sid)
            row["frame"].configure(fg_color=ROW_DISABLED if disabled else ROW_BG)
            row["title"].configure(text_color=TEXT_DIM if disabled else TEXT_MAIN)

    def _select_service(self, sid: str) -> None:
        if sid not in self.rows:
            return
        for other, row in self.rows.items():
            selected = other == sid
            row["frame"].configure(border_width=2 if selected else 0,
                                   border_color=ACCENT)
        for other, side in self.side_items.items():
            selected = other == sid
            side["frame"].configure(
                fg_color=ROW_SELECTED if selected else "transparent",
                border_width=1 if selected else 0, border_color=ACCENT)
        self.log_service.set(sid)

    # ------------------------------------------------------------ actions --
    def _set_busy(self, busy: bool, label: str = "") -> None:
        state = "disabled" if busy else "normal"
        for button in self._action_buttons:
            button.configure(state=state)
        for row in self.rows.values():
            for button in row["buttons"]:
                button.configure(state=state)
        if busy and label:
            self.set_status(f"{label}: working – docker runs in the background …")

    def _run_action(self, label: str, task: Callable[[], int]) -> None:
        """Serialize compose calls (Rev. 40) and keep the window responsive."""
        if not self._action_lock.acquire(blocking=False):
            self.set_status("Another stack operation is still running – please wait.")
            return
        self._set_busy(True, label)

        def worker() -> None:
            rc = 1
            try:
                rc = task()
            except Exception:                   # noqa: BLE001 – never leak
                self._queue_log("action failed:\n"
                                + traceback.format_exc(limit=3))
            finally:
                self._action_lock.release()
                self.runner.post(lambda code=rc: self._action_done(label, code))

        self.runner.submit(worker)

    def _action_done(self, label: str, rc: int) -> None:
        self._set_busy(False)
        self._queue_log(f"[ui] {label} → rc={rc}\n")
        self.set_status(f"{label} finished (rc={rc}).")
        self.request_status_refresh()

    def service_action(self, sid: str, action: str) -> None:
        if action not in ("start", "stop", "restart"):
            return
        self._select_service(sid)

        def task() -> int:
            if action == "start":
                return executor.start_service(self.model, sid, self._queue_log)
            if action == "stop":
                return executor.stop_service(self.model, sid, self._queue_log)
            return executor.restart_service(self.model, sid, self._queue_log)

        self._run_action(f"{action} {sid}", task)

    def start_stack(self) -> None:
        if self.model.budget_level() == "over":
            planned = self.model.planned_ram_mb()
            if not messagebox.askyesno(
                    "RAM budget exceeded",
                    f"Planned {planned} MB exceed the {self.model.budget_mb} MB "
                    "budget. Start anyway?"):
                return

        def task() -> int:
            return executor.start_stack(self.model, self._queue_log)

        self._run_action("start stack", task)

    def stop_all(self) -> None:
        question = ("Remove every dev container (all profiles) and stop the "
                    "simulators?\nNamed volumes (DB/LDAP/Nextcloud) are kept.")
        if not messagebox.askyesno("Stop all", question):
            return

        def task() -> int:
            return executor.stop_all(self.model, self._queue_log)

        self._run_action("stop all", task)

    def open_endpoint(self, sid: str) -> None:
        if not sid:
            return
        self._select_service(sid)
        endpoint = self.endpoint_map.get(sid) or self.model.service(sid).endpoint
        if not endpoint:
            self.set_status(f"{sid}: no endpoint registered.")
            return
        if endpoint.startswith("http"):
            url = endpoint
        elif endpoint.startswith(("localhost", "127.")):
            url = "http://" + endpoint
        else:
            self.clipboard_clear()
            self.clipboard_append(endpoint)
            self.set_status(f"{sid}: internal endpoint {endpoint} copied.")
            return
        webbrowser.open(url)
        self.clipboard_clear()
        self.clipboard_append(url)
        state = self.status_map.get(sid, "off")
        note = "" if state in ("running", "healthy") else " (not running yet)"
        self.set_status(f"{sid}: opened {url}{note} · copied to clipboard")

    # --------------------------------------------------------------- logs --
    def _update_log_hint(self) -> None:
        """Static hint – the log source no longer needs a docker round-trip."""
        service = self.log_service.get()
        if service.startswith("sim-"):
            hint = "docker logs --tail N cinehaus-sim-* (ephemeral simulators)"
        else:
            hint = f"docker compose logs --tail N {service} (dev_and_test/docker_dev)"
        self.log_hint.configure(text=hint)

    def _queue_log(self, text: str) -> None:
        """Thread-safe, bounded sink – drop-oldest instead of growing forever."""
        if not text:
            return
        for line in text.splitlines():
            try:
                self.log_queue.put_nowait(line + "\n")
                continue
            except queue.Full:
                self._dropped_log_lines += 1
            with contextlib.suppress(queue.Empty):
                self.log_queue.get_nowait()
            try:
                self.log_queue.put_nowait(line + "\n")
            except queue.Full:
                return

    def _flush_log(self) -> None:
        """Insert one batch per tick – far cheaper than one insert per line."""
        if self.log_queue.empty():
            return
        chunks: list[str] = []
        for _ in range(LOG_FLUSH_LINES):
            try:
                chunks.append(self.log_queue.get_nowait())
            except queue.Empty:
                break
        if not chunks:
            return
        if self._dropped_log_lines:
            dropped = self._dropped_log_lines
            self._dropped_log_lines = 0
            chunks.insert(0, f"[ui] {dropped} log line(s) dropped (pane too slow)\n")
        payload = "".join(chunks)
        self.log_text.configure(state="normal")
        self.log_text.insert("end", payload)
        self._log_lines += payload.count("\n")
        if self._log_lines > LOG_MAX_LINES:
            excess = self._log_lines - LOG_MAX_LINES
            self.log_text.delete("1.0", f"{excess + 1}.0")
            self._log_lines -= excess
        self.log_text.see("end")
        self.log_text.configure(state="disabled")

    def _tail_value(self) -> int:
        raw = self.tail_lines.get().strip()
        if raw.isdigit() and 1 <= int(raw) <= TAIL_MAX:
            return int(raw)
        self.tail_lines.set(str(TAIL_DEFAULT))
        return TAIL_DEFAULT

    def load_logs(self) -> None:
        service = self.log_service.get()
        tail = self._tail_value()

        def task() -> None:
            if service.startswith("sim-"):
                target = ("cinehaus-sim-paypal" if service == "sim-payment"
                          else "cinehaus-sim-mail")
                rc, out = executor.run(
                    ["docker", "logs", "--no-color", "--tail", str(tail), target],
                    timeout=30, cwd=executor.REPO_ROOT)
            else:
                rc, out = executor.compose(
                    "logs", "--no-color", "--tail", str(tail), service,
                    timeout=30)
                if not out:
                    # Rev. 48: `compose logs` answers rc=0 and prints nothing while the
                    # service has no container yet – say so instead of a blank block.
                    out = ("(no log output – the container does not exist yet; "
                           "run “Start stack” first)")
            self._queue_log(f"\n--- {service} (tail {tail}, rc={rc}) ---\n{out}\n")

        self.runner.submit(task)

    def toggle_stream(self) -> None:
        if self.log_stream is not None:
            self._stop_stream()
            return
        service = self.log_service.get()
        if service.startswith("sim-"):
            self.set_status(f"{service}: no live stream – use “Load”.")
            return
        try:
            proc: subprocess.Popen[str] = subprocess.Popen(
                ["docker", "compose", "logs", "--no-color", "-f",
                 "--tail", str(STREAM_TAIL), service],
                stdout=subprocess.PIPE, stderr=subprocess.STDOUT,
                text=True, cwd=str(COMPOSE_DIR), bufsize=1,
                start_new_session=True,       # own process group → clean kill
            )
        except (FileNotFoundError, OSError) as exc:
            self.set_status(f"stream failed: {exc}")
            return
        self._stream_token += 1
        self.log_stream = proc
        self.stream_button.configure(text="Stop stream", fg_color=BTN_STOP,
                                     hover_color=BTN_STOP_HOVER)
        threading.Thread(target=self._read_stream,
                         args=(self._stream_token, proc),
                         name="ch-stream", daemon=True).start()
        self.set_status(f"Streaming {service} logs …")

    def _read_stream(self, token: int, proc: subprocess.Popen[str]) -> None:
        if proc.stdout is None:
            return
        for line in proc.stdout:
            if token != self._stream_token:
                return                        # a newer stream took over
            self._queue_log(line)
        if token == self._stream_token:
            self.runner.post(lambda: self._stream_finished(token))

    def _stream_finished(self, token: int) -> None:
        if token != self._stream_token or self.log_stream is None:
            return
        self.log_stream = None
        self.stream_button.configure(text="Stream", fg_color=BTN_LOGS,
                                     hover_color=BTN_LOGS_HOVER)
        self._queue_log("\n[stream ended]\n")

    def _stop_stream(self) -> None:
        proc, self.log_stream = self.log_stream, None
        self._stream_token += 1               # invalidates the reader thread
        self.stream_button.configure(text="Stream", fg_color=BTN_LOGS,
                                     hover_color=BTN_LOGS_HOVER)
        if proc is None:
            return
        if proc.poll() is None:
            try:
                os.killpg(os.getpgid(proc.pid), signal.SIGTERM)
            except OSError:
                proc.terminate()

        def reap() -> None:
            try:
                proc.wait(timeout=STREAM_GRACE_S)
            except subprocess.TimeoutExpired:
                with contextlib.suppress(OSError):
                    os.killpg(os.getpgid(proc.pid), signal.SIGKILL)

        threading.Thread(target=reap, name="ch-reap", daemon=True).start()

    def clear_log(self) -> None:
        self.log_text.configure(state="normal")
        self.log_text.delete("1.0", "end")
        self.log_text.configure(state="disabled")
        self._log_lines = 0

    def copy_log(self) -> None:
        content = self.log_text.get("1.0", "end").strip()
        if not content:
            self.set_status("Log is empty – nothing to copy.")
            return
        self.clipboard_clear()
        self.clipboard_append(content)
        self.set_status(f"Log copied ({len(content.splitlines())} lines).")

    def save_log(self) -> None:
        """Write the pane to logs/<service>_<timestamp>.log (gitignored)."""
        content = self.log_text.get("1.0", "end").strip()
        if not content:
            self.set_status("Log is empty – nothing to save.")
            return
        service = self.log_service.get() or "stack"
        stamp = _dt.datetime.now().strftime("%Y%m%d_%H%M%S")
        try:
            LOG_DIR.mkdir(parents=True, exist_ok=True)
            target = LOG_DIR / f"{service}_{stamp}.log"
            target.write_text(content + "\n", encoding="utf-8")
        except OSError as exc:
            self.set_status(f"Save failed: {exc}")
            return
        self.set_status(f"Log saved: {target}")

    def show_logs(self, sid: str) -> None:
        self._select_service(sid)
        self.load_logs()

    # --------------------------------------------------------------- tests --
    def run_tests(self) -> None:
        """Probe only EFFECTIVE rows (OFF rows produce no FAIL noise)."""
        self.set_status("Connection tests running …")

        def task() -> None:
            results: list[tuple[str, bool]] = []
            if self.model.effective("web"):
                results.append(("web UI (:8081)",
                                executor.probe_url("http://127.0.0.1:8081/")))
            if self.model.effective("nextcloud"):
                results.append(("Nextcloud (:8080)",
                                executor.probe_url("http://127.0.0.1:8080/")))
            if self.model.effective("ldap"):
                rc, _out = executor.run(
                    ["docker", "exec", "cinehaus-web", "bash", "-c",
                     "exec 3<>/dev/tcp/ldap/389 && echo ok"],
                    timeout=15, cwd=executor.REPO_ROOT)
                results.append(("web → LDAP :389", rc == 0))
            if self.model.effective("web") and self.model.effective("ldap"):
                # Rev. 72 (Slice 3): SSO bridge status endpoint (Identity & Groupware).
                results.append(("SSO status endpoint",
                                executor.probe_url(
                                    "http://127.0.0.1:8081/index.php?seite=sso&aktion=status")))
            if self.model.effective("sim-payment"):
                results.append(("paypal sim (:8181)",
                                executor.probe_url("http://127.0.0.1:8181/")))
            if self.model.effective("sim-mail"):
                results.append(("mail sim (:8184)",
                                executor.probe_url("http://127.0.0.1:8184/")))
            if self.model.effective("stalwart-mail"):
                results.append(("Stalwart Web Admin (:8091)",
                                executor.probe_url("http://127.0.0.1:8091/")))
            if self.model.effective("db"):
                rc, _out = executor.compose(
                    "exec", "-T", "web", "bash", "-c",
                    "exec 3<>/dev/tcp/db/3306 && echo ok", timeout=15)
                results.append(("web → MariaDB :3306", rc == 0))
            summary = "  |  ".join(f"{name}: {'OK' if ok else 'FAIL'}"
                                   for name, ok in results) or "nothing enabled"
            self.runner.post(lambda: self.set_status(summary))
            self._queue_log("\n--- connection tests ---\n" + summary + "\n")

        self.runner.submit(task)

    def iam_sync(self) -> None:
        """IAM pull: LDAP groups → MitarbeiterRolle (app/cli/iam_sync.php)."""
        if not self.model.effective("ldap"):
            self.set_status("LDAP is switched off – IAM sync skipped.")
            return

        def task() -> None:
            rc, out = executor.run(
                ["docker", "exec", "cinehaus-web", "php",
                 "cli/iam_sync.php", "--pull"],
                timeout=300, cwd=executor.REPO_ROOT)
            self._queue_log(f"\n--- IAM sync --pull (rc={rc}) ---\n{out}\n")
            self.runner.post(
                lambda: self.set_status(f"IAM sync finished (rc={rc})."))

        self.runner.submit(task)

    def show_help(self) -> None:
        messagebox.showinfo(
            "CINEHAUS Control Center (Rev. 43)",
            "Dev stack: dev_and_test/docker_dev/ (compose project 'cinehaus-dev').\n"
            "Registry: dev_and_test/tools_dev/stack_registry.json · state file: "
            "~/.config/cinehaus/control_center.json\n\n"
            "· Every row has its own switch. OFF = the service is NOT started\n"
            "  by “Start stack”; use ■ to stop it now.\n"
            "· Children of an OFF row are greyed out (dependency), e.g.\n"
            "  Nextcloud OFF disables Collabora/coturn.\n"
            "· Over-budget starts ask first (Σ RAM estimates of the effective rows\n"
            "  from stack_registry.json vs. the budget).\n"
            "· dev_and_test/docker_dev/integrations.json is written before `compose up`;\n"
            "  the PHP webapp reads it via integration_enabled().\n"
            "· Click a row to select its log; double-click loads it. “Stream”\n"
            "  follows `docker compose logs -f`, “Save” writes logs/*.log.\n"
            "· Connection tests skip every row that is switched OFF.\n"
            "· Docker access comes from the `docker` group – never run this\n"
            "  window as root (sudo) and never mount the Docker socket.\n"
            "· LDAP 'unhealthy' after a stale volume:\n"
            "  bash dev_and_test/docker_dev/bin/ldap-reset.sh --yes")

    def on_close(self) -> None:
        """Stop threads, kill the log stream, then destroy the window."""
        self._closing = True
        self._stop.set()
        self._status_now.set()
        self._stop_stream()
        self.runner.shutdown()
        self.destroy()


# ---------------------------------------------------------------------------
# Start-up: privilege guard, headless self-check, main loop
# ---------------------------------------------------------------------------
def _reexec_as_sudo_user(args: Sequence[str]) -> bool:
    """Drop root and re-exec this script as the user that called `sudo`.

    Returns False when there is nothing to do (not root, no SUDO_USER, unknown
    account, already allowed by --allow-root) or when the privilege drop fails;
    the caller then falls back to refusing the start.
    """
    if os.geteuid() != 0:
        return False
    user = os.environ.get("SUDO_USER", "").strip()
    if not user or user == "root":
        return False
    try:
        import pwd
        entry = pwd.getpwnam(user)
    except (ImportError, KeyError):
        return False
    env = dict(os.environ)
    env.update({
        "HOME": entry.pw_dir,
        "USER": user,
        "LOGNAME": user,
        "SHELL": entry.pw_shell or "/bin/sh",
        "XDG_RUNTIME_DIR": f"/run/user/{entry.pw_uid}",
    })
    env.setdefault("XAUTHORITY", os.path.join(entry.pw_dir, ".Xauthority"))
    for name in ("SUDO_USER", "SUDO_UID", "SUDO_GID"):
        env.pop(name, None)
    try:
        os.initgroups(user, entry.pw_gid)
        os.setgid(entry.pw_gid)
        os.setuid(entry.pw_uid)
    except OSError as exc:
        print(f"WARNING: cannot drop root to '{user}': {exc}", file=sys.stderr)
        return False
    print(f"[ui] restarting as '{user}' – the Control Center never runs as root.")
    try:
        os.execvpe(sys.executable,
                   [sys.executable, os.path.abspath(__file__), *args], env)
    except OSError as exc:
        print(f"ERROR: re-exec failed: {exc}", file=sys.stderr)
        return False
    return True


def _show_startup_error(text: str) -> None:
    """GUI error dialog for a launcher start – silent fallback without Tk."""
    if tk is None or messagebox is None:
        return
    try:
        root = tk.Tk()
        root.withdraw()
        messagebox.showerror("CINEHAUS Control Center", text)
        root.destroy()
    except tk.TclError:
        pass


def self_check() -> int:
    """Headless diagnostics – usable on a server / in CI (no Tk required)."""
    problems: list[str] = []
    print("CINEHAUS Control Center – self-check (Rev. 43)")
    print(f"  python        : {sys.version.split()[0]}")
    print(f"  euid          : {os.geteuid()} ({os.environ.get('USER', '?')})")
    print("  tkinter       : "
          + ("OK" if tk is not None else "MISSING (apt install python3-tk)"))
    print("  customtkinter : "
          + ("OK" if ctk is not None else "MISSING (pip install customtkinter)"))
    print(f"  repo          : {REPO_ROOT}")
    print(f"  compose dir   : {COMPOSE_DIR}")

    if os.geteuid() == 0:
        problems.append("running as root – start the GUI without sudo")
    if GUI_TOOLKIT_MISSING:
        problems.append(f"GUI toolkit incomplete: {GUI_TOOLKIT_MISSING}")
    if not COMPOSE_DIR.is_dir():
        problems.append("dev compose dir missing – looked in: "
                        + ", ".join(str(c) for c in COMPOSE_DIR_CANDIDATES)
                        + " (set CINEHAUS_COMPOSE_DIR to override)")

    try:
        model = StackModel()
        print(f"  registry      : {len(model.services)} services · budget "
              f"{model.budget_mb / 1024:.1f} GB · preset {model.current_preset()}"
              f" · planned {model.planned_ram_mb()} MB")
    except (OSError, ValueError, KeyError, TypeError) as exc:
        problems.append(f"registry/model error: {exc}")

    rc, version = _docker_version()
    print("  docker        : "
          + (version if rc == 0 else f"unavailable ({version})"))
    if rc != 0:
        problems.append(f"docker CLI unusable: {version}")
    rc, short = executor.compose("version", "--short", timeout=10)
    print("  compose       : " + (short if rc == 0 else "MISSING"))
    if rc != 0:
        problems.append("docker compose plugin unavailable")

    # Rev. 60C (T4.4): POS simulator state file round-trip (bar + karte).
    pos_state = pos_sim_read("karte")
    pos_bar = pos_sim_read("bar")
    pos_ok = pos_sim_write(pos_state, "karte") and pos_sim_write(pos_bar, "bar")
    print(f"  pos-simulation: {POS_SIM_PATH} (bar={pos_bar} · karte={pos_state}"
          + ("" if pos_ok else " – WRITE FAILED") + ")")
    if not pos_ok:
        problems.append("POS simulation state file not writable: " + str(POS_SIM_PATH))

    if problems:
        print("\nPROBLEMS")
        for problem in problems:
            print(f"  - {problem}")
        return 1
    print("\nself-check: OK")
    return 0


def main(argv: Sequence[str] | None = None) -> int:
    """Entry point – refuses root unless --allow-root is passed explicitly."""
    args = list(sys.argv[1:] if argv is None else argv)
    # Rev. 60C (T4.4): headless POS simulator toggle for e2e tests (Bar & Karte).
    if "--set-pos-bar" in args:
        idx = args.index("--set-pos-bar")
        if idx + 1 >= len(args) or not pos_sim_write(args[idx + 1], "bar"):
            print("ERROR: --set-pos-bar needs an outcome: ok|reject",
                  file=sys.stderr)
            return 2
        print(f"POS-Simulation: Bar → {args[idx + 1]} ({POS_SIM_PATH})")
        return 0
    if "--set-pos-karte" in args:
        idx = args.index("--set-pos-karte")
        if idx + 1 >= len(args) or not pos_sim_write(args[idx + 1], "karte"):
            print("ERROR: --set-pos-karte needs an outcome: ok|reject|timeout",
                  file=sys.stderr)
            return 2
        print(f"POS-Simulation: Karte → {args[idx + 1]} ({POS_SIM_PATH})")
        return 0
    if "--self-check" in args:
        return self_check()
    if not COMPOSE_DIR.is_dir():
        print("ERROR: dev compose directory not found – looked in:",
              file=sys.stderr)
        for candidate in COMPOSE_DIR_CANDIDATES:
            print(f"  - {candidate}", file=sys.stderr)
        print("Set CINEHAUS_COMPOSE_DIR to the compose dir "
              "(default dev_and_test/docker_dev) and retry.", file=sys.stderr)
        return 1
    if GUI_TOOLKIT_MISSING:
        print(f"ERROR: {GUI_TOOLKIT_MISSING}.\n"
              "  tkinter      : sudo apt-get install -y python3-tk\n"
              "  customtkinter: pip install --user customtkinter",
              file=sys.stderr)
        return 1
    warning = privilege_message()
    if warning and "--allow-root" not in args:
        # `sudo python3 …` is a common habit: restart as the invoking desktop
        # user instead of refusing – the GUI must never run as root.
        if _reexec_as_sudo_user(args):
            return 0
        print("ERROR: " + warning, file=sys.stderr)
        _show_startup_error(warning)
        return 2
    ctk.set_appearance_mode("Dark")
    ctk.set_default_color_theme("dark-blue")
    ControlCenter().mainloop()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
