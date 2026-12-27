"""CINEHAUS – seeding module: Stalwart Mail traffic (Rev. 106).

~1,000 internal/external email threads sent over the Stalwart submission port
(localhost:8587) between staff mailboxes and cinema partners (film distributors,
concession suppliers, ticketing vendors, B2B event clients) — referencing
Nextcloud documents, Matrix/Talk discussions and invoice numbers.

Falls back gracefully (skipped) when the mail server is unreachable.
"""
from __future__ import annotations

import random
import smtplib
from email.message import EmailMessage

import seed_common as C

NAME = "email_traffic"
TARGET = 1000
SMTP_HOST, SMTP_PORT = "localhost", 8587
PARTNERS = ["distribution@filmhaus.example", "orders@popcorn-gross.example",
            "billing@ticketpay.example", "events@stadtwerke.example",
            "booking@arthouse-verleih.example"]
SUBJECTS = [
    "Invoice INV-2026-{n} attached",
    "Delivery confirmation {n}",
    "Screening schedule week {n}",
    "DCP transfer for film F{n}",
    "B2B event request #{n}",
    "Contract CONTRACT-2026-{n} signed",
]


def build_mail(idx: int) -> EmailMessage:
    rng = random.Random(3000 + idx)
    to = PARTNERS[idx % len(PARTNERS)] if idx % 3 else f"staff{idx % 60:02d}@cinehaus.local"
    msg = EmailMessage()
    msg["From"] = f"staff{idx % 60:02d}@cinehaus.local"
    msg["To"] = to
    msg["Subject"] = SUBJECTS[idx % len(SUBJECTS)].format(n=idx % 500)
    msg.set_content(
        f"Hello,\n\nplease see Nextcloud document INV-2026-{idx % 500:04d}.pdf and "
        f"the Matrix room discussion (#cinema-operations).\n"
        f"Reference amount: {rng.randint(100, 9000)} EUR.\n\nBest regards,\nCINEHAUS"
    )
    return msg


def run(dry_run: bool, state: dict) -> dict:
    mod = state["modules"].setdefault(NAME, {"next_index": 0})
    start = int(mod.get("next_index", 0))
    created = skipped = 0
    server = None
    if not dry_run:
        try:
            server = smtplib.SMTP(SMTP_HOST, SMTP_PORT, timeout=5)
        except OSError:
            server = None

    for idx in range(start, TARGET):
        if dry_run or server is None:
            skipped += 1
        else:
            try:
                server.send_message(build_mail(idx))
                created += 1
            except Exception:  # noqa: BLE001
                skipped += 1
                try:
                    server = smtplib.SMTP(SMTP_HOST, SMTP_PORT, timeout=5)
                except OSError:
                    server = None
        mod["next_index"] = idx + 1
        if not dry_run and (idx + 1) % 200 == 0:
            C.save_checkpoint(state)

    if server is not None:
        try:
            server.quit()
        except Exception:  # noqa: BLE001
            pass
    return C.module_result(NAME, TARGET, created, skipped, dry_run)
