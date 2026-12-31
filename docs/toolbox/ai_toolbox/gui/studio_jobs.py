"""Background job runner for the AI Studio (image/video via OpenRouter)."""

from __future__ import annotations

import threading
import time
from typing import Any, Callable

from ..openrouter_client import generate_images, generate_video


def job_row_line(req: dict[str, Any], status: str) -> str:
    """One Queue-Status row: time | media | model | resolution | format | status."""
    fmt = req.get("output_format") or "mp4"
    return (f"{time.strftime('%H:%M:%S')} | {req['media_type']} | "
            f"{req.get('model') or 'default'} | {req.get('resolution', '—')} | "
            f"{fmt} | {status}")


class StudioJobRunner:
    """Runs one studio request in a worker thread; UI callbacks are marshalled."""

    def __init__(self, guard: Any, schedule: Callable[..., Any],
                 on_status: Callable[[str], None],
                 on_done: Callable[[dict[str, Any], dict[str, Any]], None]):
        self.guard = guard
        self._schedule = schedule
        self._on_status = on_status
        self._on_done = on_done
        self._thread: threading.Thread | None = None
        self.cancel_event = threading.Event()

    def is_running(self) -> bool:
        return self._thread is not None and self._thread.is_alive()

    def start(self, req: dict[str, Any]) -> None:
        self.cancel_event = threading.Event()
        self._thread = threading.Thread(target=self._work,
                                        args=(req, self.cancel_event),
                                        daemon=True)
        self._thread.start()

    def cancel(self) -> bool:
        if not self.is_running():
            return False
        self.cancel_event.set()
        return True

    def _work(self, req: dict[str, Any], cancel_event: threading.Event) -> None:
        model = str(req.get("model") or "").strip()
        if not model:
            result = {"ok": False, "error": (
                "Kein Modell angegeben — bitte im Tab 'Modelle' (Slot #1 "
                "aktivieren und Modell-ID eintragen) oder im Modell-Feld "
                "eintragen.")}
            self._schedule(self._on_done, req, result)
            return
        try:
            if req["media_type"] in ("image", "image-edit"):
                result = generate_images(
                    model=model, prompt=req["prompt"],
                    aspect_ratio=req.get("aspect_ratio"),
                    resolution=req.get("resolution"),
                    output_format=req.get("output_format", "png"),
                    variants=req.get("variants", 1),
                    output_compression=req.get("output_compression"),
                    seed=req.get("seed"), references=req.get("references"),
                    markup=req.get("markup"), guard=self.guard)
            else:
                result = generate_video(
                    model=model, prompt=req["prompt"],
                    resolution=req.get("resolution"),
                    aspect_ratio=req.get("aspect_ratio"),
                    generate_audio=req.get("generate_audio"),
                    duration=req.get("duration"),
                    first_frame=req.get("first_frame"),
                    last_frame=req.get("last_frame"),
                    reference_media=req.get("reference_media"),
                    kind=req["media_type"], guard=self.guard,
                    cancel_event=cancel_event,
                    on_update=lambda status, elapsed: self._schedule(
                        self._on_status,
                        f"Polling {elapsed}s ({status or 'queued'})"))
        except Exception as exc:  # the worker thread must never die silently
            result = {"ok": False, "error": str(exc)}
        self._schedule(self._on_done, req, result)
