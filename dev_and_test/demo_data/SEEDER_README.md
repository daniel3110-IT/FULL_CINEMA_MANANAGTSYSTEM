# Demo Data — German Cinema Test Environment (Dev/Test Only)

Generated German (de_DE) test data for the CINEHAUS Cinema Management System.
All data is fictional but uses authentic German business naming conventions
(no placeholder names such as "Max Mustermann" or "Musterfirma").

**Never import this data into production.**

## Structure

- `assets/` — Generated business documents:
  - `ANGEBOT-*.pdf` — quotes with CINEHAUS letterhead
  - `BUCHUNG-*.pdf` — booking confirmations
  - `VERANSTALTUNGSUEBERSICHT-2026.pdf` — event overview
  - `VERANSTALTUNGSKONZEPT-*.docx` — event concepts
  - `VERTRAG-*.docx` — supplier contracts
  - `PROTOKOLL-*.docx` — meeting minutes
  - `KALKULATION-*.xlsx` — budget calculations (working SUM formulas)
  - `STUNDEN-*.xlsx` — shift timesheets (working SUM formulas)
  - `KICKOFF-*.pptx` — 4-slide kickoff decks
  - `EMAIL-*.eml` — German e-mail threads with timestamps
- `seed_manifest.json` — machine-readable manifest of all seeded entities
  and cross-service ID references (written at runtime)

## Prerequisites

```bash
python3 -m pip install -r requirements-seeder.txt
```

## Environment Variables

| Variable | Default | Purpose |
|---|---|---|
| `DOLIBARR_URL` | `http://localhost:8092` | Dolibarr base URL |
| `DOLIBARR_API_KEY` | — (required) | Dolibarr REST API key |
| `INVOICENINJA_URL` | `http://localhost:8093` | Invoice Ninja base URL |
| `INVOICENINJA_TOKEN` | — (required) | Invoice Ninja API token |
| `NEXTCLOUD_URL` | `http://localhost:8080` | Nextcloud base URL |
| `NEXTCLOUD_USER` | `admin` | Nextcloud admin user |
| `NEXTCLOUD_PASSWORD` | — (required) | Nextcloud admin password |
| `CINEMA_DEMO_DATA_ROOT` | `dev_and_test/demo_data` | Output root override |

No credential is hardcoded — all secrets come from the environment.

## Running

```bash
# Dry run — prints the plan, changes nothing, exits 0
python3 scripts/run_seeds.py --dry-run

# Full run — generates data + documents, seeds all three services
python3 scripts/run_seeds.py

# Bash wrapper (Bash 3.2+ safe)
bash scripts/test_setup.sh --dry-run
bash scripts/test_setup.sh --with-demo
```

## What Gets Seeded

| Service | Actions |
|---|---|
| Dolibarr | Best-effort base config (EUR, VAT 19%/7%, modules), 12 third parties, ~18 contacts, 15 projects, company invoices |
| Invoice Ninja | 20 clients (12 B2B + 8 B2C), 20 invoices (19% + 7% MwSt.), ~16 payments (~80% paid) |
| Nextcloud | 5 department groups, team folder tree, all generated documents via WebDAV |

## Safety Notes

- Dev/Test only — never import into production.
- Idempotent re-runs: duplicate groups/invoices are skipped or reported, not duplicated.
- ID bands (see `generators/config.py`) keep local IDs collision-free across services.
