# Additional Findings from the Full Code Review

Continues `01-audit-reconciliation.md`. "Confirmed" means read in the code of 2027-01-01. Nothing
here was reproduced in the running system. S2 is serious, S3 is moderate.

| ID | Severity | Finding | Evidence | Fix |
|---|---|---|---|---|
| N-18 | S2 | The picture that looks like a QR code is a pattern made from a hash and cannot be scanned. The signed ticket data is shown only on the staff scan page, never to the guest. | `qr_svg_erzeugen()`, search for `qr_hash` | TIX-033, TIX-034 |
| N-19 | S2 | Ticket data is refused 24 hours after booking, so a ticket bought earlier is invalid at admission. | `qr_payload_pruefen()` | CI-24 |
| N-20 | S2 | Cinema control reads and changes `screenings.start_time`. The main schema has `date` and `screening_time` instead. The read error is swallowed, so halls show standby. The staff self-service reads `time_entries.start_time`, which is `started_at` in the schema. Check the running database. | `cinema_control_lib.php`, `cinema_control_api.php`, `employee_self_service.php` | CI-08 |
| N-21 | S3 | Cinema control counts the status `gescannt`. The scan page sets `abgeholt`, and the column does not allow `gescannt`. The count of admitted guests stays at zero. | `cinema_control_lib.php`, `admin_scan.php`, table `reservations` | CTL-004 |
| N-22 | S2 | Search results of the assistant are stored without the role. If staff ask a question first, a guest asking the same question within 5 minutes can receive internal text. | `rag_kontext_mit_quellen()` | CI-22 |
| N-23 | S2 | Creating a screening checks for overlaps. Editing compares only the exact start time, and swapping two films of different length is not checked. Overlaps after midnight are never found. | `admin_schedule.php` | CI-19 |
| N-24 | S3 | Points are deducted after the booking is saved, and the result is ignored. Two bookings at once can use the same points. | `_seats_booking_post.php`, `punkte_abzug()` | CI-06 |
| N-25 | S2 | With the simulator off, hardware commands report success. Evacuation, compensation and announcement only write a log entry and report success. | `hw_send()`, `cinema_control_api.php` | CI-14 |
| N-26 | S3 | Anyone can create display records without limit through the public pairing address. | `api_public_display.php` | CI-23 |
| N-27 | S2 | Booking exports, including the DATEV file, contain at most the latest 150 entries without a notice. | `admin_accounting.php`, `accounting_alle_buchungen()` | FIN-016 |
| N-28 | S3 | Clocking out is refused when a break is missing, so the recorded time keeps running. | `time_tracking_clock_out()` | STF-034 |
| N-29 | S3 | Maintenance tasks can be created but not changed or completed. | `admin_maintenance.php` | FAC-003, FAC-004 |
| N-30 | S3 | Promo codes can be created, but no checkout accepts them. | `marketing_validate_promo_code()` has no caller | MKT-022 |
| N-31 | S3 | A seat blocked by cinema control is free again after 5 minutes. | `cinema_control_api.php`, `seats_lock.php` | CTL-025 |

## Order of work

1. N-22 first: small change, possible disclosure of internal text.
2. N-19, N-20 and N-25: admission and hall control give wrong results.
3. N-18 together with the ticket page.
4. N-23 and N-27.
5. The remaining findings with their feature.
