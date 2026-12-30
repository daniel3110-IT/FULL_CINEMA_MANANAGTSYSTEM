#!/usr/bin/env python3
"""Seeds tab (Rev. 71) — massive seed runner controls (`dev_and_test/tes_seed/seed_massive.php`).

Headless-safe command builders + `open_window(app)` for the Tk window.
Execution prefers `docker exec cinemagsys-web php cli/seed_massive.php …` when
the web container runs; otherwise falls back to a local `php` binary.
"""

from __future__ import annotations

import shutil
import subprocess
from typing import Any

TARGET_OPTIONS: tuple[int, ...] = (5000, 6000, 7000, 8000)
MODULE_OPTIONS: tuple[str, ...] = ("customers", "staff", "catalog", "concessions", "erp")
SCRIPT = "dev_and_test/tes_seed/seed_massive.php"


def build_argv(mode: str, target: int, modules: list[str] | None = None) -> list[str]:
    """Local php argv for one seed run. mode: 'run' | 'dry-run' | 'reset'."""
    argv = ["php", SCRIPT, f"--target={int(target)}"]
    if modules:
        argv.append(f"--only={','.join(modules)}")
    if mode == "dry-run":
        argv.append("--dry-run")
    if mode == "reset":
        argv.append("--reset")
    return argv


def build_docker_argv(mode: str, target: int, modules: list[str] | None = None,
                      container: str = "cinemagsys-web") -> list[str]:
    """docker exec argv (php cli/seed_massive.php inside the web container)."""
    inner = ["php", "cli/seed_massive.php", f"--target={int(target)}"]
    if modules:
        inner.append(f"--only={','.join(modules)}")
    if mode == "dry-run":
        inner.append("--dry-run")
    if mode == "reset":
        inner.append("--reset")
    return ["docker", "exec", container, *inner]


def runner_available(docker_ok: bool) -> tuple[bool, str]:
    """Pre-flight: is any execution path available? Returns (ok, reason)."""
    if docker_ok:
        return True, "docker exec cinemagsys-web"
    if shutil.which("php"):
        return True, "local php"
    return False, "neither docker exec nor a local php binary is reachable"


def run_streaming(argv: list[str], on_line: Any, cwd: str | None = None) -> int:
    """Run argv, stream stdout lines to on_line(text). Returns the exit code."""
    try:
        proc = subprocess.Popen(  # noqa: S603 – fixed argv, no shell
            argv, stdout=subprocess.PIPE, stderr=subprocess.STDOUT,
            text=True, cwd=cwd)
    except (OSError, ValueError) as exc:
        on_line(f"[seed] failed to start: {exc}")
        return 127
    if proc.stdout is not None:
        for line in proc.stdout:
            on_line(line.rstrip("\n"))
    return proc.wait()


def open_window(app: Any) -> None:
    """Build the Seeds window on the main thread (lazy toolkit import)."""
    import customtkinter as ctk

    win = ctk.CTkToplevel(app)
    win.title("Seeds — massive seed runner")
    win.geometry("520x420")
    win.configure(fg_color="#141419")

    target_var = __import__("tkinter").StringVar(value=str(TARGET_OPTIONS[0]))
    ctk.CTkLabel(win, text="Target accounts", anchor="w",
                 font=ctk.CTkFont(size=12, weight="bold"),
                 text_color="#3B8ED0").pack(fill="x", padx=12, pady=(10, 2))
    ctk.CTkSegmentedButton(win, values=[str(t) for t in TARGET_OPTIONS],
                           variable=target_var).pack(fill="x", padx=12)

    checks: dict[str, Any] = {}
    ctk.CTkLabel(win, text="Modules", anchor="w",
                 font=ctk.CTkFont(size=12, weight="bold"),
                 text_color="#3B8ED0").pack(fill="x", padx=12, pady=(10, 2))
    row = ctk.CTkFrame(win, fg_color="transparent")
    row.pack(fill="x", padx=12)
    for name in MODULE_OPTIONS:
        var = __import__("tkinter").BooleanVar(value=True)
        checks[name] = var
        ctk.CTkCheckBox(row, text=name, variable=var,
                        font=ctk.CTkFont(size=11)).pack(side="left", padx=(0, 10))

    def launch(mode: str) -> None:
        modules = [n for n, v in checks.items() if v.get()]
        if mode == "reset":
            modules = []
        target = int(target_var.get())
        use_docker = bool(getattr(app, "status_map", {}).get("web") == "running")
        ok, reason = runner_available(use_docker)
        app._queue_log(f"\n--- seed_massive ({mode}, target={target}) via {reason} ---\n")
        if not ok:
            app.set_status(f"Seed runner unavailable: {reason}")
            return
        argv = (build_docker_argv(mode, target, modules) if use_docker
                else build_argv(mode, target, modules))
        app.set_status(f"seed_massive {mode} started ({reason})")

        def task() -> None:
            rc = run_streaming(argv, app._queue_log)
            app.runner.post(lambda: app.set_status(f"seed_massive {mode} finished (rc={rc})"))

        app.runner.submit(task)

    buttons = ctk.CTkFrame(win, fg_color="transparent")
    buttons.pack(fill="x", padx=12, pady=(14, 4))
    for label, mode, color in (("Run seed", "run", "#2e9e5b"),
                               ("Dry run", "dry-run", "#3f639c"),
                               ("Reset bands", "reset", "#a8433e")):
        ctk.CTkButton(buttons, text=label, height=30, fg_color=color,
                      font=ctk.CTkFont(size=11),
                      command=lambda m=mode: launch(m)).pack(side="left", padx=(0, 8))
    ctk.CTkLabel(win, anchor="w", text_color="#9a9aa5", font=ctk.CTkFont(size=10),
                 text="Output streams into the main log pane.").pack(fill="x", padx=12)
