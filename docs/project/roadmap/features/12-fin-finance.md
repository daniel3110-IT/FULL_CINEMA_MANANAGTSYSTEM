# FIN: Accounting, Tax, Reporting

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point. Every tax rule here needs confirmation by a tax adviser.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| FIN-001 | Tax rates by type | Tickets, food, drinks and goods each have a rate with a start date. | `tax_rates` | P1 | new |
| FIN-002 | Tax per line | Each sold line stores its rate and tax amount. | POS-005 | P1 | new |
| FIN-003 | Mixed packages | The price of a combo is divided among its parts by a documented rule. | `reservation_items` | P1 | new |
| FIN-004 | Discount and tax | A discount is divided among the tax rates. | TIX-020 | P1 | new |
| FIN-005 | Rate change | A new rate applies from its date; old receipts stay unchanged. | FIN-001 | P1 | new |
| FIN-006 | Rounding | Rounding follows one rule, tested with 100 examples. | `tax_calculator.php` | P1 | partial |
| FIN-007 | Invoice numbers | Numbers are unique and without gaps, also with simultaneous sales. | `rechnungs_nummer_erzeugen()` | P1 | partial? |
| FIN-008 | Invoice contents | The invoice lists all items with rate and amount. Today it has one line. | `pdf_rechnung()` | P1 | partial |
| FIN-009 | Invoice language | Labels are in the language of the customer. | `receipt.php` | P2 | partial |
| FIN-010 | Correction invoice | A wrong invoice is corrected by a second document, never changed. | `invoices` | P1 | new |
| FIN-011 | Invoice after payment | An invoice is created after payment or marked clearly as open. | TIX-006 | P1 | partial |
| FIN-012 | Electronic invoice | Business customers receive an electronic invoice in a standard format. | `organizations.vat_id` | P1 | new |
| FIN-013 | Invoice address | Business customers enter company and tax number. | `organizations` | P1 | new |
| FIN-014 | Open invoices | The list shows due date and days overdue. | `invoices.status` | P1 | partial |
| FIN-015 | Reminders | Reminders are sent in three steps with a stop function. | `mail_outbox` | P2 | new |
| FIN-016 | All bookings in exports | An export contains every booking of the period. Today only the latest 150 are loaded. | `accounting_alle_buchungen()` | P1 | partial |
| FIN-017 | Export check | Each export states number and total and compares them with the database. | FIN-016 | P1 | new |
| FIN-018 | Export log | Every export is recorded with person and period. | `audit_log` | P2 | new |
| FIN-019 | Account mapping | Each revenue type has an account. Today the account column is empty. | `buchungen_datev` | P1 | partial |
| FIN-020 | DATEV format | The file follows the current format and is accepted in a test import. | FIN-019 | P1 | partial |
| FIN-021 | Column names | Column titles use one language. | `admin_accounting.php` | P2 | partial |
| FIN-022 | Period closing | A closed month can no longer be changed. | `invoices` | P1 | new |
| FIN-023 | Retention | Receipts and logs are kept for the legal period and cannot be deleted. | `receipts` | P1 | new |
| FIN-024 | Procedure document | A document describes how sales are recorded and stored. | new | P1 | new |
| FIN-025 | Daily closing | The closing of each till is stored and can be printed again. | `pos_sessions` | P1 | exists |
| FIN-026 | Closing number | Closings are numbered without gaps per till. | FIN-025 | P1 | new |
| FIN-027 | Day overview | One page shows web, tills, kiosk and shop of a day. | `admin_accounting` | P1 | partial |
| FIN-028 | Cash differences | Differences are listed per till and cashier. | `pos_sessions.difference` | P2 | partial |
| FIN-029 | Payment matching | Payouts of payment providers are compared with bookings. | `payments` | P1 | new |
| FIN-030 | Provider fees | Fees are recorded separately from revenue. | FIN-029 | P2 | new |
| FIN-031 | Refund list | All refunds show amount, reason and person. | TIX-042 | P1 | new |
| FIN-032 | Chargebacks | A returned payment creates a task. | FIN-029 | P2 | new |
| FIN-033 | Voucher liability | The value of open vouchers is shown for a chosen day. | SHP-051 | P1 | new |
| FIN-034 | Points liability | The value of unused points is estimated by a fixed rule. | MEM-040 | P2 | new |
| FIN-035 | Membership revenue | Yearly fees are divided over the months. | `subscriptions` | P2 | new |
| FIN-036 | Film rental | The amount due to the distributor is calculated per film and week. | PRG-053 | P1 | new |
| FIN-037 | Levies and fees | Industry levies are calculated per year. Scope to be confirmed. | FIN-036 | P2 | new |
| FIN-038 | Revenue report | Revenue is shown by day, film, hall and channel. | `admin_statistics` | P1 | partial |
| FIN-039 | One number for revenue | All pages use the same definition of revenue. | FIN-038 | P1 | new |
| FIN-040 | Occupancy | Sold seats are compared with available seats. | `halls.total_capacity` | P1 | partial |
| FIN-041 | Revenue per guest | Tickets, food and shop are divided by guests. | FIN-038 | P2 | new |
| FIN-042 | Year comparison | A period is compared with the same period of the last year. | FIN-038 | P2 | new |
| FIN-043 | Report period | Every report allows a free period. | `admin_statistics` | P1 | partial |
| FIN-044 | Charts with table | Each chart has a table with the same numbers. | `admin_statistics` | P1 | new? |
| FIN-045 | Report by e-mail | Chosen reports are sent every Monday. | `mail_outbox` | P3 | new |
| FIN-046 | Budget | Planned and actual values are shown per month. | FIN-038 | P3 | new |
| FIN-047 | Revenue forecast | The next 4 weeks are estimated with a range. | FIN-038 | P3 | new |
| FIN-048 | Margin by area | Revenue and cost of goods are compared per area. | GAS-047 | P2 | new |
| FIN-049 | Incoming invoices | Supplier invoices are stored and released by two people. | `organizations` | P3 | new |
| FIN-050 | Petty cash | Small expenses are recorded with a receipt photo. | POS-016 | P3 | new |
| FIN-051 | Company customers | Customers have terms of payment and a contact. | `organizations` | P2 | partial |
| FIN-052 | Offers and orders | An offer becomes an order and then an invoice. | PRG-037 | P2 | new |
| FIN-053 | Sync with Dolibarr | Differences between both systems are listed. | `sync_logs` | P2 | partial |
| FIN-054 | Sync with Invoice Ninja | Each invoice is sent once, even after an error. | `idempotency_keys` | P2 | partial |
| FIN-055 | Leading system | It is fixed which system holds invoices. Decision needed. | FIN-053 | P1 | new |
| FIN-056 | Test data excluded | Test sales never appear in reports. | `record_mode` | P1 | partial |
| FIN-057 | Rights in accounting | Reading, changing and exporting are separate rights. | `accounting.view` | P1 | partial |
| FIN-058 | Access for auditors | An auditor gets time-limited read access. | `auditor.readonly` | P2 | partial |
| FIN-059 | Daily consistency check | A nightly check compares bookings, payments and receipts. | FIN-029 | P1 | new |
| FIN-060 | Tip report | Tips are shown separately from revenue. | POS-026 | P3 | new |
