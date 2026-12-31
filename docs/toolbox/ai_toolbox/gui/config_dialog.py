"""API key & connection test dialog (CTkToplevel) — no budget caps shown."""

from __future__ import annotations

from typing import Any, Callable

import customtkinter as ctk

from ..openrouter_client import get_models_catalog
from ..secrets import VAULT

BRAND_RED = "#C83E3B"
BRAND_RED_HOVER = "#A82E2B"


class ConfigDialog(ctk.CTkToplevel):
    """Settings popup: OpenRouter key + connection test."""

    def __init__(self, master: Any, on_saved: Callable[[], None] | None = None):
        super().__init__(master)
        self.title("Konfiguration — CINEHAUS AI Studio")
        self.geometry("560x340")
        self.minsize(480, 300)
        self.on_saved = on_saved
        self.grid_columnconfigure(0, weight=1)
        self._build()
        self.transient(master)

    def _build(self) -> None:
        ctk.CTkLabel(self, text="OpenRouter",
                     font=ctk.CTkFont(size=18, weight="bold")
                     ).grid(row=0, column=0, padx=18, pady=(16, 6), sticky="w")
        state = "konfiguriert" if VAULT.has_key("openrouter") else "nicht konfiguriert"
        ctk.CTkLabel(self, text=f"API-Key (OpenRouter): {state}", anchor="w"
                     ).grid(row=1, column=0, padx=18, sticky="ew")
        self.key_entry = ctk.CTkEntry(
            self, placeholder_text="sk-or-... (leer lassen = unverändert)", show="*")
        self.key_entry.grid(row=2, column=0, padx=18, pady=(4, 10), sticky="ew")
        ctk.CTkButton(self, text="Key speichern", fg_color=BRAND_RED,
                      hover_color=BRAND_RED_HOVER, command=self._save_key
                      ).grid(row=3, column=0, padx=18, sticky="ew")
        ctk.CTkButton(self, text="Verbindung testen (Modell-Katalog)",
                      fg_color="transparent", border_width=1,
                      command=self._test_connection
                      ).grid(row=4, column=0, padx=18, pady=(14, 6), sticky="ew")
        self.status = ctk.CTkLabel(self, text="", anchor="w")
        self.status.grid(row=5, column=0, padx=18, pady=(2, 6), sticky="ew")
        ctk.CTkButton(self, text="Schließen", fg_color="transparent",
                      border_width=1, command=self.destroy
                      ).grid(row=6, column=0, padx=18, pady=(6, 16), sticky="ew")

    def _save_key(self) -> None:
        value = (self.key_entry.get() or "").strip()
        if not value:
            self.status.configure(text="Kein neuer Key eingegeben — unverändert.")
            return
        try:
            VAULT.set_key("openrouter", value)
        except Exception as exc:
            self.status.configure(text=f"Speichern fehlgeschlagen: {exc}")
            return
        self.key_entry.delete(0, "end")
        self.status.configure(text="API-Key gespeichert (SecretVault).")
        if callable(self.on_saved):
            self.on_saved()

    def _test_connection(self) -> None:
        self.status.configure(text="Teste Verbindung …")
        self.update_idletasks()
        try:
            catalog = get_models_catalog(force_refresh=True)
        except Exception as exc:
            self.status.configure(text=f"Verbindung fehlgeschlagen: {exc}")
            return
        self.status.configure(text=f"OK — {len(catalog)} Modelle im Katalog.")
