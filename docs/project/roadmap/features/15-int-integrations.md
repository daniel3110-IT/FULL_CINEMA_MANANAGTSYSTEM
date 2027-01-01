# INT: External Systems and APIs

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.
The core system must keep working when every integration in this list is switched off.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| INT-001 | Switch per integration | Each integration is switched on or off in one place. | `integration_enabled()` | P1 | exists |
| INT-002 | Core without integrations | Booking, till and schedule work with all switches off. A test proves it. | INT-001 | P1 | partial |
| INT-003 | Real status | The status page checks each service and shows the time of the check. | `admin_overview.php` | P1 | new |
| INT-004 | Status words | Off, not set up, unreachable and working are four different states. | INT-003 | P1 | new |
| INT-005 | Status without delay | A slow service never delays a page. Checks run in the background. | INT-003 | P1 | new |
| INT-006 | Same answer format | All clients return the same four fields. | `integration_guard()` | P1 | partial |
| INT-007 | Time limits | Every external call has a time limit. | INT-006 | P1 | partial |
| INT-008 | Retry | Failed transfers are repeated with growing intervals, then listed. | `webhook_queue` | P1 | partial |
| INT-009 | Transfer once | The same record is not created twice after a retry. | `idempotency_keys` | P1 | partial |
| INT-010 | Transfer log | Staff see system, record, result and reason. | `sync_logs` | P1 | exists |
| INT-011 | Error in plain words | Each error says what to do next. | INT-010 | P2 | new |
| INT-012 | Repeat by hand | Staff repeat a failed transfer with one click. | INT-010 | P2 | partial |
| INT-013 | Payment: real provider | One provider works from payment to refund in its test system. | `payments.php` | P1 | partial |
| INT-014 | Payment: return page | The guest confirms at the provider and returns to the booking. | INT-013 | P1 | new |
| INT-015 | Payment: message from provider | Messages are checked for their signature and handled once. | INT-013 | P1 | new |
| INT-016 | Payment: refund | A refund is sent to the provider, and the result is stored. | TIX-039 | P1 | new |
| INT-017 | Payment: keys | Keys stay in the environment and never appear in the page or log. | `payments.php` | P1 | exists |
| INT-018 | Payment: failure | When the provider is down, guests can reserve and pay at the cinema. | `zahlung_offline_modus()` | P1 | partial |
| INT-019 | E-mail: outbox | E-mails are stored first and then sent. | `mail_outbox` | P1 | exists |
| INT-020 | E-mail: sending rights | Sender address and signatures pass a delivery test. | INT-019 | P1 | new |
| INT-021 | E-mail: undeliverable | Returned e-mails are assigned to the address. | MKT-035 | P2 | new |
| INT-022 | E-mail: templates | Templates exist in both languages with a preview. | `document_templates` | P1 | partial |
| INT-023 | E-mail: staff mailboxes | Mailboxes follow joining and leaving. | `admin_mailbox_lifecycle` | P2 | partial |
| INT-024 | LDAP: sign-in | Staff sign in with their directory account. | `ldap_client_directory.php` | P1 | exists |
| INT-025 | LDAP: failure | A clear message appears when the directory is unreachable, and one emergency account works. | INT-024 | P1 | partial |
| INT-026 | LDAP: groups to roles | The assignment is shown and differences are listed. | `admin_iam_roles` | P1 | partial |
| INT-027 | Nextcloud: sign-in | Staff open Nextcloud without a second password. The audit saw rejected staff accounts. | `user_oidc` | P2 | partial |
| INT-028 | Nextcloud: folders | Department folders are created with the right access. | `admin_nc_status` | P2 | partial |
| INT-029 | Nextcloud: calendar | Shifts and events appear in the calendar. | STF-029 | P3 | partial |
| INT-030 | Nextcloud: documents | Receipts and contracts can be stored there. | FIN-023 | P3 | new |
| INT-031 | Chat | Staff chat opens from the staff area. | `admin_talk` | P3 | partial |
| INT-032 | Dolibarr: products | Products and prices are compared in one direction. | `admin_dolibarr_sync` | P2 | partial |
| INT-033 | Dolibarr: stock | Sales reduce the stock there. | SHP-032 | P2 | partial |
| INT-034 | Dolibarr: customers | Companies are matched by number. | `organizations` | P2 | partial |
| INT-035 | Dolibarr: conflicts | Different values are shown side by side. | INT-032 | P2 | new |
| INT-036 | Invoice Ninja: invoice | A completed booking creates one invoice. | `admin_invoice_trigger` | P2 | partial |
| INT-037 | Invoice Ninja: payment status | Paid invoices are marked here too. | INT-036 | P2 | new |
| INT-038 | Invoice Ninja: administrator | A documented administrator exists for the test system. | `output_test` F-07 | P2 | new |
| INT-039 | Film data source | Film data can be loaded from a film database with the required credit. | PRG-005 | P2 | partial |
| INT-040 | Film data limits | The request limit of the source is respected. | INT-039 | P2 | new |
| INT-041 | API: films and screenings | Other systems read the programme with a token. | `app/api/index.php` | P2 | exists |
| INT-042 | API: description | The API is described in a file that is checked against the code. | INT-041 | P2 | partial |
| INT-043 | API: version | Changes that break clients get a new version. | INT-041 | P2 | partial |
| INT-044 | API: token per client | Each client has its own token that can be blocked. Today one token serves all. | `device_tokens` | P1 | partial |
| INT-045 | API: token rights | A token can be limited to single functions. | INT-044 | P1 | partial |
| INT-046 | API: request limit | The limit is set per client and returned in the answer. | `api_access_logs` | P2 | partial |
| INT-047 | API: booking | Partners create a booking in two steps, hold and confirm. | TIX-001 | P4 | new |
| INT-048 | API: pages | Long lists are delivered in pages. | INT-041 | P2 | new? |
| INT-049 | Messages to other systems | Events such as a new booking are sent to chosen addresses. | `webhooks` | P2 | exists |
| INT-050 | Signed messages | Receivers can check the origin. | INT-049 | P1 | new? |
| INT-051 | Safe addresses | Internal addresses cannot be entered as a target. | INT-049 | P1 | new? |
| INT-052 | Message history | Each delivery shows time, answer and attempts. | `webhook_logs` | P2 | exists |
| INT-053 | Ticket sale by partners | Seats sold by partners are blocked at once. | INT-047 | P4 | new |
| INT-054 | Calendar feed | The programme is available as a calendar. | `schedule_ics` | P3 | partial? |
| INT-055 | Weather | Weather is used for open-air events with a fallback. | `weather` | P4 | partial? |
| INT-056 | Public transport | The map shows simulated lines; real data is a separate step. | `map_bus.php` | P4 | partial |
| INT-057 | Test systems | Every external system has a simulator with the same interface. | `dev_and_test/simulations` | P2 | partial |
| INT-058 | Interface tests | Tests compare the simulator with the documented interface. | INT-057 | P2 | new |
| INT-059 | Limit of 15 simulators | New functions are added to existing simulators. | `container_registry.json` | P2 | partial |
| INT-060 | Exit plan | For each system it is described how data is taken out. | INT-001 | P3 | new |
