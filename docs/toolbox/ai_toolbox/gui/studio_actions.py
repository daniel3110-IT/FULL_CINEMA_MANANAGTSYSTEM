"""Studio actions mixin: multi-turn refs, config dialog, catalog sync."""

from __future__ import annotations

import threading
from pathlib import Path

from ..openrouter_client import get_models_catalog
from .config_dialog import ConfigDialog
from .tabs_base import ensure_var


class StudioActionsMixin:
    """Mixed into StudioApp; uses state/controls/_latest_files/ref_history."""

    def _push_ref_history(self) -> None:
        self.ref_history.append(list(self.ui_state.get("refs") or []))
        if len(self.ref_history) > 20:
            self.ref_history = self.ref_history[-20:]

    def use_latest_as_ref(self) -> None:
        files = self._latest_files
        if not files:
            self.set_status("Kein Ergebnis zum Übernehmen vorhanden.")
            return
        self._push_ref_history()
        self.ui_state["refs"] = [files[0]] + [
            r for r in self.ui_state.get("refs") or [] if r != files[0]]
        self.controls._refresh_refs()
        self.set_status(f"Ergebnis als #1 übernommen: {Path(files[0]).name}")

    def use_preview_as_ref(self, path: str) -> None:
        self._push_ref_history()
        self.ui_state["refs"] = [path] + [
            r for r in self.ui_state.get("refs") or [] if r != path]
        self.controls._refresh_refs()
        self.set_status(f"Als Referenz #1 übernommen: {Path(path).name}")

    def undo_ref(self) -> None:
        if not self.ref_history:
            self.set_status("Kein Undo verfügbar.")
            return
        self.ui_state["refs"] = self.ref_history.pop()
        self.controls._markup_base = None
        self.controls._refresh_refs()
        self.set_status("Referenz-Stack zurückgesetzt (Undo).")

    def open_config(self) -> None:
        ConfigDialog(self)

    def choose_project(self) -> None:
        from tkinter import filedialog
        path = filedialog.askopenfilename(
            title="Projekt-Datei wählen",
            filetypes=[("Projekt", "*.json *.confproject.json"),
                       ("Alle Dateien", "*.*")])
        if path:
            ensure_var(self.ui_state, "v_project_file").set(path)
            self.set_status(f"Projektdatei: {Path(path).name}")
            self.validate_project()

    def sync_models(self) -> None:
        self.set_status("Synchronisiere Modell-Katalog …")

        def work() -> None:
            try:
                catalog = get_models_catalog(force_refresh=True)
                message = f"{len(catalog)} Modelle synchronisiert."
            except Exception as exc:
                message = f"Sync fehlgeschlagen: {exc}"
            self.after(0, self.set_status, message)

        threading.Thread(target=work, daemon=True).start()

    # ------------------------------------------- project schema + validation
    def choose_schema(self) -> None:
        """Pick the project schema (configproject.schema.json) and validate."""
        from tkinter import filedialog
        path = filedialog.askopenfilename(
            title="Projekt-Schema wählen (configproject.schema.json)",
            filetypes=[("JSON Schema", "*.json"), ("Alle Dateien", "*.*")])
        if not path:
            return
        try:
            from ..config_store import portable_path, set_project_schema
            set_project_schema(path)
            ensure_var(self.ui_state, "v_schema_file").set(
                portable_path(path) or path)
        except Exception as exc:
            self.set_status(f"Schema speichern fehlgeschlagen: {exc}")
            return
        self.set_status(f"Projekt-Schema: {Path(path).name}")
        self.validate_project()

    def _initial_validate(self) -> None:
        try:
            self.validate_project(persist=False)
        except Exception:
            pass

    def _set_schema_status(self, text: str, color: str) -> None:
        label = getattr(self.controls, "schema_status", None)
        if label is not None:
            try:
                label.configure(text=text, text_color=color)
            except Exception:
                pass

    def validate_project(self, persist: bool = True) -> bool:
        """Validate project config against the schema (shared CLI/GUI core)."""
        from ..config_manager import validate_project_files
        project_text = ensure_var(self.ui_state, "v_project_file").get().strip()
        schema_text = ensure_var(self.ui_state, "v_schema_file").get().strip()
        if not project_text:
            self._set_schema_status("✗ Keine Projekt-Datei gewählt.", "#C83E3B")
            return False
        if persist:
            try:
                from ..config_manager import set_project_schema
                from ..config_store import set_active_project_config
                set_active_project_config(project_text)
                if schema_text:
                    set_project_schema(schema_text)
            except Exception:
                pass
        result = validate_project_files(project_text, schema_text or None)
        if result.get("ok"):
            name = result.get("project_name") or Path(project_text).name
            self._set_schema_status(
                f"✓ {name}: Schema gültig · {result['asset_types']} Asset-Types · "
                f"{result['presets']} Presets", "#2E8B57")
            self.set_status(
                f"Projekt-Konfiguration gültig ({result['asset_types']} "
                f"Asset-Types, {result['presets']} Presets).")
            return True
        problem = result.get("error") or "Projekt-Konfiguration ungültig."
        self._set_schema_status("✗ " + problem, "#C83E3B")
        self.set_status("Projekt-Konfiguration ungültig: " + problem)
        return False

    # -------------------------- left-tab editing (Bild/Video bearbeiten …)
    def _switch_tab(self, name: str) -> None:
        try:
            self.controls.ensure_tab(name)
            self.tabs.set(name)
        except Exception:
            pass

    def edit_image_file(self, path: str = "") -> None:
        """Left-tab "Bild bearbeiten …": picker (or path) -> Image-Edit, ref #1."""
        path = str(path or "").strip()
        if not path:
            from tkinter import filedialog
            path = filedialog.askopenfilename(
                title="Bild zum Bearbeiten wählen",
                filetypes=[("Bilder", "*.png *.jpg *.jpeg *.webp *.gif *.bmp"),
                           ("Alle Dateien", "*.*")]) or ""
            if not path:
                self.set_status("Bildbearbeitung: keine Datei gewählt.")
                return
        if Path(path).suffix.lower() in (".mp4", ".mov", ".webm", ".mkv"):
            self.set_status("Video erkannt — nutze 'Video bearbeiten'.")
            return
        self.controls.set_media_type("Image-Edit")
        self._push_ref_history()
        self.ui_state["refs"] = [path] + [
            r for r in self.ui_state.get("refs") or [] if r != path]
        self.controls._markup_base = None
        self.controls._refresh_refs()
        self._switch_tab("Medien-Inputs")
        self.set_status(
            f"Bild bearbeiten: {Path(path).name} als Referenz #1 (Image-Edit).")

    def edit_video_file(self, path: str = "") -> None:
        """Left-tab "Video bearbeiten …": picker (or path) -> Video-Edit source."""
        path = str(path or "").strip()
        if not path:
            from tkinter import filedialog
            path = filedialog.askopenfilename(
                title="Video zum Bearbeiten wählen",
                filetypes=[("Videos", "*.mp4 *.mov *.webm *.mkv"),
                           ("Alle Dateien", "*.*")]) or ""
            if not path:
                self.set_status("Videobearbeitung: keine Datei gewählt.")
                return
        self.controls.set_media_type("Video-Edit")
        self.ui_state["ref_media"] = [path]
        self.controls._refresh_ref_media()
        self._switch_tab("Medien-Inputs")
        self.set_status(
            f"Video bearbeiten: {Path(path).name} als Quellvideo (Video-Edit).")

