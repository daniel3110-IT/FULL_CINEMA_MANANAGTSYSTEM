# Requirement Rev. 26 — Location new-build, bar & lounge concept, PDF preview in admin

> **Status:** In implementation (Rev. 26, December 2026)
> **Source text:** Client request (direct order); interpretation points documented below.
> **Languages:** English (main body) + English summary at the end (convention 7).

---

## 1. Location: new-build between Frankfurt and Bad Homburg (commercial area)

CINEHAUS is a **new-build in the commercial area between Frankfurt am Main and Bad
Homburg** — deliberately NOT downtown, but with its **own customer parking
lot** (directly at the building, free of charge). Consequences for website/docs:

- **Configurable location note** (`Konfiguration.standort_info_text`, seed see
  migration), displayed in the **footer of every page** directly below the opening hours.
- **Note on booking confirmations:** the confirmation PDF gets a line with
  the location/parking note (guests park relaxed — no downtown parking hassle needed).
- Receipt/company data remains admin-maintainable (`firma_ort` default already lies in
  the geographically correct area between FFM and Bad Homburg).

## 2. PDF preview in the admin panel (invoice & confirmation)

Client request: "The PDF generation (invoice, confirmation) should be displayed as a
preview in the admin panel — how it will look later."

- New admin page **`admin_receipts`** (mgmt-only): list of all invoices with
  number, date, booking, status — per entry a button **"PDF preview"**.
- Delivery via separate viewer `kino/receipt_preview.php?id=…`:
  mgmt gate, path only from DB (`Rechnung.PdfPfad`, whitelist `receipts/*.pdf`),
  streaming with `Content-Type: application/pdf; inline` → browser-internal
  PDF display in a new tab.
- **Side benefit security:** the receipts live under `kino/receipts/` (gitignored);
  the viewer becomes the single display routine (Apache hardening optionally additionally).
- Linked in the admin **panel** and in the admin nav under "Sales & POS"
  ("Receipts / PDF preview").

## 3. Integrated bar: cocktails, non-alcoholic & finger food (research)

The existing assortment (snacks/drinks/food) remains unchanged and identical; the
integrated **bar** extends the offering by three clearly grouped categories plus
finger food — research basis: common German-speaking cinema/gastro bar standards
(classics instead of experiment menus, allergen labeling per LMIV).

### 3.1 Bar: cocktails (category `bar_cocktail`, new in the snack ENUM)
Mojito · Cosmopolitan · Margarita · Gin Tonic Classic · Aperol Spritz · Espresso
Martini · Piña Colada · Sex on the Beach · Blue Lagoon · Moscow Mule · Caipirinha ·
Whiskey Sour (usual price range €6.50–8.90; alcohol note in the description text).

### 3.2 Bar: non-alcoholic (category `bar_alkoholfrei`)
Virgin Mojito · Virgin Cosmopolitan · Non-alcoholic spritzer/sparkling wine · Alcohol-free
beer (0.0 %) · house lemonade · apple spritzer · cola/mixed-drink classics
(prices €3.50–5.90; year-round availability).

### 3.3 Finger food from the bar (category `fingerfood`)
Bruschetta mix · tramezzini mix · mini sliders (beef/vegan) · flammkuchen sticks ·
nachos with cheese dip · chicken nuggets · cheese croquettes · mini wraps
(chicken & chickpeas) · oven fries with dip · pretzel sticks with obazda ·
cheese croquettes · seasonal small plates (rotating selection; €4.90–7.90, allergens maintained).

**Technical:** `Snack.Kategorie` ENUM extended by the three values (idempotent
`ALTER TABLE … MODIFY`), `snack_kategorien()` delivers the labels — snacks page AND
snack admin update automatically (category-driven design since Rev. 8).
Seeds with fixed IDs from 9401 (idempotent per PRIMARY KEY).

## 4. Lounge packages & event complete packages

The bar offers are anchored at two places (booking-close):

1. **Lounge seating packages:** three specials (category `special`, target group set)
   describe packages that are bookable with **luxury lounge seats** or are
   **included as a complete package** at special events/premieres in the lounges:
   - *Lounge Signature* — lounge seat + selection of bar spritzers + finger food platter;
   - *Premiere Complete* — premiere event in the luxury lounge: seat, small
     plates of choice plus soft drinks/non-alcoholic alternative, full service;
   - *Fingerfood-&-Spritzer-Abend* — 2 finger food sets + 2 spritzers/cocktails of choice.
   The concrete booking uses the existing mechanics: lounge hall type (Rev. 20),
   special↔film link + screening date (Rev. 21). It was deliberately NOT
   invented any new booking mechanics (scope and data integrity).
2. **Visibility:** the specials/deals page shows the packages incl. target-group badge
   (Rev. 25 infrastructure); the combo builder accepts all active items, i.e.
   also the new bar/finger-food positions.

## 5. Process & acceptance criteria

Order according to the client order: (1) this requirement MD, (2) implementation,
(3) doc extension everywhere (README / current_state / docs index / AGENT).

1. `php -l` clean; migration `kino/sql/rev26_bar_lounge_standort.sql` idempotent
   (second run changes nothing, packages are not duplicated).
2. Location text visible in the footer of every page; confirmation PDF mentions the parking note.
3. `admin_receipts` lists invoices; preview opens the PDF inline (role mgmt only).
4. Snacks page shows the three new categories; the snack admin maintains them.
5. Three lounge package specials exist and are visible on the specials page.

---

## English Summary

**Rev. 26 covers the client's location/bar/lounge order:**

- **Location:** the venue is a new-build in a commercial park between Frankfurt am
  Main and Bad Homburg (not downtown) with its own free customer parking. A
  configurable location text appears in the global footer, and booking confirmation
  PDFs mention the parking convenience.
- **Admin PDF previews:** new management page `admin_receipts` lists all invoices;
  each entry opens an inline PDF preview via a management-gated viewer
  (`receipt_preview.php` with whitelist-checked path streaming) so admins can see
  exactly how generated invoices/confirmations look. Side benefit: receipt data
  behind `kino/receipts/` now has a single gated display routine.
- **Integrated bar:** the existing catalogue stays identical; three research-backed
  categories extend it — bar cocktails (12 classics), non-alcoholic bar drinks (7),
  and a finger-food menu (12 items with allergen notes). The snack schema enum and
  category labels were extended; public page and admin CRUD adapt automatically
  because everything is category-driven.
- **Lounge packages:** three seeded package specials tie the bar offering to luxury
  lounge seating and to special events/premieres in the lounges (complete packages),
  using the existing hall-type and special/event mechanics — no new booking engines
  were invented (scope and data integrity).