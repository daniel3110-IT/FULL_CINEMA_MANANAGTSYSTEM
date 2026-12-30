"""Seed manifest — machine-readable record of generated and seeded entities."""
from __future__ import annotations

import json
from dataclasses import asdict, dataclass, field
from datetime import datetime
from pathlib import Path


@dataclass
class SeedManifest:
    """Records what the seeder created so re-runs can reconcile state."""

    version: str = "1.0.0"
    generated_at: str = field(
        default_factory=lambda: datetime.now().isoformat(timespec="seconds")
    )
    cinema_name: str = ""
    total_companies: int = 0
    total_contacts: int = 0
    total_b2c_customers: int = 0
    total_events: int = 0
    total_invoices: int = 0
    total_payments: int = 0
    total_documents: int = 0
    cross_references: dict = field(default_factory=dict)

    def to_json(self) -> str:
        return json.dumps(asdict(self), indent=2, ensure_ascii=False)

    def save(self, path: Path) -> None:
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(self.to_json(), encoding="utf-8")

    @classmethod
    def load(cls, path: Path) -> "SeedManifest":
        return cls(**json.loads(path.read_text(encoding="utf-8")))
