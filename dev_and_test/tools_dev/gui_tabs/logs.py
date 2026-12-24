#!/usr/bin/env python3
"""Logs tab (Rev. 71) — log viewer helpers (search / filter / pause).

The main console already streams logs (bounded queue, stream token — Rev. 43
model). This module adds a client-side substring filter window; nothing here
touches the docker CLI (log data comes from the existing console widgets).
"""

from __future__ import annotations

from typing import Any


def filter_lines(lines: list[str], query: str) -> list[str]:
    """Case-insensitive substring filter; an empty query returns all lines."""
    q = (query or "").strip().lower()
    if not q:
        return list(lines)
    return [line for line in lines if q in line.lower()]


def match_count(lines: list[str], query: str) -> int:
    """Number of lines matching the query (for the status label)."""
    return len(filter_lines(lines, query))


def current_log_lines(app: Any) -> list[str]:
    """Reads the main console textbox content ('' when unavailable)."""
    try:
        text = app.log_text.get("1.0", "end")
    except Exception:  # noqa: BLE001 – widget may be absent/disabled
        return []
    return text.splitlines()


def open_window(app: Any) -> None:
    """Build the Logs filter window on the main thread (lazy toolkit import)."""
    import tkinter as tk
    import customtkinter as ctk

    win = ctk.CTkToplevel(app)
    win.title("Logs — search & filter")
    win.geometry("760x520")
    win.configure(fg_color="#141419")

    query = tk.StringVar(value="")
    count_label = ctk.CTkLabel(win, text="", anchor="w",
                               font=ctk.CTkFont(size=11), text_color="#9a9aa5")
    view = ctk.CTkTextbox(win, fg_color="#141019", text_color="#e8e2d6",
                          font=ctk.CTkFont(family="DejaVu Sans Mono", size=11),
                          wrap="none")
    view.configure(state="disabled")

    def apply_filter(*_args: Any) -> None:
        lines = current_log_lines(app)
        hits = filter_lines(lines, query.get())
        count_label.configure(text=f"{len(hits)} / {len(lines)} lines match '{query.get()}'")
        view.configure(state="normal")
        view.delete("1.0", "end")
        view.insert("1.0", "\n".join(hits[-2000:]))   # cap: last 2,000 hits
        view.configure(state="disabled")

    bar = ctk.CTkFrame(win, fg_color="transparent")
    bar.pack(fill="x", padx=12, pady=(10, 4))
    ctk.CTkLabel(bar, text="Filter", text_color="#e8e8ec").pack(side="left", padx=(0, 6))
    entry = ctk.CTkEntry(bar, textvariable=query, width=320,
                         fg_color="#24242e", border_color="#24242e")
    entry.pack(side="left")
    ctk.CTkButton(bar, text="Apply", width=70, height=26, fg_color="#3f639c",
                  hover_color="#35547f", command=apply_filter).pack(side="left", padx=(8, 0))
    ctk.CTkButton(bar, text="Clear", width=70, height=26, fg_color="#2e2e38",
                  hover_color="#3c3c48",
                  command=lambda: (query.set(""), apply_filter())).pack(side="left", padx=(6, 0))
    count_label.pack(fill="x", padx=12)
    view.pack(fill="both", expand=True, padx=12, pady=(4, 10))
    query.trace_add("write", apply_filter)
    apply_filter()
