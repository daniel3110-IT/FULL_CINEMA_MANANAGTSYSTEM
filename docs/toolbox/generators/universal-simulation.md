# Universal Simulation Architecture — 1 Data Core + N Adapters

> **Purpose:** reusable simulation for arbitrary software systems (Nextcloud, Dolibarr,
> Invoice Ninja, ERPNext, Odoo, …). Generate the fictional company world **once**
> (`simulation_welt.json`), then push it through the matching adapter.
> **Scripts:** [`scripts/generate_world.py`](scripts/generate_world.py) (data core) ·
> [`scripts/push_to_target.py`](scripts/push_to_target.py) (adapters)
> **Related:** [`nextcloud-test-data.md`](nextcloud-test-data.md) (Nextcloud-specific recipe) ·
> [`universal-all-in-one.md`](universal-all-in-one.md) (all-in-one script: SQL/NoSQL · PDF+XML · `--serve` API)
> **Last updated:** 2026-12-28 · **Back to:** [`README.md`](README.md)

---

## 1. Architecture principle — 1 core + many adapters

Instead of writing a new script per program, separate data generation from the target software:

| Level | Task | Example |
|---|---|---|
| 1. Universal data core | Generates one consistent company world as `simulation_welt.json` | company "Keller Metallbau GmbH", project "Hallenbau Süd", invoice 14,500 €, contact, line items |
| 2. Target adapters | Read the JSON and translate it into each software's format | Nextcloud adapter: folders + `.docx` · Dolibarr adapter: REST push · Invoice Ninja adapter · CSV adapter (universal fallback for Lexoffice, sevDesk, Odoo, …) |

## 2. Step 1 — data core (`generate_world.py`)

Creates a software-independent world in `simulation_welt.json`:

- **Products/services catalogue** — 5 service items with SKU, net price, VAT 19 %
- **Customers** — company, address, contact, e-mail, project (title/status/description),
  invoice number/date/status + invoice line items (product refs, quantity, single price)

```bash
pip install faker          # workstation only
python3 generate_world.py 8            # number of customers (default 8)
```

## 3. Step 2 — adapters (`push_to_target.py`)

All adapters read the same `simulation_welt.json`:

| Adapter | Target | Output / effect |
|---|---|---|
| `export_universal_csv()` | any ERP/accounting software (Odoo, ERPNext, Lexoffice, sevDesk, …) | `kunden_import.csv` + `rechnungen_import.csv` (semicolon, UTF-8) |
| `export_nextcloud_files()` | Nextcloud / file system | per-customer folder + `Projektakte_<KD>.docx` (project file) |
| `push_to_dolibarr()` | Dolibarr REST API | creates third parties + invoices, then validates them |

```bash
pip install python-docx requests   # workstation only
python3 push_to_target.py          # CSV + Nextcloud export; Dolibarr only when env is set
```

**Dolibarr push** stays opt-in: credentials come from the environment
(`DOLIBARR_URL`, `DOLIBARR_API_KEY` — the same names the repo's own
`scripts/seed_dolibarr_gastro.php` uses). Without them the push is skipped.

## 4. Adding a new target software

1. **CSV import available?** Use `export_universal_csv()` output and map columns once
   at import time.
2. **REST API available?** Copy `push_to_dolibarr()`, change the endpoint
   (e.g. Invoice Ninja `/api/v1/clients`, ERPNext `/api/resource/Customer`) and map
   the fields from `WORLD["kunden"]`.
3. **Real invoice PDFs needed?** After the API import, fetch the finished PDFs via the
   system's download endpoint (`/documents/download`, `/invoices/{id}/download`) and
   store them in the matching Nextcloud folder.

## 5. CINEHAUS context (dev stack)

| System | Where | Adapter |
|---|---|---|
| Nextcloud | http://localhost:8080 | `export_nextcloud_files()` → upload / `occ files:scan` (see [`nextcloud-test-data.md`](nextcloud-test-data.md) §5) |
| Dolibarr | :8092 (Rev. 94) | `push_to_dolibarr()` |
| Invoice Ninja | :8093 (Rev. 94) | future adapter (pattern §4.2) |

## 6. Rules

1. **Dev/Test only** — fictional company data; never production (AGENTS.md §2e).
2. **No API keys in code or docs** — environment / `.env` only (AGENT.md §10).
3. **No new app dependency** — `faker`, `python-docx`, `requests` stay on the workstation.
4. **Keep generated output out of the repo** — scratch dir or `dev_and_test/assets/`.
