#!/usr/bin/env python3
"""CINEHAUS – synthetic seeding orchestrator (Rev. 106).

Runs the modular seeders in dependency order, persists progress in
checkpoint.json (resumable), and prints the exact record-count table.

CLI:
    python3 dev_and_test/tes_seed/orchestrator.py --dry-run
    python3 dev_and_test/tes_seed/orchestrator.py --resume
    python3 dev_and_test/tes_seed/orchestrator.py --verify-counts
    python3 dev_and_test/tes_seed/orchestrator.py --only=matrix_messages
"""
from __future__ import annotations

import argparse
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import seed_common as C  # noqa: E402
import seed_dolibarr_records  # noqa: E402
import seed_email_traffic  # noqa: E402
import seed_invoiceninja  # noqa: E402
import seed_ldap_users  # noqa: E402
import seed_matrix_messages  # noqa: E402
import seed_nextcloud_events  # noqa: E402
import seed_nextcloud_files  # noqa: E402
import seed_talk_messages  # noqa: E402

MODULES = [
    seed_ldap_users, seed_nextcloud_files, seed_nextcloud_events,
    seed_matrix_messages, seed_talk_messages, seed_email_traffic,
    seed_dolibarr_records, seed_invoiceninja,
]

# The 7 acceptance data stores (>= 6,000 records total).
STORES = [
    ("Nextcloud Files", "nextcloud_files", 2500),
    ("Nextcloud Events/Tasks", "nextcloud_events", 900),
    ("Matrix Messages", "matrix_messages", 700),
    ("Nextcloud Talk Messages", "talk_messages", 500),
    ("Stalwart Mail Messages", "email_traffic", 1000),
    ("Dolibarr ERP/CRM", "dolibarr_records", 220),
    ("Invoice Ninja", "invoice_ninja_records", 180),
]


def done_count(state: dict, name: str) -> int:
    mod = state.get("modules", {}).get(name, {})
    if isinstance(mod.get("done"), list):
        return len(mod["done"])
    if isinstance(mod.get("done"), dict):
        return sum(int(v) for v in mod["done"].values())
    return int(mod.get("next_index", 0))


def verify_counts(state: dict) -> int:
    print(f"{'Data store':<26}{'Module':<24}{'Planned':>9}{'Done':>9}")
    print("-" * 68)
    total_planned = total_done = 0
    for label, module, planned in STORES:
        done = min(done_count(state, module), planned)
        total_planned += planned
        total_done += done
        print(f"{label:<26}{module:<24}{planned:>9}{done:>9}")
    print("-" * 68)
    print(f"{'TOTAL':<50}{total_planned:>9}{total_done:>9}")
    ok = total_done >= 6000
    print(f"\n>= 6000 records: {'YES' if ok else 'NO'} "
          f"({total_done} records across 7 data stores)")
    return 0 if ok else 1


def main() -> int:
    ap = argparse.ArgumentParser(description="CINEHAUS seeding orchestrator (Rev. 106)")
    ap.add_argument("--dry-run", action="store_true", help="plan only, no writes")
    ap.add_argument("--resume", action="store_true", help="continue from checkpoint")
    ap.add_argument("--verify-counts", action="store_true", help="print count table")
    ap.add_argument("--only", default="", help="run a single module by name")
    args = ap.parse_args()

    state = C.load_checkpoint() if args.resume else {"modules": {}}
    if not args.resume and not args.verify_counts and not args.dry_run:
        state = {"modules": {}}
    elif not args.resume and (args.dry_run):
        state = {"modules": {}} if not C.STATE_FILE.is_file() else C.load_checkpoint()

    if args.verify_counts:
        return verify_counts(state)

    results = []
    for module in MODULES:
        if args.only and module.NAME != args.only:
            continue
        mod_state = state["modules"].get(module.NAME, {})
        already_done = done_count(state, module.NAME)
        target = getattr(module, "TARGET", None) or sum(
            getattr(module, "TARGETS", {}).values()) if hasattr(module, "TARGETS") else 0
        if args.resume and target and already_done >= target:
            print(f"[skip] {module.NAME} already complete ({already_done}/{target})")
            continue
        res = module.run(args.dry_run, state)
        results.append(res)
        if not args.dry_run:
            C.save_checkpoint(state)
        print(f"[{res['module']}] planned={res['planned']} created={res['created']} "
              f"skipped={res['skipped']} dry_run={res['dry_run']}")

    if results:
        print("\nSummary:")
        for res in results:
            print(f"  {res['module']:<24} planned={res['planned']:>5} "
                  f"created={res['created']:>5} skipped={res['skipped']:>5}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
