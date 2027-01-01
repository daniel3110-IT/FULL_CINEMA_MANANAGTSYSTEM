# Indexes and Schema Rules

Revised 2027-01-01. Replaces `03_tenant_isolation_and_indexing.md`; its tenant section ended with
Rev. 57 and is removed.

## 1. Important indexes

| Table | Columns | Purpose |
|---|---|---|
| `reservation_seats` | screening, row, column (unique) | One sale per seat |
| `seat_locks` | screening, row, column (unique) | One hold per seat |
| `screenings` | film, special | Programme pages |
| `reservations` | screening; booking number (unique) | Booking search |
| `hall_sensors` | hall; time | Latest value per hall |
| `time_entries` | member; start | Time lists |

Schedule pages search `screenings` by hall and date. No index for this pair is defined in the table
itself; check the running database before adding one.

## 2. Rules for changes

1. Change one source only. Until CI-07 is done this is `app/sql/cinehausdb.sql`.
2. A change can be run twice without an error.
3. New tables use InnoDB, `utf8mb4` and `utf8mb4_unicode_ci`.
4. Names are English, in lower case with underscores.
5. Pages never create or change tables.
6. Every new column in a query exists in the schema; a test checks this (OPS-025).
7. Money columns are `DECIMAL`; a change of type needs a backup and a check of totals.
8. Do not add a tenant table or column.

## 3. Storage of short-lived data

| Data | Rule |
|---|---|
| Seat holds | End after 5 minutes, removed on the next access |
| Sign-in attempts | Counted for 15 minutes |
| Test data | Only in development and test |

Storage periods for personal data are open (IAM-058).

## 4. Related

- [Data model overview](01_er_diagram_and_overview.md)
- [Security and privacy](../08_DevOps_Security_and_Deployment/03_security_and_gdpr_compliance.md)
