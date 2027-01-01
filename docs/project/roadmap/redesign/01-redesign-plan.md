# Redesign Plan

Based on audit screenshots, `tokens.css` and the navigation code of 2027-01-01. Only a small number
of screenshots was viewed, so each page needs a check before its redesign starts.

## 1. What is wrong today

| ID | Observation | Evidence |
|---|---|---|
| UX-01 | On a 1920 pixel screen public content is about 825 pixels wide, with large empty sides | Screenshots of combo and gallery |
| UX-02 | Screening buttons break words into single letters | Screenshot of the combo page |
| UX-03 | The consent dialog covers the lower fifth of the page, also for staff | Screenshots |
| UX-04 | The staff menu is open on every page load and covers content | `mgmt_meganav.php` |
| UX-05 | Main content on staff pages is collapsed | `mc_accordion.js` |
| UX-06 | Staff pages show too much at once, for example 3,506 fields on one page | Interaction audit |
| UX-07 | The system area has more than 25 menu entries | `mgmt_nav_categories.php` |
| UX-08 | The visitor map shows over 30 controls and staff-only boxes | Screenshot of the gallery |
| UX-09 | The pairing page of displays has no brand design | Screenshot of the display |
| UX-10 | Gold and the red to orange gradient both mark the active element | Screenshot of the gallery |
| UX-11 | Two gradients and two sets of dark surfaces are in use | `tokens.css`, `ch-theme.css` |

## 2. Principles

1. One main task per page, visible without opening anything.
2. The most frequent action needs at most three clicks from the start page.
3. Lists first, details on their own page, forms only when asked for.
4. The same element looks and behaves the same everywhere.
5. Empty, loading, failed and switched off are four different states with a next step.
6. The brand colours stay. Only their use becomes stricter.

## 3. Colours and type

The code has two colour sets. `tokens.css` follows ADR-Rev84-01. `ch-theme.css` adds another gradient
(`#e11d48` to `#f97316`) and other surfaces; the till and hall control use it, and
`docs/design/corporate-design-system.md` describes it. Proposal: keep only `tokens.css` and correct the
document. Decision needed before step 1.

| Use | Token | Rule |
|---|---|---|
| Main action | `--ch-gradient-brand` | One per view, dark text |
| Active and selected | `--ch-color-accent` | Menu, tabs, seats |
| Success, error, notice | `--ch-color-success`, `-error`, `-info` | Always with symbol and text |
| Background, card, raised | `--ch-color-bg`, `-surface`, `-surface-2` | No other dark tones |

Calculated contrast:

| Text on colour | Ratio | Result for normal text (4.5 to 1) |
|---|---|---|
| Dark `#090a0f` on `#ff2a5f` | 5.41 | passes |
| Dark `#090a0f` on `#ff8c00` | 8.48 | passes |
| White on `#ff2a5f` | 3.65 | fails |
| White on `#ff8c00` | 2.33 | fails |
| White on `#e11d48` | 4.70 | passes |
| White on `#f97316` | 2.80 | fails, although the design document states AA |
| Gold `#d4af37` on `#090a0f` | 9.40 | passes |

Headings in the staff area use the normal font; the display font stays on public pages. Body text is
at least 16 pixels, tables at least 14.

## 4. Layout

| Width | Public pages | Staff pages |
|---|---|---|
| up to 600 | One column, fixed ticket button | One column, menu as drawer |
| 601 to 1024 | Two columns | Narrow side menu with symbols |
| over 1024 | Content up to 1280 | Side menu 240, content fills the rest |

Reading text stays under 75 characters per line. Tables may scroll sideways inside their own area.

## 5. New staff menu

A fixed side menu replaces the large drop-down menu. People see only entries they may open. The search
with Ctrl and K stays.

| Area | Entries |
|---|---|
| Today | Overview, my tasks, my shifts, notices |
| Programme | Schedule, films, series and archive, halls |
| Sales | Bookings, till, ticket scan, vouchers, prices |
| Guests | Members, loyalty, requests, reviews |
| Food and shop | Orders, tables, menu, stock, fan shop |
| Marketing | Campaigns, ads, codes, news, displays, media |
| Team | Staff, shift plan, time, leave |
| Building | Hall control, tasks, devices, map, parking |
| Finance | Daily closing, bookings, invoices, reports |
| System | Access, connections, devices, settings, log |

Rules: at most 6 entries per area. Connections such as Dolibarr, Nextcloud and mail share one page with
tabs. `admin_craft` leaves the menu until it has a page. Old addresses keep working.

## 6. Page types

| Type | Structure | Examples |
|---|---|---|
| Overview | Up to 4 numbers, then tasks, then links | Start page, marketing |
| List | Title, main action, search, filters, table, pages | Films, staff, bookings |
| Detail | Header with state and actions, tabs | Staff member, film, device |
| Form | One column, groups, fixed save bar | Film, campaign |
| Board | Tiles or timeline with live state | Halls, schedule, kitchen |
| Workstation | Full screen, large buttons, no menu | Till, scan, kiosk |
| Settings | List on the left, form on the right, change history | System |

## 7. Pages in order

| Step | Pages | Done when |
|---|---|---|
| 1 | Base: colours, buttons, forms, tables, states, sample page | All parts are on one sample page and pass the contrast check |
| 2 | Staff frame: side menu, open cards, smaller consent dialog | UX-03, UX-04, UX-05 and UX-07 no longer occur |
| 3 | Booking: programme, seats, payment, ticket, combo | Workflow 1 passes with 5 test people |
| 4 | Till, scan, kiosk | Workflow 2 passes, buttons at least 44 pixels |
| 5 | Staff, shifts, time, leave | Each page under 200 fields |
| 6 | Schedule, films, halls | Workflow 6 passes |
| 7 | Hall control, facility, map | Workflows 4, 5 and 8 pass |
| 8 | Member area and account | Non-members see the offer |
| 9 | Finance and reports | Each chart has a table |
| 10 | Marketing and displays | Ads and codes work end to end |
| 11 | System and connections | Real service states |
| 12 | Home, news, gallery, information pages | Loading goals are met |

## 8. Work on one page

1. Name the user, the main task and what is removed.
2. Draw the page for phone and desktop in `docs/design/mockups/`.
3. Show it to one person who does the task.
4. Build it with existing parts.
5. Check keyboard, 320 pixels, 200 percent text, both languages and all four states.
6. Compare screenshots before and after.
7. Remove old styles that are no longer used.

## 9. Goals

| Measure | Today | Goal |
|---|---|---|
| Fields on the staff list | 3,506 | under 200 |
| Links on the combo page | 16,250 | under 300 |
| Links on the programme page | 1,831 | under 300 |
| Main content loaded (75 percent of visits) | not measured | within 2.5 s |
| Reaction to input (75 percent of visits) | not measured | within 200 ms |
| Layout shift | not measured | at most 0.1 |
| Menu entries per area | over 25 in System | at most 6 |
