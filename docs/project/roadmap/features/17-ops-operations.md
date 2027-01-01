# OPS: Monitoring, Backup, Test and Release

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| OPS-001 | Health address | Each container answers a health request. | `health` | P1 | exists |
| OPS-002 | Health of parts | The answer names database, storage and sessions separately. | `health_check.php` | P1 | partial? |
| OPS-003 | Monitoring page | One page shows all containers, last check and history. | `admin_system` | P2 | partial |
| OPS-004 | Alarm | A failure of a core service is reported within 5 minutes. | OPS-001 | P1 | new |
| OPS-005 | Status page for staff | Staff see known problems and workarounds. | OPS-003 | P3 | new |
| OPS-006 | Error number | Each error page shows a number that is found in the log. | `error_boundary.php` | P1 | partial |
| OPS-007 | No technical text | Guests never see database messages. | OPS-006 | P1 | partial |
| OPS-008 | Hidden errors | Caught errors are always logged. Many places swallow them today. | `app/includes` | P1 | partial |
| OPS-009 | Structured log | Log lines carry time, page, number and level. | Phase II F-157 | P2 | new |
| OPS-010 | Log storage | Logs are rotated and deleted after a set time. | Docker | P1 | partial? |
| OPS-011 | No personal data in logs | Names, e-mails and tokens do not appear in technical logs. | OPS-009 | P1 | new |
| OPS-012 | Slow queries | Queries over 500 ms are listed every week. | MariaDB | P2 | new |
| OPS-013 | Page time | Response time is measured for 20 main pages. | Phase II F-150 | P1 | new |
| OPS-014 | Page size limit | A test fails when a page is larger than 500 KB of HTML. | WEB-022 | P1 | new |
| OPS-015 | Daily backup | Database and files are saved each night. | `backup.php` | P1 | partial |
| OPS-016 | Backup elsewhere | One encrypted copy is stored at another place. | OPS-015 | P1 | new |
| OPS-017 | Restore test | A restore is tested every quarter, and the time is recorded. | Phase II F-156 | P1 | new |
| OPS-018 | Backup report | A missing backup is reported the next morning. | OPS-015 | P1 | new |
| OPS-019 | Emergency plan | A short plan covers failure of network, database and till. | `docs/operations` | P1 | partial |
| OPS-020 | Paper procedure | Tickets can be sold on paper and entered later. | OPS-019 | P2 | new |
| OPS-021 | One schema source | The database is built from one source. Today two differ by 23 tables. | `app/sql`, `database/schema` | P1 | partial |
| OPS-022 | Schema comparison | A check compares code, schema and database before each release. | OPS-021 | P1 | new |
| OPS-023 | Migrations | Each change is a numbered file with a check value. | Phase II F-146 | P1 | new |
| OPS-024 | No tables at runtime | Pages never create tables. | `pos_tse_sim.php` | P1 | new |
| OPS-025 | Column check | A test compares all column names in queries with the schema. | OPS-022 | P1 | new |
| OPS-026 | Database rights | The application can read and write data but not change tables. | `grants_cinehaus_app.sql` | P1 | exists |
| OPS-027 | Quality check | One command runs all static checks. | `quality_gate.sh` | P1 | exists |
| OPS-028 | No line limit for code | The check no longer fails because of 350 lines. | `code_audit.py` | P1 | new |
| OPS-029 | Checks on every change | The checks run automatically for each change. | `.github/workflows/ci.yml` | P1 | partial |
| OPS-030 | Booking test | A browser test books, pays, scans and cancels. | `dev_and_test/e2e` | P1 | partial |
| OPS-031 | Till test | A browser test sells, voids and closes the till. | `dev_and_test/e2e` | P1 | partial |
| OPS-032 | Two buyers, one seat | A test sends two bookings for one seat at the same time. | TIX-001 | P1 | new |
| OPS-033 | Load test | 200 people booking at the same time get answers within 2 seconds. | OPS-030 | P2 | new |
| OPS-034 | Picture comparison | Screenshots of 30 pages are compared with the approved state. | `output_test` | P2 | partial |
| OPS-035 | Form test | Every form is sent once with valid and invalid data. | IAM-045 | P1 | partial |
| OPS-036 | Link test | All internal links are checked. | WEB-034 | P2 | new |
| OPS-037 | Language test | Missing translations are listed. | Phase II F-148 | P2 | new |
| OPS-038 | One seed command | One command fills all test data, including marketing and facility. | `seed_all.php` | P1 | partial |
| OPS-039 | Repeatable seeds | A second run changes no number of rows. | OPS-038 | P1 | partial |
| OPS-040 | Seed report | After seeding each table is listed with its number of rows. | OPS-038 | P1 | partial |
| OPS-041 | Protected production | Seeders refuse to run in production. | `APP_ENV` | P1 | new? |
| OPS-042 | Reset in one step | The test system returns to a known state. | `reset_and_seed_env.sh` | P2 | exists |
| OPS-043 | Fixed test day | Test data can be created for a fixed date, so results repeat. | OPS-038 | P2 | new |
| OPS-044 | Release list | A release needs a checklist with names and date. | `HANDOFF_CHECKLIST.md` | P1 | partial |
| OPS-045 | Way back | Each release describes how to return to the version before. | OPS-044 | P1 | new |
| OPS-046 | Version shown | Staff see version and date of the running system. | `admin_system` | P2 | new? |
| OPS-047 | Change list | Changes are described for staff in plain words. | `news` | P3 | new |
| OPS-048 | Maintenance mode | A notice replaces the site; the till can stay open. | `configurations` | P2 | new |
| OPS-049 | Switches for functions | New functions are switched on without a release. | Phase II F-159 | P2 | partial |
| OPS-050 | Same containers | Test and production use the same image; differences are listed. | Phase II F-155 | P1 | partial |
| OPS-051 | Updates | Updates for PHP, database and containers are checked monthly. | Docker | P1 | new |
| OPS-052 | Secrets | Secrets are only in the environment, and a check looks for leaks. | `secret_scan.py` | P1 | exists |
| OPS-053 | Change of secrets | Each secret has an owner and a date for its change. | OPS-052 | P2 | new |
| OPS-054 | Certificates | Certificates are renewed by themselves, and expiry is reported. | Apache | P1 | partial? |
| OPS-055 | Timed tasks | All timed tasks are listed with their last run. | `webhook_cron.php` | P1 | partial |
| OPS-056 | Missed task | A task that did not run is reported. | OPS-055 | P1 | new |
| OPS-057 | Storage space | Free space is checked; a warning appears at 80 percent. | OPS-003 | P1 | new |
| OPS-058 | Cleaning up files | Old cache, receipts and uploads follow deletion rules. | IAM-058 | P2 | new |
| OPS-059 | Document check | A check finds broken links and long files without contents. | `docs` | P2 | new |
| OPS-060 | Settings history | Changes to settings show old value, new value and person. | `configurations` | P1 | partial |
