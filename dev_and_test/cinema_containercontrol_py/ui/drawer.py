"""Collapsible bottom drawer: multi-container logs + shell tab."""
from __future__ import annotations

import customtkinter as ctk

from core import theme
from core.log_pipeline import LEVEL_CHOICES, TAIL_CHOICES

MAX_DISPLAY_LINES = 1500


class Drawer(ctk.CTkFrame):
    """Resizable bottom drawer with Logs and Shell tabs."""

    def __init__(self, parent, app):
        super().__init__(parent, fg_color=theme.CARD_BG, corner_radius=0, height=340)
        self.app = app
        self.visible = True
        self.tab = "logs"
        self._logs_sig = None
        self._logs_rendered = 0
        self._log_has_content = False
        self._shell_rendered = 0
        self._shell_has_content = False
        self._chips_sig: tuple = ()
        self._drag_y = 0
        self._drag_h = 0
        self.pack_propagate(False)
        self._build()

    # ------------------------------------------------------- structure ---

    def _build(self) -> None:
        grip = ctk.CTkFrame(
            self, height=6, fg_color=theme.SUBTLE_BG, cursor="sb_v_double_arrow"
        )
        grip.pack(fill="x", side="top")
        grip.bind("<ButtonPress-1>", self._drag_start)
        grip.bind("<B1-Motion>", self._drag_move)
        bar = ctk.CTkFrame(self, fg_color="transparent")
        bar.pack(fill="x", padx=10, pady=(4, 0))
        self.logs_tab_btn = ctk.CTkButton(
            bar, text="Logs", width=64, command=lambda: self.show_tab("logs")
        )
        self.logs_tab_btn.pack(side="left")
        self.shell_tab_btn = ctk.CTkButton(
            bar, text="Shell", width=64, command=lambda: self.show_tab("shell")
        )
        self.shell_tab_btn.pack(side="left", padx=4)
        self.toggle_btn = ctk.CTkButton(
            bar, text="Hide", width=64, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self.toggle_visible,
        )
        self.toggle_btn.pack(side="right")
        self.body = ctk.CTkFrame(self, fg_color="transparent")
        self.body.pack(fill="both", expand=True, padx=10, pady=(4, 6))
        self.logs_frame = self._build_logs_tab(self.body)
        self.shell_frame = self._build_shell_tab(self.body)
        self.shell_frame.pack_forget()
        self.show_tab("logs")

    def _drag_start(self, event) -> None:
        self._drag_y = event.y_root
        self._drag_h = self.winfo_height()

    def _drag_move(self, event) -> None:
        delta = self._drag_y - event.y_root
        self.configure(height=max(140, min(900, self._drag_h + delta)))

    def toggle_visible(self) -> None:
        self.visible = not self.visible
        if self.visible:
            self.body.pack(fill="both", expand=True, padx=10, pady=(4, 6))
            self.toggle_btn.configure(text="Hide")
        else:
            self.body.pack_forget()
            self.toggle_btn.configure(text="Show")

    def show_tab(self, name: str) -> None:
        self.tab = name
        if name == "logs":
            self.shell_frame.pack_forget()
            self.logs_frame.pack(fill="both", expand=True)
        else:
            self.logs_frame.pack_forget()
            self.shell_frame.pack(fill="both", expand=True)
        for key, btn in (("logs", self.logs_tab_btn), ("shell", self.shell_tab_btn)):
            if key == name:
                btn.configure(fg_color=theme.ACCENT, text_color=theme.WINDOW_BG)
            else:
                btn.configure(fg_color=theme.BTN_GLOBAL, text_color=theme.TEXT_MAIN)

    # ---------------------------------------------------------- logs tab ---

    def _build_logs_tab(self, parent) -> ctk.CTkFrame:
        frame = ctk.CTkFrame(parent, fg_color="transparent")
        ids = [s.id for s in self.app.registry.ordered()] or [""]
        row1 = ctk.CTkFrame(frame, fg_color="transparent")
        row1.pack(fill="x")
        ctk.CTkLabel(
            row1, text="Logs", font=ctk.CTkFont(weight="bold"), text_color=theme.TEXT_MAIN
        ).pack(side="left")
        self.pick_menu = ctk.CTkOptionMenu(
            row1, values=ids, width=170, command=self._on_pick,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.pick_menu.set(self.app.pick if self.app.pick in ids else ids[0])
        self.pick_menu.pack(side="left", padx=6)
        ctk.CTkButton(
            row1, text="+ Add", width=56, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=lambda: self.app.add_source(self.app.pick),
        ).pack(side="left")
        ctk.CTkLabel(row1, text="tail", text_color=theme.TEXT_DIM).pack(side="left", padx=(8, 2))
        self.tail_menu = ctk.CTkOptionMenu(
            row1, values=TAIL_CHOICES, width=70, command=self._on_tail,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.tail_menu.set(self.app.tail)
        self.tail_menu.pack(side="left")
        self.stream_btn = ctk.CTkButton(
            row1, text="Stream", width=100, fg_color=theme.BTN_LOGS,
            text_color="#ffffff", command=self.app.toggle_stream,
        )
        self.stream_btn.pack(side="left", padx=6)
        for text, callback in (
            ("Load", self.app.load_logs),
            ("Copy", self.app.copy_log),
            ("Save", self.app.save_log),
            ("Clear", self.app.clear_log),
        ):
            ctk.CTkButton(
                row1, text=text, width=52, fg_color=theme.BTN_GLOBAL,
                hover_color=theme.ROW_BG, command=callback,
            ).pack(side="left", padx=2)
        row2 = ctk.CTkFrame(frame, fg_color="transparent")
        row2.pack(fill="x", pady=(4, 0))
        ctk.CTkLabel(row2, text="Search", text_color=theme.TEXT_DIM).pack(side="left")
        self.search_var = ctk.StringVar(value=self.app.search)
        self.search_var.trace_add("write", self._on_search)
        ctk.CTkEntry(
            row2, textvariable=self.search_var, width=210, placeholder_text="filter text"
        ).pack(side="left", padx=4)
        ctk.CTkLabel(row2, text="Level", text_color=theme.TEXT_DIM).pack(side="left", padx=(6, 2))
        self.level_menu = ctk.CTkOptionMenu(
            row2, values=LEVEL_CHOICES, width=80, command=self._on_level,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        self.level_menu.set(self.app.level)
        self.level_menu.pack(side="left")
        self.match_label = ctk.CTkLabel(row2, text="", text_color=theme.TEXT_DIM)
        self.match_label.pack(side="left", padx=6)
        self.chips = ctk.CTkFrame(frame, fg_color="transparent")
        self.chips.pack(fill="x", pady=(4, 0))
        self.log_box = ctk.CTkTextbox(
            frame, fg_color=theme.TERM_BG, text_color=theme.TERM_FG,
            font=ctk.CTkFont(family="DejaVu Sans Mono", size=12),
            wrap="none", state="disabled",
        )
        self.log_box.pack(fill="both", expand=True, pady=(4, 0))
        return frame

    def _on_pick(self, value: str) -> None:
        self.app.pick = value

    def _on_tail(self, value: str) -> None:
        self.app.tail = value

    def _on_level(self, value: str) -> None:
        self.app.level = value

    def _on_search(self, *_args) -> None:
        self.app.search = self.search_var.get()

    def refresh_chips(self) -> None:
        sig = tuple(self.app.selected)
        if sig == self._chips_sig:
            return
        self._chips_sig = sig
        for child in self.chips.winfo_children():
            child.destroy()
        for sid in sig:
            ctk.CTkButton(
                self.chips, text=f"{sid}  x", width=10, height=22,
                fg_color=theme.ROW_BG, hover_color=theme.BTN_GLOBAL,
                command=lambda s=sid: self.app.remove_source(s),
            ).pack(side="left", padx=2)

    # --------------------------------------------------------- shell tab ---

    def _build_shell_tab(self, parent) -> ctk.CTkFrame:
        frame = ctk.CTkFrame(parent, fg_color="transparent")
        ids = [s.id for s in self.app.registry.ordered()] or [""]
        row = ctk.CTkFrame(frame, fg_color="transparent")
        row.pack(fill="x")
        ctk.CTkLabel(
            row, text="Shell (local profile only)", text_color=theme.TEXT_DIM
        ).pack(side="left")
        self.shell_menu = ctk.CTkOptionMenu(
            row, values=ids, width=170, command=self._on_shell_pick,
            fg_color=theme.BTN_GLOBAL, button_color=theme.ROW_BG,
        )
        default = self.app.shell_pick if self.app.shell_pick in ids else ids[0]
        self.shell_menu.set(default)
        self.shell_menu.pack(side="left", padx=6)
        self.shell_btn = ctk.CTkButton(
            row, text="Attach", width=80, fg_color=theme.BTN_START,
            text_color="#ffffff", command=self.app.toggle_shell,
        )
        self.shell_btn.pack(side="left")
        self.shell_box = ctk.CTkTextbox(
            frame, fg_color=theme.TERM_BG, text_color=theme.TERM_FG,
            font=ctk.CTkFont(family="DejaVu Sans Mono", size=12),
            wrap="char", state="disabled",
        )
        self.shell_box.pack(fill="both", expand=True, pady=(4, 0))
        entry_row = ctk.CTkFrame(frame, fg_color="transparent")
        entry_row.pack(fill="x", pady=(4, 0))
        self.shell_entry = ctk.CTkEntry(
            entry_row, placeholder_text="command — Enter sends"
        )
        self.shell_entry.pack(side="left", fill="x", expand=True)
        self.shell_entry.bind("<Return>", self._send_shell)
        ctk.CTkButton(
            entry_row, text="Send", width=60, fg_color=theme.BTN_GLOBAL,
            hover_color=theme.ROW_BG, command=self._send_shell,
        ).pack(side="left", padx=(4, 0))
        return frame

    def _on_shell_pick(self, value: str) -> None:
        self.app.shell_pick = value

    def _send_shell(self, _event=None) -> None:
        text = self.shell_entry.get()
        self.shell_entry.delete(0, "end")
        self.app.send_shell(text)

    # ------------------------------------------------------- live render ---

    def _set_text(self, box: ctk.CTkTextbox, text: str, which: str) -> None:
        box.configure(state="normal")
        box.delete("1.0", "end")
        if text:
            box.insert("end", text)
        box.configure(state="disabled")
        box.see("end")
        if which == "log":
            self._log_has_content = bool(text)
        else:
            self._shell_has_content = bool(text)

    def _append_text(self, box: ctk.CTkTextbox, text: str, which: str) -> None:
        if not text:
            return
        has = self._log_has_content if which == "log" else self._shell_has_content
        box.configure(state="normal")
        box.insert("end", ("\n" if has else "") + text)
        box.configure(state="disabled")
        box.see("end")
        if which == "log":
            self._log_has_content = True
        else:
            self._shell_has_content = True

    def refresh_logs(self) -> None:
        app = self.app
        raw = app.raw_lines
        total = app.raw_total
        if app.search.strip() or app.level != "All":
            app.ensure_filter_cache()
            sig = (app.search, app.level, total)
            if sig == self._logs_sig:
                return
            self._logs_sig = sig
            self._set_text(
                self.log_box, "\n".join(app.filtered[-MAX_DISPLAY_LINES:]), "log"
            )
            self._logs_rendered = total
            self.match_label.configure(text=f"{len(app.filtered)}/{len(raw)} lines match")
            return
        if self._logs_sig is not None:
            self._logs_sig = None
            self.match_label.configure(text="")
            self._set_text(
                self.log_box, "\n".join(list(raw)[-MAX_DISPLAY_LINES:]), "log"
            )
            self._logs_rendered = total
            return
        delta = total - self._logs_rendered
        if delta == 0:
            return
        if delta < 0 or delta != len(raw) or len(raw) >= raw.maxlen:
            self._set_text(
                self.log_box, "\n".join(list(raw)[-MAX_DISPLAY_LINES:]), "log"
            )
        else:
            self._append_text(
                self.log_box, "\n".join(list(raw)[len(raw) - delta:]), "log"
            )
        self._logs_rendered = total

    def refresh_shell(self) -> None:
        lines = self.app.shell_lines
        total = self.app.shell_total
        delta = total - self._shell_rendered
        if delta == 0:
            return
        if delta < 0 or delta != len(lines) or len(lines) >= lines.maxlen:
            self._set_text(self.shell_box, "\n".join(list(lines)[-2000:]), "shell")
        else:
            self._append_text(
                self.shell_box, "\n".join(list(lines)[len(lines) - delta:]), "shell"
            )
        self._shell_rendered = total

    def update_stream_button(self) -> None:
        if self.app.streaming:
            self.stream_btn.configure(text="Stop stream", fg_color=theme.BTN_STOP)
        else:
            self.stream_btn.configure(text="Stream", fg_color=theme.BTN_LOGS)

    def update_shell_button(self) -> None:
        active = self.app.shell is not None and self.app.shell.active()
        if active:
            self.shell_btn.configure(text="Close", fg_color=theme.BTN_STOP)
        else:
            self.shell_btn.configure(text="Attach", fg_color=theme.BTN_START)
