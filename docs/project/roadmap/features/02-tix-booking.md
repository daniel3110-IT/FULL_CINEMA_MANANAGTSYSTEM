# TIX: Seat Selection, Booking, Tickets, Refunds

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| TIX-001 | Seat hold on selection | Choosing a seat on the website holds it for 5 minutes. A second browser shows it as held within 5 seconds. | `seat_locks` | P1 | partial |
| TIX-002 | Hold for guests | Holds work without an account and belong to the session. | TIX-001 | P1 | new |
| TIX-003 | Hold countdown | The remaining time is visible and announced to screen readers at 2 and 1 minutes. | TIX-001 | P1 | new |
| TIX-004 | Hold extension | The guest can extend the hold once by 5 minutes before it ends. | TIX-001 | P2 | new |
| TIX-005 | Hold release | Deselecting a seat frees it at once. Expired holds disappear without a page reload. | TIX-001 | P1 | new |
| TIX-006 | Payment before confirmation | A booking stays pending until payment succeeds. A failed payment frees the seats and grants no points. | `payments` | P1 | new |
| TIX-007 | Payment retry | After a failed payment the guest can try again with the same seats while the hold runs. | TIX-006 | P1 | new |
| TIX-008 | Double submit protection | Sending the form twice creates one booking and one payment. | `api_idempotency` | P1 | new? |
| TIX-009 | Pending booking cleanup | Pending bookings older than 15 minutes are closed and logged. | TIX-006 | P1 | new |
| TIX-010 | Pay at the box office | Unpaid reservations are marked as such and expire 30 minutes before the start. | `reservations` | P1 | partial |
| TIX-011 | Age notice | The page shows the age rating and the rule for accompanied children before seat selection. | `films.age_rating` | P1 | new |
| TIX-012 | Age confirmation | The guest confirms age or company; the confirmation is stored with the booking. | TIX-011 | P1 | new |
| TIX-013 | End time | Every screening shows its end time, which the youth protection limits depend on. | `films.duration` | P1 | new? |
| TIX-014 | Price breakdown | Before payment the guest sees seat price, tariff, surcharge, discounts and VAT as separate lines. | `seats` | P1 | partial |
| TIX-015 | Tariff per seat | Each seat can have its own tariff; the server calculates the price. | `pos_tariff.php` | P1 | exists |
| TIX-016 | Proof notice | Reduced tariffs state which proof is needed at admission. | TIX-015 | P2 | new? |
| TIX-017 | Voucher in every checkout | The voucher field is available in normal and combo booking. | `vouchers` | P2 | partial |
| TIX-018 | Promo code in checkout | A valid code reduces the total; an expired or used code gives a clear message. | `promo_codes` | P2 | partial |
| TIX-019 | Points in every checkout | Members can redeem points in normal booking as well as combo booking. | `loyalty_points` | P2 | partial |
| TIX-020 | Discount order | Discounts apply in one documented order. A test covers ten combinations. | `pricing_rules` | P1 | partial |
| TIX-021 | Best seats | The guest enters a number of people and gets adjacent seats suggested. | `seats` | P2 | new |
| TIX-022 | Single gap warning | The page warns when the choice leaves one empty seat between two bookings. | TIX-021 | P3 | new |
| TIX-023 | Couple seats | Choosing one half selects both halves and shows one combined price. | `seats.pair_group` | P2 | partial |
| TIX-024 | Wheelchair spaces | Wheelchair spaces and a companion seat can be booked online. | `seats.seat_type` | P1 | new? |
| TIX-025 | Seat map on phones | The map can be enlarged, and seats are at least 24 by 24 CSS pixels in the enlarged view. | `seats` | P1 | new? |
| TIX-026 | Keyboard seat map | Arrow keys move between seats, the space bar selects, and the focus is visible. | `seats.js` | P1 | new? |
| TIX-027 | Seat list | A list offers the same selection as the map. | `seats` | P2 | new |
| TIX-028 | Seat states without colour | Free, chosen, held and sold seats differ by symbol as well as colour. | `seating_legend.php` | P1 | partial |
| TIX-029 | View from the seat | Each seat zone shows a picture of the view to the screen. | `halls` | P3 | new |
| TIX-030 | Favourite seat | A member's saved seat is offered first when it is free. | `seat_preferences` | P2 | partial |
| TIX-031 | Guest booking | Booking works with name and e-mail only. | `seats` | P1 | exists |
| TIX-032 | Guest finds booking | Booking number and e-mail open the booking without an account. | `reservations` | P1 | new |
| TIX-033 | Confirmation page | A separate page shows QR code, number, film, hall, seats, time and address. | `qr_ticket.php` | P1 | partial |
| TIX-034 | Ticket by e-mail | The confirmation e-mail contains the QR code as picture and PDF. | `mail_outbox` | P1 | partial |
| TIX-035 | Calendar file | The guest can save the screening as a calendar entry. | TIX-033 | P3 | new |
| TIX-036 | Wallet pass | The ticket can be stored in a phone wallet. Needs provider accounts. | TIX-033 | P4 | new |
| TIX-037 | QR code per seat | Each seat has its own code so that a group can enter separately. | `qr_ticket.php` | P2 | new |
| TIX-038 | Customer cancellation | Customers cancel a reservation up to 30 minutes before the start. | `account` | P1 | exists |
| TIX-039 | Refund after cancellation | A paid booking is refunded to the same payment method, and the status is visible. | `payments` | P1 | new |
| TIX-040 | Partial cancellation | Single seats of a booking can be cancelled and refunded. | TIX-039 | P2 | new |
| TIX-041 | Rebooking | A booking moves to another screening; the price difference is paid or refunded. | TIX-039 | P2 | new |
| TIX-042 | Staff refund page | Staff refund with reason and permission. Amount, person and time are logged. | `admin_reservations` | P1 | new |
| TIX-043 | Cancelled screening | Cancelling a screening informs all guests, starts all refunds and lists failures. | `screenings` | P1 | new |
| TIX-044 | Change notice | Guests are informed when time or hall changes and can cancel free of charge. | `mail_outbox` | P1 | new |
| TIX-045 | Seat change by staff | Staff move a booking to other free seats; the old seats become free. | `admin_reservations` | P2 | new? |
| TIX-046 | Ticket scan | Staff check a QR code and see a clear valid or invalid result. | `admin_scan` | P1 | exists |
| TIX-047 | One admission per ticket | A second scan is refused and shows the time of the first scan. | TIX-046 | P1 | partial |
| TIX-048 | Camera scan | The scan page uses the phone camera and reads a code within 2 seconds. | TIX-046 | P2 | new? |
| TIX-049 | Offline scan list | A device can check tickets of the next 3 hours without a network and syncs later. | TIX-047 | P3 | new |
| TIX-050 | Admission counter | Each screening shows sold and admitted guests live. | TIX-047 | P2 | partial |
| TIX-051 | Group booking | A member creates a group, shares a code and splits the cost. | `group_bookings` | P2 | exists |
| TIX-052 | Group deadline | Unpaid shares expire at a set time, and the organiser is informed. | TIX-051 | P2 | new |
| TIX-053 | Group booking administration | Staff see, change and cancel group bookings. | TIX-051 | P1 | new |
| TIX-054 | School booking | A school books a screening on invoice, with free seats for teachers. | `organizations` | P3 | new |
| TIX-055 | Waiting list | Guests of a sold-out screening are informed when seats become free. | `screenings` | P3 | new |
| TIX-056 | House seats | Staff block seats with reason and end time. | `seats` | P2 | new? |
| TIX-057 | Sales window | Online sale opens and closes at set times per screening. | `screenings` | P2 | new |
| TIX-058 | Seats per booking | The limit of 10 seats can be changed in the settings. | `configurations` | P3 | partial |
| TIX-059 | Booking search | Staff find a booking by number, name, e-mail or date in one field. | `admin_reservations` | P1 | partial |
| TIX-060 | Booking history | Every change to a booking shows who made it and when. | `audit_log` | P2 | partial |
