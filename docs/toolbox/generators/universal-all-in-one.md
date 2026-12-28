# Universal All-in-One Simulation — SQL/NoSQL · Icons · Invoice PDF+XML · Office · REST Server

> **Purpose:** one command builds a complete digital universe for any software project
> profile — databases, images, invoice PDFs + e-invoice XML, Office documents and an
> optional local REST server (`--serve`) — all consistent from one data core.
> **Script:** [`scripts/universal_sim.py`](scripts/universal_sim.py)
> **Related:** [`universal-simulation.md`](universal-simulation.md) (1 data core + N adapters) ·
> [`nextcloud-test-data.md`](nextcloud-test-data.md) (Nextcloud recipe)
> **Last updated:** 2026-12-28 · **Back to:** [`README.md`](README.md)

---

## 1. What the platform generates

All data comes from one shared core — every ID, customer name, image and invoice
fits together across all layers:

| Area | Generated files & services | Use case |
|---|---|---|
| SQL & NoSQL | `sql/app.sqlite` (live DB) · `sql/dump.sql` (PostgreSQL/MySQL DDL+INSERT) · `nosql/data.json` (MongoDB) · `nosql/stream.ndjson` | fill own backends, ORMs (Prisma, TypeORM, SQLAlchemy) or NoSQL stores |
| Icons & images | PNG logos/avatars per customer (`bilder/<KD-ID>.png`) | avatars, product tiles, company logos for web apps & shops |
| Invoices (PDF + e-invoice) | print-ready PDFs (`rechnungen/<RE-NR>.pdf`) + structured XRechnung-style XMLs (`rechnungen/<RE-NR>.xml`) | accounting tests, OCR/Paperless-ngx import, e-invoice parsers |
| Local Office documents | Word contracts (`.docx`), Excel overview (`.xlsx`), `.eml` mails in per-customer folders | Nextcloud sync, DMS systems, full-text search tests |
| Text formats | per-customer JSON · YAML · Markdown (`formate/<KD-ID>.{json,yaml,md}`) | config/YAML parser tests, markdown rendering, JSON fixtures |
| Integrated web server | local HTTP + REST API (`--serve`, loopback only) | own web app (React, Vue, Next.js, Flutter) reads JSON endpoints, images and PDFs live |

## 2. Prerequisites (workstation only)

```bash
pip install faker pillow reportlab python-docx openpyxl fastapi uvicorn
```

> Dev/Test workstation tools only — never an app dependency (AGENT.md §6).

## 3. Project profiles

| Profile | Title | Services | Price range |
|---|---|---|---|
| `saas` | B2B Cloud & SaaS Software | Enterprise Cloud-Lizenz · API-Flatrate Pro · Dedicated Server Setup · 24/7 SLA Support | 150–3200 € |
| `shop` | E-Commerce & Hardware-Handel | Workstation Pro i9 · 34 Zoll Curved Monitor · Mechanische Tastatur · Dockingstation Thunderbolt | 79–2490 € |
| `klinik` | Gesundheitswesen & Praxis-Software | Diagnostik-Paket Basis · Laboranalyse Komplett · Telemedizin-Beratung · Vorsorge-Checkup | 65–950 € |

Adapt the `PROFILE` dictionary at the top of the script for new industries/categories.

## 4. Usage

```bash
# generate files & databases only (e.g. 25 shop records)
python universal_sim.py --projekt shop --anzahl 25

# generate AND start the local web server / API immediately
python universal_sim.py --projekt saas --anzahl 10 --serve
```

Output directory: `./sim_<profil>/` with `sql/` `nosql/` `bilder/` `rechnungen/` `dokumente/` `formate/`.

### Endpoints when `--serve` is active (loopback 127.0.0.1 only)

| URL | Content |
|---|---|
| `http://localhost:8080/api/all` | complete universe as JSON |
| `http://localhost:8080/api/kunden` | customer list (id, firma, icon_url) |
| `http://localhost:8080/bilder/KD-SAAS-101.png` | generated icon |
| `http://localhost:8080/rechnungen/RE-2026-1001.pdf` | invoice PDF |
| `http://localhost:8080/rechnungen/RE-2026-1001.xml` | e-invoice XML |

> **Port note:** default is 8080 — in the CINEHAUS dev stack Nextcloud already uses
> :8080. Change the `port=` argument of `start_local_webserver()` (or stop Nextcloud)
> when running both at once.

## 5. Relation to the adapter architecture

| Approach | When |
|---|---|
| `universal_sim.py` (this tool) | one self-contained command: databases + images + PDFs + Office + live API for a project profile |
| [`universal-simulation.md`](universal-simulation.md) | JSON data core (`simulation_welt.json`) + target adapters (CSV, Nextcloud files, Dolibarr REST) for pushing into existing systems |

Both share the same principle: **one consistent data core, many output formats.**

## 6. Possible extensions (not built in)

- POST/PUT/DELETE endpoints on the local server so a frontend can edit simulated data live.
- Docker setup with real PostgreSQL / MongoDB / MinIO containers instead of SQLite/files.

## 7. Rules

1. **Dev/Test only** — fictional data; never production (AGENTS.md §2e).
2. **Loopback only** — the server binds `127.0.0.1`; `0.0.0.0` needs human approval (AGENTS.md §2f).
3. **No new app dependency** — pip packages stay on the workstation.
4. **Keep generated output out of the repo** — scratch dir or `dev_and_test/assets/`.
