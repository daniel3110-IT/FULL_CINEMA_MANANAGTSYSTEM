# SUMMARY — `archive/superseded/` (Rev. 85 leftovers, consolidated 2027-01-01)

> **Status: archived summary.** The `rev85/` leftover bundle (stray SQL, seed
> snapshots, old plans and credential stubs moved aside during the Rev. 85
> cleanup) was consolidated into this summary during the 2027-01-01 docs
> restructure. Originals removed.

## What this folder used to hold (rev85/)

| Original item | Content | Active successor |
|---|---|---|
| `plans/` (`PLAN.md`, `TASKS.md`, `EXECUTION_PLAN.md`, `HANDOFF_CHECKLIST.md`, `PLAN_POS_MANAGEMENT_PROFILE_GUI.md`) | pre-Rev. 85 planning snapshots | [`project/topics/00_OPEN_TOPICS/`](../../project/topics/00_OPEN_TOPICS) wave registers + [`docs/PLAN.md`](../../../PLAN.md) (repo root) |
| `legacy_sql/` (7 migration SQL files: archive/castcrew/pos-zreport/imax/schema-sync) | one-off Rev. 85 SQL slices | guarded schema blocks in `app/sql/cinehausdb.sql` |
| `archive_seed_sql/` (4 seed SQL files: users/films/reviews/transactions) | old seed snapshots | `dev_and_test/tes_seed/` + `database/seeds/dev_test/` |
| `credential_stubs/` (2 fictional test credential files) | fake demo credentials only | `dev_and_test/credentials/` |
| `stray/dev_and_test/simulations/pos_terminal_state.json` | stray simulator state file | `dev_and_test/simulations/sim_state.json` |

## Key facts retained

- Everything here was **superseded by Rev. 85+** and is not needed for
  operation; the single SQL schema file is `app/sql/cinehausdb.sql`
  (root import only — the app user is DML-only).
- Rule: archive content is reference only — never add new content here.
