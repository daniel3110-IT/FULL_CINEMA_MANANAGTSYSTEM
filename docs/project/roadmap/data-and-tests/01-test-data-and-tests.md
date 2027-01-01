# Test Data and Tests

Based on the seeders in `dev_and_test/tes_seed/` as read on 2027-01-01. The running database was not
queried.

## 1. Problems in the current test data

| ID | Problem | Effect | Measure |
|---|---|---|---|
| TD-01 | `seed_all.php` does not call `seed_marketing.php`, `seed_facility.php` or `seed_rev85.php` | Empty marketing and maintenance pages | One command for all areas (OPS-038) |
| TD-02 | 7 of 8 media files named in `seed_marketing.php` do not exist | Ads without a picture | Use existing files from `app/media/marketing/ads/` |
| TD-03 | `seed_marketing.php` and `seed_facility.php` add rows again on each run | Growing duplicates | Fixed keys and update instead of insert |
| TD-04 | `seed_realistic_operations.php` creates only future screenings, but marks part of their bookings as collected | Impossible data, and no past revenue from these bookings | Past screenings with collected bookings, future ones with open bookings |
| TD-05 | Invoices in the same seeder carry the future screening date | Invoice dates in the future | Invoice date is the booking or payment date |
| TD-06 | All seeded invoices use 19 percent VAT | Wrong examples if other rates apply | Change after the tax decision |
| TD-07 | `02_app_accounts.md` lists user names such as `standard.mitglied` and `mitglied2007`; the seeder now stores real names and other e-mail addresses | Documented sign-in by user name fails | Update the document or store the user name separately |
| TD-08 | `seed_personal.php` is described in `seed_all.php` as creating staff and an administrator, which it no longer does | Misleading comment | Correct the comment |
| TD-09 | The documented number range 50000 to 79999 for synthetic data includes the staff range 50001 to 50025 | Possible conflict | Separate ranges, checked by a test |
| TD-10 | No seeder for time entries was found | Empty time tracking page | Create 8 weeks of entries with breaks and errors |
| TD-11 | Comments name `database/seeds/dev_test/sql/` and `app/sql/` as alternatives with different content | Different results by route | One route, one result |

## 2. Target data set

| Area | Content |
|---|---|
| Period | 12 months back, 4 weeks ahead, based on one fixed date |
| Films | 60 current and past films with complete data in both languages |
| Screenings | Realistic times per hall, more on weekends, no overlaps |
| Bookings | Different channels, group sizes, cancellations, refunds and failed payments |
| Till | Daily sessions per terminal with small differences |
| Members | All levels, ended and paused memberships, minors, access needs |
| Staff | One account per role with only that role, plus a full team with shifts and leave |
| Food | Menu with allergens, recipes, stock with low and critical items |
| Shop | Variants, sold-out items, open and collected orders |
| Facility | Tasks in every state, including overdue ones, and devices with inspections |
| Marketing | Running, ended and planned campaigns with existing pictures |
| Errors | Failed transfers, expired keys, offline devices |

Rules: fictional people only, addresses at `example.org`, no real payment data, and no run in
production (OPS-041).

## 3. Number ranges

Each seeder owns one range per table. The ranges are written in one file, and a test checks that they
do not overlap. Cleaning deletes only the own range.

## 4. Checks after seeding

1. Each table has at least the expected number of rows.
2. No booking points to a missing screening, member or seat.
3. No seat is sold twice for one screening.
4. The total of each booking equals its lines.
5. The points balance equals the sum of its entries.
6. No future screening has collected bookings.
7. Every named media file exists.
8. Every documented account can sign in the documented way.
9. A second run changes no row count.

## 5. Tests by level

| Level | Content | Runs |
|---|---|---|
| Static | Syntax, style, secrets, column names | Every change |
| Calculation | Price, tax, points, overlaps, working time | Every change |
| Database | Booking, payment, refund with a test database | Every change |
| Permission | Every page with every role | Daily and before release |
| Browser | Booking, till, refund, schedule, shift, repair | Before release |
| Accessibility | 20 pages automatically, 10 by hand | Before release, by hand every quarter |
| Pictures | 30 pages in 3 sizes | Before release |
| Load | 200 people booking at once | Before large changes |

## 6. Test cases that must exist first

| No. | Case | Expected |
|---|---|---|
| 1 | Two browsers choose the same seat | One holds it, the other sees it as held |
| 2 | Payment fails | Seats are free again, no points |
| 3 | Same form sent twice | One booking |
| 4 | Ticket bought 10 days earlier is scanned | Valid |
| 5 | Ticket is scanned twice | Second scan refused with time of the first |
| 6 | Card charged, saving fails | Reversal sent and logged |
| 7 | Screening after midnight overlaps | Refused |
| 8 | Screening is edited into an overlap | Refused |
| 9 | Guest asks a question that staff asked before | No internal text |
| 10 | Simulator is off and a command is sent | Clear message, no success |
| 11 | Auditor sends a change | Refused |
| 12 | More than 150 bookings are exported | All are included |

## 7. Retest after the changes of 2027-01-01, 19:32

Run the audit steps for F-04, F-05, F-06, F-19 and F-20 again. Store the result with date, container
and account in `output_test/`. Until then these findings count as open.
