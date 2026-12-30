"""Background generation worker with cancellable job handles.

Runs one long task at a time in a daemon thread so the tkinter main loop
never blocks. Lifecycle events travel through a thread-safe queue that the
window polls with ``after()``:

    ("started", job)
    ("success", job, result, on_done)
    ("error", job, error_text, on_done)
    ("cancelled", job, on_done)
"""

from __future__ import annotations

import queue
import threading
import time
import traceback
from dataclasses import dataclass, field
from typing import Any, Callable

IDLE = "idle"
RUNNING = "running"
SUCCESS = "success"
ERROR = "error"
CANCELLED = "cancelled"


@dataclass
class JobHandle:
    """Describes one active generation job and carries its cancel flag."""

    label: str
    media_type: str = ""
    model: str = ""
    started_at: float = field(default_factory=time.time)
    cancel_event: threading.Event = field(default_factory=threading.Event)

    @property
    def elapsed(self) -> float:
        """Seconds since the job started."""
        return max(0.0, time.time() - self.started_at)

    @property
    def cancelled(self) -> bool:
        """True once the operator requested cancellation."""
        return self.cancel_event.is_set()


class ToolWorker:
    """Single-task background runner with queue-based UI feedback."""

    def __init__(self, event_queue: "queue.Queue[tuple[Any, ...]]") -> None:
        self._event_queue = event_queue
        self._thread: threading.Thread | None = None
        self._job: JobHandle | None = None

    @property
    def is_running(self) -> bool:
        """True while a background task is executing."""
        return self._thread is not None and self._thread.is_alive()

    @property
    def current_job(self) -> JobHandle | None:
        """The job currently executing (or None when idle)."""
        return self._job if self.is_running else None

    def submit(
        self,
        job: JobHandle,
        fn: Callable[[JobHandle], Any],
        *,
        on_done: Callable[..., None] | None = None,
    ) -> bool:
        """Run ``fn(job)`` in a background thread; False when busy."""
        if self.is_running:
            return False
        self._job = job
        self._thread = threading.Thread(
            target=self._run, args=(job, fn, on_done), daemon=True,
            name=f"toolbox-job-{job.label}",
        )
        self._thread.start()
        return True

    def cancel(self) -> bool:
        """Request cooperative cancellation of the active job."""
        job = self.current_job
        if job is None:
            return False
        job.cancel_event.set()
        return True

    def _run(
        self,
        job: JobHandle,
        fn: Callable[[JobHandle], Any],
        on_done: Callable[..., None] | None,
    ) -> None:
        self._event_queue.put(("started", job))
        try:
            result = fn(job)
        except Exception:
            error_text = traceback.format_exc()
            self._event_queue.put(("error", job, error_text, on_done))
            return
        if job.cancelled:
            self._event_queue.put(("cancelled", job, on_done))
            return
        self._event_queue.put(("success", job, result, on_done))
