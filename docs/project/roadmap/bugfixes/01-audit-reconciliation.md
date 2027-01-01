# Audit Findings Checked Against the Current Code

Source: `output_test/soll_ist_gap_analysis/04_findings_matrix.md` and `output_test/phase2/DEFECT_REPORTS.md`.
The audit ran on 2027-01-01 until 18:49. Application files changed again at 19:32 and 19:33, so
several findings no longer describe the current code. No test run exists for the changed state.

## 1. Findings from the audit

| Audit ID | Subject | Current state | Cause or next step |
|---|---|---|---|
| F-01 | Username login fails for 14 accounts | Unverified | `login.php` accepts e-mail or `members.name`, and the seeders now store names such as `test1`. The running database may hold older rows. Compare `members.name` first. |
| F-01 | `eva.testadmin` rejected | Confirmed | The account has role `mgmt`. The customer tab accepts only role `kunde`. Document the staff tab or change the account. |
| F-02 | Archive logins fail | Partly explained | Staff and admin accounts are rejected on the customer tab. The three customer accounts `max.mitglied`, `lisa.langzeit`, `karl.kostenlos` are unexplained. |
| F-03 | `admin_craft` 404 and 405 | Confirmed | The route is a POST-only JSON endpoint, but `mgmt_nav_categories.php` lists it as a menu page. Build a page or remove the entry. |
| F-04 | `pos` 404 on port 8099 | Needs retest | The route is in the POS allowlist and the Apache vhost files changed after the audit. |
| F-05 | `display` 404 on port 8101 | Needs retest | Same as F-04. |
| F-06 | `logout` 404 on 8099 and 8100 | Needs retest | The route is in both allowlists. |
| F-07 | Invoice Ninja has no local admin | Open | Environment setup. Single sign-on worked in the audit. |
| F-08 | No advertising on the home page | Confirmed | `renderMarketingAds()` has no caller in `app/`. Only the footer footnote is wired. `seed_marketing.php` is not part of `seed_all.php`. |
| F-09 | Very large pages | Confirmed | `combo.php` loads every future screening without a date limit. |
| F-10 | `facility_map` looks empty | Confirmed | `mc_accordion.js` turns every titled card on every staff page into a collapsed element. Other pages that look empty, such as `admin_shifts`, should be checked for the same cause. Open main content by default. |
| F-11 | Menu covers the page | Confirmed | `mgmt_meganav.php` renders the active category with the `open` attribute on every page load. This is not a capture artefact. |
| F-12 | Console errors on error pages | Open | Low priority. |
| F-13 | Consent dialog covers content | Confirmed in screenshot | It also appears in the staff application, including the marketing category. |
| F-14 | `qa01` and `qa02` reach 99 of 100 pages | Likely expected | The audit lists both in `cinema_management`, a group mapped to `mgmt`. Use accounts with a single role for permission tests. |
| F-15 | Staff profile 404 on the public site | By design | Correct the documentation. |
| F-16 | Phase II mostly open | Confirmed | Carry the open slices into this roadmap. |
| F-17 | 400 without parameters | Confirmed for `seats` | Redirect to the programme with a short message. |
| F-18 | Non-members get 403 on `member` | Confirmed | `member.php` calls `requireCineClub()` first. Show the offer page instead. |
| F-19 | Maintenance form fails (CSRF) | Needs retest | `csrf_field()` now returns a hidden input and the form prints it unescaped. |
| F-20 | Logout leads to an unknown host | Needs retest | `logout.php` now maps the address to one the browser can reach. |
| F-21 | Thousands of inputs per page | Confirmed | `admin_employees.php` prints all 284 people with their forms. No paging. |
| F-22 | Services shown as offline | Confirmed | `admin_overview.php` derives the status from configuration flags, not from a check of the service. |

## 2. Additional findings from the code review

| ID | Severity | Finding | Evidence |
|---|---|---|---|
| N-01 | S2 | Website customers never place a seat hold. Holds are created only by the box office, group booking and cinema control. The unique key still prevents double booking, but a guest can lose the seat at the last step. | No call to `sitz_sperren()` in `seats.php` or `_seats_booking_post.php` |
| N-02 | S2 | The booking is committed before payment runs. A failed payment leaves the seats booked, and loyalty points are granted before payment. | `_seats_booking_post.php`, `receipt.php` |
| N-03 | S2 | At the box office the card is charged before the database transaction. If saving fails, no reversal is sent. | `pos_booking.php` |
| N-04 | S2 | One VAT rate (default 19 percent) is applied to the whole amount. Section 12 (2) no. 7b and no. 15 UStG provide 7 percent for many film screenings and for restaurant food without drinks. Decision needed: tax adviser. | `tax_calculator.php`, `pos_shop.php`, table `tax_rates` keyed by country only |
| N-05 | S3 | Box office sales are stored under the name, e-mail and member ID of the cashier. | `pos_booking.php` |
| N-06 | S3 | The website booking step has no age check or notice. Section 11 JuSchG sets age and time limits for film screenings. | `_seats_booking_post.php` |
| N-07 | S3 | The split schema lacks 22 tables of the main schema, and the main schema lacks `modules`. `admin_module_config.php` tries to create that table at runtime, which needs rights that `grants_cinehaus_app.sql` does not give the application user. | `app/sql/`, `database/schema/` |
| N-08 | S3 | German PDF documents contain the labels `status` and `amount`. | `receipt.php` |
| N-09 | S3 | The combo page, seat page, consent dialog and parts of the home page have fixed German text without an English version. | `combo.php`, `seats.php`, `consent.js`, `home.php` |
| N-10 | S3 | A signed-in kiosk session is refused the route `pos`, although the POS container allows it. | `kiosk_routen()` in `app_mode.php` |
| N-11 | S4 | The documentation describes a Rust control application. The repository contains no Rust source file, only `cinema_containercontrol_py`. | File inventory |
| N-12 | S4 | `docs/project/README.md` lists three roadmap files. The folder is empty. | Directory listing |
| N-13 | S2 | The table `pos_tse_log` is not in the main schema and is created at runtime. If the application user has no right to create tables, the error is swallowed and every simulated receipt gets sequence number 1. Check the running database. | `pos_tse_sim.php`, `grants_cinehaus_app.sql` |
| N-14 | S2 | No function starts a refund. The daily closing adds up transactions of type `storno`, but no code found in `app/` creates them. | `payments.php`, `pos_session.php`, `pos_booking.php` |
| N-15 | S3 | The marketing and facility seeders are described as repeatable, but a second run inserts campaigns, ads, tasks and equipment again. | `seed_marketing.php`, `seed_facility.php` |
| N-16 | S3 | The ad catalogue lists 25 company images, the folder holds 14, and none for Ampera Autohaus. | `ads_catalog.md`, `fake-companies/` |
| N-17 | S4 | The combo page says that booking needs an account, while the booking step accepts guests. | `combo.php`, `_seats_booking_post.php` |

## 3. Order of work

1. Retest F-04, F-05, F-06, F-19 and F-20 against the current code.
2. Fix N-01, N-02 and N-03 together, because they share the booking and payment sequence.
3. Obtain the tax decision for N-04 before changing receipts, exports or seed data.
4. Fix the navigation findings F-03, F-10 and F-11 as the first step of the redesign.
5. Add paging and date limits for F-09 and F-21.
