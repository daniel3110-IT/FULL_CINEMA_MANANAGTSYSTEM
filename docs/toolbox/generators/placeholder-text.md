# Placeholder Text — Lorem Ipsum DE

> **Tool:** https://www.loremipsum.de/ · **Sign-up:** none · **Cost:** free
> **Last updated:** 2026-12-28 · **Back to:** [`generators.md`](README.md)

---

## 1. What it offers

A German-hosted Lorem Ipsum generator with configurable paragraph/sentence counts
and a German-language variant (Blindtext). No account needed.

| Property | Value |
|---|---|
| Output | classic Latin Lorem Ipsum or German blind text |
| Options | paragraphs, sentences, words; HTML tags optional |
| Sign-up | none |
| Cost | free |

## 2. Use cases in CINEHAUS

| Use case | Where it applies |
|---|---|
| UI layout mockups | wireframe text blocks, card grids in `05_Frontend_and_UI_UX` specs |
| Knowledge-base templates | placeholder article bodies before real content |
| News module testing | dummy news entries in Dev/Test |
| Bilingual testing | DE blind text + EN lorem side by side to test `locale` switching |

## 3. Workflow

1. Open https://www.loremipsum.de/.
2. Choose language variant (Latin vs. German) and amount.
3. Generate → copy the text.
4. Paste into the mockup / test fixture; note `lorem ipsum placeholder` in the fixture
   header.

## 4. Rules

| Rule | Detail |
|---|---|
| Do not ship | placeholder text must never reach production content |
| Bilingual exception | for DE/EN pairs generate both variants when testing `__t()` flows |
| Mark clearly | fixture files start with `<!-- placeholder text — loremipsum.de -->` |
| No real claims | never paste real pricing/legal wording into placeholder blocks |

## 5. Integration points

| Reference doc | Link target |
|---|---|
| Legal pages | [`legal-pages.md`](legal-pages.md) |
| Generator hub | [`generators.md`](README.md) |
