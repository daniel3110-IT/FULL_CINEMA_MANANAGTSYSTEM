# POS: Box Office, Kiosk, Cash Handling, Receipts

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point. Legal and tax points need confirmation by a tax adviser.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| POS-001 | Automatic reversal | If a sale cannot be saved after the card was charged, the charge is reversed and logged. | `pos_booking.php` | P1 | new |
| POS-002 | Walk-in customer | Sales without customer data are stored as walk-in. The cashier is stored in a separate field. | `reservations` | P1 | new |
| POS-003 | Void a sale | The cashier voids a sale of the open session with a reason. The daily closing shows it. | `pos_transactions` | P1 | new |
| POS-004 | Refund an earlier sale | A supervisor refunds a closed sale; the original stays unchanged. | POS-003 | P1 | new |
| POS-005 | VAT per line | Each line carries its own VAT rate, and the receipt shows totals per rate. | `tax_calculator.php` | P1 | new |
| POS-006 | Receipt contents | The receipt contains all items of section 6 KassenSichV, including start, end and signature counter. | `pos_receipt_pdf.php` | P1 | partial |
| POS-007 | Certified security module | The simulator can be replaced by a certified module through one interface. | `pos_tse_sim.php` | P1 | new |
| POS-008 | Security module outage | An outage is shown, logged and marked on receipts. The procedure needs approval. | POS-007 | P1 | new |
| POS-009 | DSFinV-K export | The cash data of a period can be exported and passes a format check. | `pos_transactions` | P1 | new |
| POS-010 | Open the drawer | A session starts with a counted opening balance. | `pos_sessions` | P1 | exists |
| POS-011 | Opening balance required | No sale is possible without an opened session. Today a session opens itself with zero. | POS-010 | P1 | partial |
| POS-012 | Blind count | At closing the cashier enters the counted cash before the expected amount is shown. | POS-010 | P2 | new? |
| POS-013 | Difference reason | A cash difference above a set limit needs a reason and a second person. | POS-012 | P2 | new |
| POS-014 | Interim report | Staff print the current totals without closing the session. | POS-010 | P2 | new? |
| POS-015 | Daily closing | The closing shows cash, card, voids, expected and counted amounts. | `admin_accounting` | P1 | exists |
| POS-016 | Cash in and out | Deposits and withdrawals are recorded with reason and person. | POS-010 | P1 | new? |
| POS-017 | Bank deposit | Cash taken to the bank is recorded and matched with the statement. | POS-016 | P3 | new |
| POS-018 | Cashier change | Cashiers switch by PIN without ending the terminal session. | `pos_sessions` | P2 | new |
| POS-019 | Drawer per terminal | Each terminal has its own cash session and report. | `devices` | P2 | new |
| POS-020 | Tickets and snacks together | One sale contains tickets and snacks. | `pos_booking.php` | P1 | exists |
| POS-021 | One cart for all stations | Tickets, snacks, bar, restaurant and shop items can be paid together. | `admin_pos` | P2 | partial |
| POS-022 | Park a cart | A cart can be set aside and opened again on the same terminal. | POS-021 | P2 | new? |
| POS-023 | Split payment | One sale can be paid partly in cash and partly by card. | `pos_payments` | P2 | new |
| POS-024 | Voucher as payment | A voucher is scanned, its value is deducted, and the rest is paid. | `vouchers` | P1 | new? |
| POS-025 | Member card | Scanning the CinePass applies discounts and credits points. | `loyalty.php` | P2 | new? |
| POS-026 | Tips | A tip is recorded separately and goes to the tip pool. | `tip_pools` | P3 | partial |
| POS-027 | Change calculation | The change is calculated and shown in large digits. | `admin_pos` | P1 | exists |
| POS-028 | Cash buttons | Buttons for common banknotes fill in the amount given. | POS-027 | P2 | new? |
| POS-029 | Quick ticket sale | Two adult tickets for the next film need at most 4 touches before payment. | TIX-021 | P1 | new |
| POS-030 | Next films first | Screenings are sorted by start time; past ones disappear. | `pos_showtimes.php` | P1 | partial |
| POS-031 | Seats left | Each screening tile shows the number of free seats. | POS-030 | P2 | new? |
| POS-032 | Age warning | The cashier sees age rating, end time and company rule before payment. | TIX-011 | P1 | new |
| POS-033 | Pick up a reservation | Staff open a reservation by QR code, number or name and take payment. | `reservations` | P1 | partial |
| POS-034 | Reprint | A reprinted receipt is marked as a copy and logged. | `admin_pos_bon` | P1 | partial |
| POS-035 | Digital receipt | With consent, the receipt is sent by e-mail or shown as a QR code. | POS-006 | P2 | new |
| POS-036 | Receipt printer | Receipts print directly on a receipt printer, with a test print in the settings. | POS-006 | P1 | new |
| POS-037 | Cash drawer | The drawer opens after a cash sale. Opening without a sale is logged. | POS-036 | P1 | new |
| POS-038 | Card terminal | A real card terminal replaces the simulator. Provider decision needed. | `pos_payment_client.php` | P1 | new |
| POS-039 | Terminal settlement | The daily terminal total is compared with the card sales. | POS-038 | P2 | new |
| POS-040 | Customer display | Guests see items, total and change on a second screen. | `devices` | P2 | new? |
| POS-041 | Barcode scanner | Scanning a product code adds the item to the cart. | `_pos_shop.php` | P2 | partial |
| POS-042 | Stock on tiles | Sold-out items cannot be chosen; low stock is marked. | `fanshop_items.stock` | P2 | new? |
| POS-043 | Station favourites | Each station shows its best-selling items first. | `admin_pos` | P3 | new |
| POS-044 | Product search | Typing three letters finds an item in any station. | `admin_pos` | P2 | new? |
| POS-045 | Options and notes | Size, flavour and special wishes are stored per line. | `reservation_items` | P2 | new? |
| POS-046 | Combo suggestion | The cart suggests a cheaper combo when its items are present. | `snacks.combinable` | P3 | new |
| POS-047 | Staff discount | Staff purchases use a separate tariff with a monthly limit. | `pos_tariff.php` | P3 | new |
| POS-048 | Manual discount | A discount needs a reason and permission, and has an upper limit. | POS-003 | P2 | new |
| POS-049 | Training mode | Practice sales are marked and stay out of all reports. | `admin_pos` | P2 | new |
| POS-050 | Network outage | The terminal says what still works and blocks seat and card sales. | `admin_pos` | P1 | partial |
| POS-051 | Self-service kiosk | Guests buy tickets and snacks without staff. | `kiosk` | P2 | partial |
| POS-052 | Kiosk reset | After 60 seconds without input the kiosk asks, then clears the cart. | POS-051 | P1 | new? |
| POS-053 | Accessible kiosk | The kiosk can be used with large text, high contrast and from a wheelchair. Legal scope to be checked. | POS-051 | P1 | new |
| POS-054 | Call for help | A button informs staff which kiosk needs help. | POS-051 | P3 | new |
| POS-055 | Pairing page in kiosk mode | A kiosk session can open the pairing page that its container allows. | `kiosk_routen()` | P1 | new |
| POS-056 | Terminal pairing | A new terminal is approved by an administrator. | `devices` | P1 | exists |
| POS-057 | Terminal status | Staff see which terminals are online and when they were last seen. | POS-056 | P2 | exists |
| POS-058 | Automatic lock | An unused terminal locks after a set time and keeps the cart. | POS-018 | P2 | new |
| POS-059 | Keyboard operation | Common actions have shortcuts, listed on one help page. | `pos_workspace.js` | P3 | new? |
| POS-060 | Touch size | All sale buttons are at least 44 by 44 pixels and readable in bright light. | `pos_workspace.css` | P1 | partial |
