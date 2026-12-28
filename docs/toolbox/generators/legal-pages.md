# Legal Pages — Impressum Generator

> **Tool:** https://impressum-generator.de/ · **Sign-up:** none
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

A free German Impressum generator. German law (TMG §5 · now DDG §5) requires every
commercial website to publish an imprint with operator identity and contact details.
The tool assembles a legally formatted Impressum text from a short form.

| Property | Value |
|---|---|
| Language | German (legal text) |
| Output | copy-paste Impressum text block |
| Sign-up | none |
| Cost | free |

## 2. Use cases in CINEHAUS

| Use case | Where it applies |
|---|---|
| Dev/Test demo website | placeholder imprint page for the CINEHAUS demo instance |
| Documentation mockups | legal-page layout testing |
| Operator onboarding | template starter text — operator replaces with real data later |

## 3. Workflow

1. Open https://impressum-generator.de/.
2. Fill in the operator fields — in Dev/Test use **fictional** data
   (e.g. a fictional cinema GmbH from [`fake-identities.md`](fake-identities.md)).
3. Generate the text.
4. Store it as a test fixture or paste into the Dev/Test page content.
5. Note tool + date in the fixture header.

## 4. Important rules

1. **Production legal text is a human/stakeholder decision** — a real Impressum for the
   live CINEHAUS site must be reviewed by the operator (escalation rule AGENT.md §10:
   client-visible legal texts are not AI-generated decisions).
2. **Fictional data only in Dev/Test** — never publish generated test content to production.
3. **German legal conventions** — keep the wording structure as generated; only the
   operator's real data may replace the placeholders.

## 5. Integration points

| Reference doc | Link target |
|---|---|
| Fake identity data | [`fake-identities.md`](fake-identities.md) |
| Placeholder text | [`placeholder-text.md`](placeholder-text.md) |
| Generator hub | [`generators.md`](README.md) |
