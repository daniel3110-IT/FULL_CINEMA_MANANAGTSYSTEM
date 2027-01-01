# Core Workflows

Target flows for daily work. Feature IDs point to `../features/`. "Today" describes the code as read
on 2027-01-01. No flow here has been measured with users yet.

## 1. Guest books a ticket

| Step | Target | Features |
|---|---|---|
| 1 | Choose day, film and time on one page | WEB-017, WEB-018 |
| 2 | See age rating and end time | TIX-011, TIX-013 |
| 3 | Choose seats; each seat is held for 5 minutes | TIX-001 to TIX-005 |
| 4 | Choose tariffs, snacks, voucher or code | TIX-015, TIX-017, TIX-018 |
| 5 | Check all lines and the total | TIX-014, ACC-028 |
| 6 | Pay, or reserve for the box office | TIX-006, TIX-010 |
| 7 | Receive number, QR code and e-mail | TIX-033, TIX-034 |

Today: no hold on the website, the booking is saved before payment, and the guest never sees a
scannable code.

States: `held` -> `pending` -> `paid` or `reserved` -> `admitted`. Side paths: `expired`,
`cancelled`, `refunded`. Each change is allowed only from the state before it.

## 2. Box office sale

| Step | Target | Features |
|---|---|---|
| 1 | The next screenings are already open | POS-030 |
| 2 | Enter the number of people; seats are suggested | POS-029, TIX-021 |
| 3 | Age notice, if needed | POS-032 |
| 4 | Add snacks in the same cart | POS-020, POS-021 |
| 5 | Pay in cash or by card | POS-027, POS-038 |
| 6 | Receipt and ticket | POS-006, POS-036 |

Rule: the sale is stored as pending before the card is charged. A failed save triggers a reversal
(POS-001). Goal: two adult tickets need at most four touches before payment.

## 3. Refund

1. Staff open the booking by number, name or QR code (TIX-059).
2. Staff choose seats and reason; the system shows the amount (TIX-040, TIX-042).
3. Amounts above a limit need a second person (IAM-019).
4. The refund goes to the original payment method (INT-016).
5. Seats are freed, points and vouchers are corrected (MEM-038, SHP-046).
6. The guest receives a confirmation, and accounting sees the entry (FIN-031).

Today: no function starts a refund.

## 4. Cancelled or delayed screening

1. The manager chooses the screening, then cancel or delay, and gives a reason (PRG-033, CTL-022).
2. The system lists affected guests and the expected amount before confirmation.
3. Website and displays change at once (SIG-022, SIG-023).
4. Guests are informed and can choose refund, voucher or another date (TIX-043, TIX-044).
5. Failed refunds or messages stay on a list until someone handles them.

Today: the delay function writes to a column that the table `screenings` does not have in the main
schema, and the compensation button only writes a log entry.

## 5. Admission

1. Cleaning staff mark the hall as ready (CTL-050).
2. The door display changes to open (CTL-051).
3. Staff scan each ticket: valid, already used, wrong screening or cancelled (TIX-046, TIX-047).
4. The hall tile counts admitted guests (TIX-050, CTL-004).

Today: scanning needs the text of the code to be pasted, and codes are refused 24 hours after booking.

## 6. Weekly programme

1. Copy last week or create a proposal (PRG-028, PRG-029).
2. Adjust in the grid; conflicts appear at once (PRG-017 to PRG-022).
3. Check licence, key and film package (PRG-051, PRG-056, CTL-031).
4. Compare the draft with the published plan (PRG-026).
5. Publish once; website, displays and staff plan follow (PRG-025).

Today: every change is live at once. Creating a screening checks for overlaps, but editing one only
compares the exact start time.

## 7. Shift planning

1. Open the week with availability and leave already shown (STF-014, STF-019, STF-048).
2. Fill shifts from templates (STF-017).
3. The plan warns about double shifts, rest time and missing qualifications (STF-011, STF-020, STF-021).
4. Publish; staff are informed (STF-027).
5. Staff clock in and out; the manager checks differences (STF-032, STF-038).

## 8. Fault and repair

1. Staff report a fault from the hall tile or by QR code (CTL-049, FAC-009).
2. The facility manager sets priority, person and date (FAC-003).
3. If a hall is affected, screenings are listed (FAC-013).
4. The technician completes the task with a result and photo (FAC-004, FAC-008).
5. Repeated tasks create their next date (FAC-005).

Today: tasks can be created but not changed or completed.

## 9. Daily closing

1. Each cashier counts without seeing the expected amount (POS-012).
2. Differences above the limit need a reason (POS-013).
3. The closing gets a number and is locked (FIN-025, FIN-026).
4. The manager sees all sales channels on one page (FIN-027).
5. A nightly check compares bookings, payments and receipts (FIN-059).

## 10. Staff member joins or leaves

1. The directory account is created with department and role (STF-008, IAM-033).
2. Access to the needed systems follows from the role (IAM-035).
3. On the last day all accounts are blocked and equipment is returned (STF-009, STF-056).

## 11. Acceptance of a workflow

- One person who did not build it completes it without help.
- It works by keyboard and on a 1366 x 768 screen.
- The test covers the failure paths, not only success.
- Every change appears in the log with person and time.
