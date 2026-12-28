# Business & Operations Templates — Invoices · Receipts · Letterheads · Presentations · Reports · Wireframes

> **Companions:** [README.md](README.md) (template index) ·
> skill `skills/commercial-layout-templates/SKILL.md` (layout procedure)
> **Mirrored in** `FULL_CINEMA_MANANAGTSYSTEM/docs/toolbox/templates/visual_assets/`.

## 1. Universal business-document rules

- Grid: 8 pt base · margins 20 mm side / 15–20 mm top / 15 mm bottom (A4).
- Typography: body 10–12 pt · captions 8–9 pt · headings 18–24 pt; tabular figures.
- Colour: one accent from brand palette; body text ≥ 4.5:1 contrast.
- Legal footer on every page: sender/legal name, register data, page number.
- Export: PDF 1.4+/PDF-X, fonts embedded, sRGB (digital) or CMYK (print).

## 2. Invoice template (Rechnung, A4 portrait)

| Zone | Content | Height guide |
|---|---|---|
| Header | logo · sender line · document title "Invoice" | 20–25 mm |
| Meta block | invoice number · issue date · due date · customer ref | 15 mm |
| Recipient | customer address block (window-compatible margins) | 40 mm |
| Positions table | qty · description · unit price · VAT % · line total | flexible |
| Totals block | subtotal · VAT rows · grand total · optional discount | 25–30 mm |
| Payment + footer | bank details · terms · legal line · page x/y | 25 mm |

Rules: right-align amounts, left-align descriptions; every amount tabular figures;
VAT rows grouped by rate; one accent colour for the grand total row; long tables
repeat the header row on page breaks.

## 3. Receipt template (POS / thermal)

| Variant | Canvas | Notes |
|---|---|---|
| Thermal roll | 80 mm width · variable length | monospace-friendly · 8–9 pt |
| A5 receipt | 148 × 210 mm | print variant for counter use |

Zones (top→bottom): business name · address · date/time · item lines (qty ×
description … amount) · VAT summary · total line (large) · payment method ·
footer with return policy / receipt id / QR code block.

Rules: single column; totals line ≥ 1.5× body size; legal receipt lines kept
verbatim; no decorative fonts; thermal-safe (no light-grey text on white).

## 4. Letterhead (A4)

| Zone | First page | Following pages |
|---|---|---|
| Top band (25–35 mm) | logo + sender + contact row | logo small + page label |
| Body | letter content (DIN-style address window friendly) | continuation |
| Footer (15 mm) | legal line · bank details · page number | same |

Rules: sender line ≤ 2 lines; body text 11–12 pt, 1.4 line-height; signature
block reserved; no imagery behind body text; colour band uses brand accent only.

## 5. Presentation (16:9 slide deck)

| Property | Value |
|---|---|
| Canvas | 1920 × 1080 px (emitted at 1920×1080 or vector) |
| Grid | 12 columns · 64 px margins · 24 px gutter |
| Type | title 44–64 px · section 28–36 px · body 20–24 px · caption 14–16 px |
| Density | ≤ 6 bullets per slide · ≤ 6 words per bullet |

Slide archetypes: title slide · agenda · section divider · content (text+image) ·
data (chart + one takeaway) · quote · closing/CTA. One takeaway per slide;
imagery consistent in one style band.

## 6. Report (A4, multi-page)

| Element | Spec |
|---|---|
| Cover | title · subtitle · date/version · author/organisation |
| TOC | numbered · dot leaders · page numbers |
| Headings | H1 18–24 pt · H2 14–16 pt · H3 12–13 pt |
| Body | 11 pt · 1.4 line-height · measure 45–75 chars |
| Figures | caption below · source line · min. 300 DPI print |
| Footer | report short-title left · page x/y right |

Rules: consistency across chapters beats layout creativity; every chart has a
title, axis labels, units and source; callout boxes for key findings.

## 7. UI/UX wireframe

| Breakpoint | Canvas | Grid |
|---|---|---|
| Desktop | 1440 px | 12 columns · 80 px margin · 24 px gutter |
| Tablet | 768 px | 8 columns · 32 px margin · 16 px gutter |
| Mobile | 375 px | 4 columns · 16 px margin · 16 px gutter |

Elements: navigation bar · hero · content grid · CTA zones · footer; annotate
interactions with callouts; grayscale by default, one accent for interactive
elements; minimum touch target 44 × 44 px; spacing from the 8 pt scale.

## 8. Checklist (every business document)

- [ ] Zone structure matches the template (§2–§7).
- [ ] Margins/grid per §1; tabular figures on amounts.
- [ ] Legal footer lines present (invoice/receipt/letterhead).
- [ ] Contrast ≥ 4.5:1; accent colour used sparingly.
- [ ] Export valid: fonts embedded · page numbers · sRGB/CMYK declared.
- [ ] Tables/figures repeat headers and captions across page breaks.
