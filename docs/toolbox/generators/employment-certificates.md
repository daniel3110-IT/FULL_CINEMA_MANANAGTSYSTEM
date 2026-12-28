# Employment Certificates — Arbeitszeugnis Generator

> **Tool:** https://www.arbeitszeugnisgenerator.de/ · **Sign-up:** none · **Dev/Test only**
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

A free German employment-reference (Arbeitszeugnis) generator. Fill in employee name,
position, dates and performance wording; the tool assembles a complete German work
certificate text. Useful for HR-related test scenarios.

| Property | Value |
|---|---|
| Language | German (legal wording conventions) |
| Input | employee name, role, period, grade/wording choices |
| Output | formatted certificate text (copy/print) |
| Sign-up | none |
| Cost | free |

## 2. Use cases in CINEHAUS

| Use case | Where it applies |
|---|---|
| Staff offboarding mock flows | HR test scenarios in Dev/Test |
| Document-layout testing | certificate templates for staff-related PDFs |
| Demo data flavour | fictional staff-history records in seeded demos |

> Note: CINEHAUS has **no production HR module** — this tool serves purely as a
> source of realistic German document text for test data and layout mockups.

## 3. Workflow

1. Open https://www.arbeitszeugnisgenerator.de/.
2. Fill in **fictional** employee data (use [`fake-identities.md`](fake-identities.md) profiles).
3. Pick wording/grade; generate the text.
4. Copy the text into the test fixture or save a PDF under `dev_and_test/assets/`.
5. Note tool + date in the fixture header.

## 4. Hard rules

1. **Fictional employees only** — never generate a certificate for a real person.
2. **Dev/Test only** — never shipped to production or sent by mail.
3. **German legal language** — keep the generated wording verbatim in test fixtures.
4. **No personal data** — no real names, addresses or personnel numbers.

## 5. Integration points

| Reference doc | Link target |
|---|---|
| Fake identity profiles | [`fake-identities.md`](fake-identities.md) |
| Legal page generator | [`legal-pages.md`](legal-pages.md) |
| Generator hub | [`generators.md`](README.md) |
