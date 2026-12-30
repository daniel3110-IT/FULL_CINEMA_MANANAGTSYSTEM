# Fake Identities & Documents — DERKAUFMANN · Fake Name Generator · Onlinewahn

> **Tools:** https://derkaufmann.at/tools/fake-daten-generator/ ·
> https://www.fakenamegenerator.com/ · https://www.onlinewahn.de/generator/urzeug.htm ·
> https://www.onlinewahn.de/ · **Sign-up:** none · **Dev/Test only**
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. Tool comparison

| Tool | URL | What it generates | Language/Region |
|---|---|---|---|
| DERKAUFMANN Fake-Daten-Generator | https://derkaufmann.at/tools/fake-daten-generator/ | 15+ field types — name, birthdate, email, phone, address, company, IBAN, username, password, IPv4, website, Lorem Ipsum; 1–500 records; CSV/JSON/**SQL INSERT** export; optional seed | Austria / Germany · 100 % local in browser |
| Fake Name Generator | https://www.fakenamegenerator.com/ | complete identity profiles: name, address, phone, email, birthdate, SSN, credit card, occupation | 30+ countries incl. Germany |
| Onlinewahn Urzeug | https://www.onlinewahn.de/generator/urzeug.htm | German certificate/document generator | German |
| Onlinewahn hub | https://www.onlinewahn.de/ | hub of multiple German document generators (certificates, forms, etc.) | German |

## 2. DERKAUFMANN Fake-Daten-Generator (recommended)

Free browser tool by DERKAUFMANN IT-Service (Großwilfersdorf, Styria). Generates
**100 % locally in the browser** — nothing is sent to a server, no sign-up, GDPR-safe
(purely fictional data, no relation to real persons).

| Feature | Detail |
|---|---|
| Data types (15+) | Vorname · Nachname · Geschlecht · Geburtsdatum · E-Mail · Telefon · Straße · PLZ · Stadt · Land · Firma · IBAN · Benutzername · Passwort · IPv4 · Webseite · Lorem Ipsum |
| Quick presets | "Nur Personen" · "Adressen" · "Entwickler" · "Alle Felder" |
| Record count | 1–500 per run |
| Language / region | Österreich · Deutschland |
| Reproducibility | optional **Seed** → same dataset again |
| Exports | CSV (semicolon, UTF-8 BOM for Excel) · JSON · **SQL INSERT** · copy table |

### Workflow for CINEHAUS seed data

1. Open https://derkaufmann.at/tools/fake-daten-generator/.
2. Pick preset **Nur Personen** (customers/staff) or **Alle Felder** (full records).
3. Set region **Österreich** or **Deutschland**, count (up to 500); note the seed for a repeatable set.
4. Export **SQL INSERT** (or CSV/JSON) — drop the output into Dev/Test seed scripts
   (`dev_and_test/tes_seed/seed_*.php` / `database/seeds/dev_test/sql/`).
5. Note tool + date + seed in the seed-file header for traceability.

| Generator field | CINEHAUS field (seed data) |
|---|---|
| Vorname + Nachname | `Kunde` / `Benutzer` name columns |
| Straße / PLZ / Stadt / Land | address columns in seed SQL |
| Geburtsdatum | `Geburtsdatum` |
| E-Mail / Telefon | contact columns |
| Firma | optional profile flavour |
| IBAN | fictional payment profile (AT/DE format, never valid) |

> **IBAN note:** generated IBANs have correct AT/DE format but are fictional — test use only.

## 3. Fake Name Generator — test customer & staff profiles

Used to create realistic **text-only** test identities for seed data and QA records.

1. Open https://www.fakenamegenerator.com/.
2. Set options: Region **Germany**, gender, age range.
3. Click **Generate**; copy the profile fields you need.
4. Map fields to CINEHAUS test-account fields:

| Generator field | CINEHAUS field (seed data) |
|---|---|
| Given + family name | `Kunde` / `Benutzer` name columns |
| Address / city / postal code | address columns in seed SQL |
| Birthday | `Geburtsdatum` |
| Phone / email | contact columns |
| Occupation | optional profile flavour |

5. Store the generated values directly in seed scripts (`dev_and_test/tes_seed/seed_*.php`) or the
   Dev/Test seed bundle — **never** in production tables.

## 4. Onlinewahn generators (German documents)

1. Open https://www.onlinewahn.de/ (hub) or the Urzeug page
   (https://www.onlinewahn.de/generator/urzeug.htm).
2. Choose the document type (certificate, form, notice).
3. Fill in fictional data from §2; generate the PDF.
4. Store preview PDFs under `dev_and_test/assets/` (not `docs/assets/` — they are
   test artefacts, not documentation images).

## 5. Use cases in CINEHAUS

| Use case | Where it feeds |
|---|---|
| Bulk 1–500 record sets (CSV/JSON/SQL) | DERKAUFMANN generator export → seed data |
| Member/customer test accounts | `dev_and_test/tes_seed/seed_bulk.php`, seed data bands |
| Staff account test data | Dev/Test seed bundle (`database/seeds/dev_test/`) |
| HR/document simulation | staff onboarding mock flows |
| QA record variety | `dev_and_test/tests/` fixtures |

## 6. Hard rules (Dev/Test only)

1. **Fictional only** — generated identities are test data; never mix them with real personal data (AGENT.md §10, AGENTS.md §2e).
2. **Never production** — no generated identity may enter a production table, log or email.
3. **No real credentials** — generated passwords/credit cards are fake; do not use them against any real service.
4. **Traceability** — note in the seed file header that data originates from a generator (tool + date).
5. **GDPR-safe** — since the data is synthetic, no personal-data processing occurs.

## 7. Integration points

| Reference doc | Link target |
|---|---|
| Realistic portrait faces | [`avatars-realistic.md`](avatars-realistic.md) |
| Certificate templates | [`employment-certificates.md`](employment-certificates.md) |
| Generator hub | [`generators.md`](README.md) |
