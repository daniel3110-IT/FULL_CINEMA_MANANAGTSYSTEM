# Nextcloud Test Data — Scenario-Based Content Simulation

> **Purpose:** generate realistic test content (Word · Excel · PowerPoint · E-mail)
> for Nextcloud in Dev/Test — a coherent fictional company scenario instead of
> random filler text.
> **Context:** CINEHAUS dev stack Nextcloud at http://localhost:8080 (integration flag
> `nextcloud`). **Scripts:** [`scripts/generate_testfiles.py`](scripts/generate_testfiles.py) (quick random) ·
> [`scripts/simulate_company.py`](scripts/simulate_company.py) (company simulation)
> **Related:** [`universal-simulation.md`](universal-simulation.md) — 1 data core + N adapters
> (CSV · Nextcloud · Dolibarr REST).
> **Last updated:** 2026-12-28 · **Back to:** [`README.md`](README.md)

---

## 1. Why real files, not empty dummies

Empty placeholder files do not exercise previews, full-text search or Office
integration (OnlyOffice / Collabora). Real `.docx` / `.xlsx` / `.pptx` / `.eml`
files with realistic German text, tables and metadata make search hits, previews
and mail flows realistic.

## 2. Prerequisites (workstation only)

```bash
pip install faker python-docx openpyxl python-pptx
```

> **Dependency note:** these packages are **Dev/Test workstation tools only** —
> they never become an app dependency (AGENT.md §6: no new deps in `app/`).

## 3. Route A — quick random files

Script: [`scripts/generate_testfiles.py`](scripts/generate_testfiles.py)

Generates per loop iteration: 1 Word report · 1 Excel sheet · 1 PowerPoint deck ·
1 `.eml` mail **+ 5 text-format files** — JSON (`Daten_<n>.json`) · YAML
(`Konfig_<n>.yaml`) · Markdown (`Notiz_<n>.md`) · TXT (`Protokoll_<n>.txt`) ·
CSV (`Liste_<n>.csv`). Adjust `COUNT` for the desired amount, then upload the folder.
Good for sheer volume tests; text is random (not scenario-coherent).

## 4. Route B — scenario-based company simulation (recommended)

Script: [`scripts/simulate_company.py`](scripts/simulate_company.py)

Builds a full fictional company across departmental folders with **coherent**
master data (employees, projects, customers) — the same project appears in the
Word protocol, the PowerPoint summary, the Excel invoice list and the e-mail thread.

| Folder | Content |
|---|---|
| `01_Vertrieb_Angebote/` | department folder (extension point for offers) |
| `02_Projekte_Laufend/<Projekt>/` | Word status protocol + PowerPoint management summary per project |
| `03_Buchhaltung_Umsaetze/` | `Umsatzuebersicht_2026.xlsx` — invoice list with **real formulas** (`=D2*0.19`, `=SUM(D2:D21)`) |
| `04_Kommunikation_Mails/` | `.eml` threads (request + reply with `AW:` subject) |

The invoice sheet carries real formulas so spreadsheet recalculation can be tested.

## 5. Import into Nextcloud

| Method | When | Steps |
|---|---|---|
| Web upload / desktop client | small amounts (≤ ~500 files) | drag & drop the generated folder into Nextcloud Files |
| Server copy + `occ files:scan` | large amounts | copy into the user's files dir, chown to the webserver user, then run `occ files:scan` |

Server import example (admin access, Dev/Test only):

```bash
# 1) copy the generated tree into the target user's files directory
#    e.g. <nextcloud-data>/<user>/files/Testdaten/
# 2) fix ownership for the webserver user (often www-data)
sudo chown -R www-data:www-data <nextcloud-data>/<user>/files/Testdaten/
# 3) let Nextcloud index the new files so they appear in the web UI
sudo -u www-data php occ files:scan --path="/<user>/files/Testdaten"
```

> Paths follow Nextcloud defaults — adapt to your CINEHAUS dev stack container layout.

## 6. Optional — unique texts via local Ollama

Instead of templates, call a local Ollama model (loopback — no cost, no data leaves
the workstation, AGENTS.md §2f):

```
POST http://localhost:11434/api/generate
{"model": "llama3.2", "prompt": "Schreibe ein kurzes, realistisches deutsches Meeting-Protokoll zum Thema …", "stream": false}
```

Replace the template paragraphs in the script with the API response text.

## 7. Optional — activity simulation

| Activity | Trick |
|---|---|
| File versions | re-run the script with changed numbers and overwrite files in the sync folder → Nextcloud creates real version history |
| Nextcloud Mail flows | send generated mails via `smtplib` to a local test server (Mailpit / GreenMail) wired per IMAP/SMTP into Nextcloud Mail |
| Search & preview | full-text hits come from the generated German texts themselves |

## 8. Rules

1. **Dev/Test only** — fictional company data; never production (AGENTS.md §2e).
2. **No real personal data** in names, mail addresses or bank details.
3. **No new app dependency** — pip packages stay on the workstation.
4. **Keep generated output out of the repo** — write to a scratch dir or
   `dev_and_test/assets/` (test artefacts, not documentation assets).
