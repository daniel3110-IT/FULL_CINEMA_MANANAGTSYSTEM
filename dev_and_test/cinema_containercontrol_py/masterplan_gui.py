#!/usr/bin/env python3
"""CINEHAUS Master-Plan Aktionen: nicht-blockierende GUI-Buttons.

Startet reset_and_seed_env.sh (dev | test) und den Dolibarr Misch-Simulator
über threading + subprocess.Popen, ohne die Oberfläche zu blockieren.
"""
from __future__ import annotations

import subprocess
import sys
import threading
from pathlib import Path

SCRIPT_DIR = Path(__file__).resolve().parent
PROJECT_ROOT = SCRIPT_DIR.parent.parent

try:
    import tkinter as tk
    from tkinter import scrolledtext
    HAS_TK = True
except ImportError:  # headless / kein tkinter installiert
    tk = None
    scrolledtext = None
    HAS_TK = False

ACTIONS = {
    "DEV Update & Synchronisieren": [
        "bash", "scripts/reset_and_seed_env.sh", "dev"],
    "TEST Reset & Neu Befüllen (100% Deutsch)": [
        "bash", "scripts/reset_and_seed_env.sh", "test"],
    "Dolibarr Misch-Simulator starten (Testbestellungen)": [
        "python3", "scripts/simulate_dolibarr_orders.py", "--orders", "15"],
}


def resolve_command(argv: list) -> list:
    """Replace the python3 placeholder with the running interpreter."""
    if argv and argv[0] == "python3":
        return [sys.executable, *argv[1:]]
    return argv


class ActionRunner:
    """Runs each action in a daemon thread; one active process per action."""

    def __init__(self, on_line) -> None:
        self.on_line = on_line
        self.procs: dict = {}

    def is_running(self, name: str) -> bool:
        proc = self.procs.get(name)
        return proc is not None and proc.poll() is None

    def start(self, name: str, argv: list) -> None:
        if self.is_running(name):
            self.on_line(f"[{name}] läuft bereits – bitte warten.\n")
            return

        def worker() -> None:
            self.on_line(f"[{name}] Start: {' '.join(argv)}\n")
            proc = subprocess.Popen(
                argv, cwd=str(PROJECT_ROOT), stdout=subprocess.PIPE,
                stderr=subprocess.STDOUT, text=True, bufsize=1)
            self.procs[name] = proc
            for line in proc.stdout:
                self.on_line(line)
            code = proc.wait()
            self.on_line(f"[{name}] beendet (Code {code})\n")

        threading.Thread(target=worker, daemon=True).start()


def main() -> int:
    if not HAS_TK:
        print("tkinter nicht verfügbar – nutze die CLI:")
        print("  bash scripts/reset_and_seed_env.sh dev|test")
        print("  python3 scripts/simulate_dolibarr_orders.py --orders 15")
        return 1

    root = tk.Tk()
    root.title("CINEHAUS Master-Plan – Steuerung (DEV/TEST)")
    root.geometry("900x640")

    log_widget = scrolledtext.ScrolledText(
        root, width=110, height=26, state="disabled")
    log_widget.pack(fill="both", expand=True, padx=10, pady=10)

    def append(text: str) -> None:
        log_widget.configure(state="normal")
        log_widget.insert("end", text)
        log_widget.see("end")
        log_widget.configure(state="disabled")

    runner = ActionRunner(lambda line: root.after(0, append, line))

    button_bar = tk.Frame(root)
    button_bar.pack(fill="x", padx=10, pady=(0, 10))
    for label, argv in ACTIONS.items():
        button = tk.Button(
            button_bar, text=label, height=2, font=("Arial", 11, "bold"),
            command=lambda l=label, a=argv: runner.start(l, resolve_command(a)))
        button.pack(side="left", expand=True, fill="x", padx=4)

    append("Bereit. Aktionen laufen nicht-blockierend (threading + Popen).\n")
    root.mainloop()
    return 0


if __name__ == "__main__":
    sys.exit(main())
