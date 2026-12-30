# dev_and_test/tes_seed — Test-/Deko-/Fake-Seeds & komplette App-CLI

> **Nicht produktiv!** Zentrale Seed-Ablage für DEV/TEST: die komplette
> App-CLI (früher `app/cli`) und die Python-Seeding-Pipeline.
> Branding-Templates liegen **nicht** hier, sondern in
> `app/media/marketing/branding_template/` (Master: `00_AI_PROJECT_TEMPLATES/01_Chehaus_Branding/`).

## Quickstart

```bash
# 1) Templates + Branding (20) + 80 Abteilungsdateien erzeugen/deployen
python3 scripts/generate_templates.py

# 2) PHP-CLI (komplette App-CLI liegt hier): Demo-Daten in die Web-DB
php dev_and_test/tes_seed/seed_all.php
php dev_and_test/tes_seed/seed_branding_templates.php

# 3) Python-Pipeline (LDAP/Nextcloud/Matrix/Talk/Mail/Dolibarr/InvoiceNinja)
python3 dev_and_test/tes_seed/orchestrator.py --dry-run
python3 dev_and_test/tes_seed/orchestrator.py --resume

# 4) Kompletter DEV/TEST-Reset inkl. Seeds + Misch-Simulator
bash scripts/reset_and_seed_env.sh dev        # oder: test (down -v)
```

## Inhalt

| Bereich | Inhalt |
|---|---|
| **CLI (PHP)** | 60 Top-Level-Skripte (36 `seed_*.php` + 24 Tools: `install_clean.php`, `backup.php`, `webhook_cron.php`, …), `seed_massive/` (4), `seed_rev85/` (8), `data/wiki_articles_content.php` |
| Python-Pipeline | `orchestrator.py`, `seed_common.py` + 8 `seed_*.py`, `checkpoint.json`, `generated/ldap_staff.ldif` |
| Doku | `README.md` (diese Datei) |

## CLI — komplett aus `app/cli` migriert (alter Ordner gelöscht)

`app/cli` existiert nicht mehr: alle 73 Dateien wurden hierher verschoben
(`scripts/migrate_app_cli_to_tes_seed.py`). In den PHP-Dateien wurden die
App-Pfade auf die neue Lage umgeschrieben:

| alt (in `app/cli`) | neu (in `dev_and_test/tes_seed`) |
|---|---|
| `__DIR__ . '/../db.php'` | `__DIR__ . '/../../app/db.php'` |
| `__DIR__ . '/../includes/…'` | `__DIR__ . '/../../app/includes/…'` |
| `dirname(__DIR__) . '/media/…'` | `dirname(__DIR__, 2) . '/app' . '/media/…'` |
| `seed_massive/`, `seed_rev85/`: `'/../../X'` | `'/../../../app/X'` |

Gleichordner-Referenzen (`data/`, `display_campaign_*.php`, `_common.php`)
bleiben gültig, `dirname(__DIR__, 2)` (Projektroot) ebenfalls — `app/cli` und
`dev_and_test/tes_seed` liegen auf gleicher Tiefe.

**Container:** Damit `php cli/...` in den Containern weiterläuft, mounten die
Compose-Dateien `tes_seed` auf die alten Container-Pfade:

| Compose | Service(s) | Mount |
|---|---|---|
| `docker-compose.dev.yml` | `web` | `./dev_and_test/tes_seed:/var/www/html/app/cli` |
| `dev_and_test/docker_containers/docker-compose.yml` | web, core-api, public-web, admin-suite, pos-kiosk, cinema-control, kiosk-display | `../../dev_and_test/tes_seed:/var/www/html/cli` + `../../app:/var/www/app` |

```bash
# Host (aus dem Projektroot)
php dev_and_test/tes_seed/seed_all.php
# Container (Aufruf bleibt wie gehabt)
docker exec cinemagsys-web php cli/seed_all.php
docker compose -f docker-compose.dev.yml exec web php cli/seed_all.php
```

