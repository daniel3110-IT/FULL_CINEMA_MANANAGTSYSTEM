# Backup & Recovery — Open-Format Safety Gate

> **Audience:** human operator.
> **Goal:** create verifiable, open-format backups and restore them safely.
> **Tooling (Rev. 64):** `dev_and_test/tools_dev/backup_cinehaus.sh` ·
> `dev_and_test/tools_dev/restore_cinehaus.sh` ·
> `dev_and_test/tools_dev/backup_helper.py`.
> **Related:** [`safe_updates.md`](safe_updates.md) · [`production_runbook.md`](production_runbook.md).

---

## 1. What a backup contains (open formats — no lock-in)

| Artefact | Content |
|---|---|
| `db_full.sql` | full MariaDB dump (schema + data) |
| `tables/<Table>.json` | JSON exports of the 15 seed-critical tables (Benutzer, Film, Auffuehrung, Reservierung, TreueStufe, TreuePraemie, MitgliedPraemie, Merkliste, Sitzpraeferenz, FilmJournal, GruppenBuchung, GruppenTeilnehmer, GruppenSitz, FilmKollektion, KollektionFilm) |
| `asset_manifest.json` | asset inventory snapshot |
| `backup_metadata.json` | row counts + metadata for verification |
| `SHA256SUMS` | checksums for every artefact — verified on creation |

---

## 2. Create a backup

```bash
bash dev_and_test/tools_dev/backup_cinehaus.sh
```

- Writes an open-format backup directory with `SHA256SUMS` (verified).
- `dev_and_test/tools_dev/backup_helper.py` (stdlib only) builds the JSON
  tables, metadata and pairs.
- Backups are gitignored — store copies **off-host** (3-2-1 rule).

Recommended cadence:

| Trigger | Backup |
|---|---|
| Before every production release | mandatory |
| Nightly (cron) | automated |
| Before schema or bulk changes | mandatory |

Dev/Test nightly cron example (operator crontab — production stays human-executed):

```cron
15 3 * * * cd /path/to/repo && bash dev_and_test/tools_dev/backup_cinehaus.sh >> logs/backup.log 2>&1
```

---

## 3. Verify a backup

```bash
cd <backup-dir>
sha256sum -c SHA256SUMS          # fail-closed if anything differs
ls tables/*.json | wc -l         # expected table export count
```

- A checksum mismatch invalidates the backup → take a new one from the
  live DB before any destructive operation.
- Compare `backup_metadata.json` row counts with the live DB when in doubt.

---

## 4. Restore (dry run first)

```bash
# dry run (default): verifies checksums + shows what would be restored
bash dev_and_test/tools_dev/restore_cinehaus.sh <backup-dir>

# real restore (destructive — explicit --yes required)
bash dev_and_test/tools_dev/restore_cinehaus.sh <backup-dir> --yes
```

- Checksum verification runs first and **fails closed**.
- After import the script compares restored row counts with
  `backup_metadata.json`.
- Without `--yes` the script does not import anything.

---

## 5. Recovery drill (quarterly, on a dev copy)

1. Restore the latest backup into a scratch database.
2. Verify row counts match `backup_metadata.json`.
3. Open the app against the scratch DB: home, admin, POS smoke.
4. Record the drill date + result in the operations log.

---

## 6. What is NOT in the backup

- `.env` secrets (kept separately in the operator's secret store).
- Uploaded/generated static assets under `app/assets/img/` (re-generatable
  via `app/tools/generate_*.py`; `asset_manifest.json` records hashes).
- Application code (from the release repository/tag).

---

## 7. Retention guidance

| Backup type | Retention |
|---|---|
| Pre-release | until the next successful release + 30 days |
| Nightly | 14–30 days on-site, 90 days off-host |
| Monthly archive | 12 months |

---

*Rev. 65 (2026-12-21) — new operations guide; tooling from Rev. 64.*
