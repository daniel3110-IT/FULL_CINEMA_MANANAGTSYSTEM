# Code Improvements

Measures that change how the code works inside. File length is no criterion. Each item needs its own
small change with a test.

## 1. Booking and payment

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-01 | One booking service for website, till and kiosk | `_seats_booking_post.php` and `pos_booking.php` repeat seat, price and save logic | Both channels call the same function |
| CI-02 | Fixed list of booking states with allowed changes | Status is free text written in several places | A forbidden change is refused in a test |
| CI-03 | Store pending, charge, then confirm | Website saves before payment; till charges before saving | Simulated failure at each step leaves no wrong booking |
| CI-04 | One price calculation with a list of lines | Discounts are applied one after another in the controller | Ten documented examples give the same result in all channels |
| CI-05 | Amounts in cents inside the calculation | Prices are calculated as floating point numbers | Sum of lines always equals the total |
| CI-06 | Redeem points inside the booking transaction | Points are deducted after saving, and the result is ignored | Two bookings at once cannot use the same points |

## 2. Database

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-07 | One schema source | `app/sql/cinehausdb.sql` has 24 table names that `database/schema` lacks, two of them matched from comments; the other way round `modules` is missing | Comparison shows no difference |
| CI-08 | Column check for all queries | `screenings.start_time` and `time_entries.start_time` are used but not defined in the main schema | Test fails on an unknown column |
| CI-09 | No table creation at runtime | `pos_tse_log` and `modules` are created by pages; the application user may not do this | Search finds no `CREATE TABLE` in `app/*.php` |
| CI-10 | Film length as a number | Three places read the text in different ways and use 100 or 0 minutes when they fail | Column is an integer, and old values are converted |
| CI-11 | Numbered migrations | Changes are appended to one large file | A new and an updated database are equal |

## 3. Errors and status

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-12 | Log every caught error | Many `catch` blocks return an empty list, so a broken page looks like a page without data | A forced error appears in the log |
| CI-13 | Tell apart empty, failed and switched off | Hall tiles show standby when the query fails | Three different messages |
| CI-14 | No success without effect | `hw_send()` and `chaos_inject()` report success when the simulator is off; evacuation, compensation and announcement only write a log entry | The answer says that nothing was sent |
| CI-15 | Service status by check | `admin_overview.php` derives Online from settings | Stopping a service changes the status |
| CI-16 | No database text for users | Some pages print the exception text | Forced error shows a number only |

## 4. Pages and speed

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-17 | Date limit and pages for long lists | Combo, programme and staff pages load everything | Fewer than 300 links or 200 fields per page |
| CI-18 | Cards open by default | `mc_accordion.js` collapses every titled card on staff pages | Main content is visible at once |
| CI-19 | One function for overlap checks | `hall_check_conflicts()` has no caller; the schedule page has its own check, and editing uses a weaker one | Create, edit and swap use the same function |
| CI-20 | Remove unused functions or connect them | `renderMarketingAds()` and `marketing_validate_promo_code()` have no caller | Each is used or deleted |
| CI-21 | Show inline scripts as files | Needed for strict script rules | No inline script in the layout |

## 5. Security and privacy

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-22 | Role in the search cache key | `rag.php` stores results by question, language and number only. A staff answer can reach a guest within 5 minutes | Same question by guest and staff gives separate entries |
| CI-23 | Limit for display pairing | `pair_init` is public, writes a row each time and has no limit | The eleventh request in a minute is refused |
| CI-24 | Ticket validity tied to the screening | The code is refused 24 hours after booking | A ticket bought 10 days earlier is valid on the day |
| CI-25 | One token per API client | One token serves all clients | Blocking one client leaves the others working |
| CI-26 | Shorter sessions at shared devices | Four hours everywhere | Till locks after the set time |

## 6. Style and language

| ID | Measure | Reason | Check |
|---|---|---|---|
| CI-27 | Replace `--ch-legacy-*` colours | `tokens.css` holds 66 colours named after their value | No page uses a legacy colour |
| CI-28 | Inline styles to classes | 70 view files contain them | Count falls to zero except for values from the database |
| CI-29 | English names step by step | German and English names are mixed | New code is English; old names change only with the file |
| CI-30 | Remove the 350-line check | `code_audit.py` and several tests still enforce it | See section 7 |

## 7. Places that enforce the old line limit

| File | Change |
|---|---|
| `AGENTS.md` section 2d, 2i and the checklist | Limit applies to Markdown only |
| `AGENT.md` section 13 | Same |
| `dev_and_test/tools_dev/code_audit.py` | Remove the check near lines 73 and 136 |
| `dev_and_test/tests/test_rev71_rbac_static.py`, `test_rev71_seed_static.py` | Remove the length assertion |
| `dev_and_test/tests/test_rev84_bar.py`, `test_rev84_brand.py`, `test_rev84_gastronomy.py`, `test_rev84_payroll.py` | Remove the length assertion |
| `test_ai_toolbox_gui_tools_static.py`, `test_media_studio_static.py` | Check and remove if present |

Code comments that mention the limit may stay until the file is changed for another reason.
`docs/templates/` keeps its text, because that folder must not be changed.

## 8. Order

1. CI-08, CI-12 and CI-30, because they make later errors visible.
2. CI-22, CI-23 and CI-24.
3. CI-01 to CI-06 as one project.
4. CI-07, CI-09, CI-10 and CI-11.
5. CI-17 to CI-21 together with the redesign.
6. The rest when a file is changed anyway.