`scripts/test_setup.sh` und `scripts/seed_dev.sh` nutzen weiter `php cli/…`
und funktionieren über den dev-Compose-Mount.

## Branding — liegt NICHT in tes_seed

Die 20 Chehaus-Branding-Templates (8 Icons, 4 Maskottchen-Posen, 4 Layouts,
4 PDFs; kebab-case) liegen ausschließlich in
`app/media/marketing/branding_template/` — Master-Quelle:
`00_AI_PROJECT_TEMPLATES/01_Chehaus_Branding/` (deutsche Originalnamen).
In `dev_and_test/tes_seed/` gibt es bewusst **kein** `branding_template/`.

Deploy/Regenerieren:

```bash
python3 scripts/generate_templates.py                       # generiert + deployt nach app/media/...
php dev_and_test/tes_seed/seed_branding_templates.php       # schreibt die 20 Dateien direkt nach app/media/...
```

## Python-Seeding-Pipeline (aus `dev_and_test/seeding` migriert)

Der frühere Ordner `dev_and_test/seeding/` wurde **komplett hierher
verschoben** (alter Ordner gelöscht; Skript `scripts/migrate_seeding_to_tes_seed.py`):

| Datei | Zweck |
|---|---|
| `orchestrator.py` | Einstiegspunkt: Seeder in Abhängigkeitsreihenfolge, `checkpoint.json`-basiert (resumable) |
| `seed_common.py` | gemeinsame Helfer (`import seed_common as C`) |
| `seed_ldap_users.py`, `seed_nextcloud_files.py`, `seed_nextcloud_events.py`, `seed_matrix_messages.py`, `seed_talk_messages.py`, `seed_email_traffic.py`, `seed_dolibarr_records.py`, `seed_invoiceninja.py` | 8 Service-Seeder |
| `checkpoint.json`, `generated/ldap_staff.ldif`, `__init__.py` | Fortschritt/Resume, LDIF-Output, Paket-Marker |

```bash
python3 dev_and_test/tes_seed/orchestrator.py --dry-run
python3 dev_and_test/tes_seed/orchestrator.py --resume
python3 dev_and_test/tes_seed/orchestrator.py --verify-counts
```

Referenzen wurden mitmigriert (`dev_and_test/demo_data/README.md`,
`demo_data/manifest.json`, `demo_data/{openldap,nextcloud,dolibarr}/README.md`,
`cinema_containercontrol_py/cli.py`); historische Reports unter
`docs/completed/` und `docs/reference/deepdrift_reports/` bleiben als
Zeitdokumente unverändert.

## Wo es automatisch startet

| Automatik | Was passiert |
|---|---|
| `scripts/reset_and_seed_env.sh [dev\|test]` | Phase 1 `generate_templates.py` (Branding-Deploy + 80 Dateien), Phase 2b Team-Ordner, Phase 3 Nextcloud-Seed (Talk/Deck/Mail), Phase 4 Dolibarr-Katalog + Misch-Simulator (`--orders 15`) |
| `dev_and_test/cinema_containercontrol_py/masterplan_gui.py` | Buttons „DEV Update & Synchronisieren“, „TEST Reset & Neu Befüllen (100% Deutsch)“, „Dolibarr Misch-Simulator starten (Testbestellungen)“ (threading + Popen, nicht-blockierend) |
| `scripts/simulate_dolibarr_orders.py --orders 15` | Misch-Simulator (Gastronomie/Bar/Snacks/Shop), vom Reset-Skript und GUI-Button ausgelöst |
| `scripts/sync_nextcloud_groupfiles.py` | 80 Abteilungsdateien → `Teams/{Marketing,Events,Technik,Verwaltung}`, Branding → `Vorlagen/Chehaus_Branding` |
| `scripts/setup_nextcloud_teamfolders.py` | Team-Ordner (groupfolders) für alle 6 Teams via Circles-API + je 3 deutsche Fachdateien pro Gruppe (9 neue unter `00_AI_PROJECT_TEMPLATES/03_Team_Fachdateien/`) |
