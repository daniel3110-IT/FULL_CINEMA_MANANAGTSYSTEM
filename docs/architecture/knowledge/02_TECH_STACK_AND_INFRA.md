# 02 — Tech Stack & Infrastructure

- PHP 8.5 + MariaDB 11.4 (Apache mod_php). No framework, no Composer, no build step, no CDN.
- Database `cinemagsys`; app user DML-only → schema changes only via root import of `app/sql/cinehausdb.sql` (single guarded file, **77 CREATE TABLE** statements measured 2026-12-24).
- Dev stack `dev_and_test/docker_containers/` (+ apps compose); simulators via `dev_and_test/simulations/simctl.sh`.
- Ports: app 8081 · phpMyAdmin 8082 · Nextcloud 8080 · phpLDAPadmin 8085 · simulators 8181–8184 · prod web 8090.
- Account modes (D6): prod/dev/sim via `Benutzer.AccountMode`; seeding `php dev_and_test/tes_seed/seed_mode_accounts.php` (IDs 88001–88002, fictional demo passwords).
- Payroll: `php dev_and_test/tes_seed/payroll_export.php --monat=YYYY-MM` (surcharges, cost centers, prod-only).
