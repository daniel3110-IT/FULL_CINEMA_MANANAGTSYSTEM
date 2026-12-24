# LOADSHEET & DUTIES — CINEHAUS extension (Rev. 4 roadmap)

- **State:** December 2026
- **Status:** Planning (implementation follows in phases P1–P6, see section 6)
- **Companion documents:** [PLAN.md](PLAN.md) (architecture/decisions), [GUIDE.md](GUIDE.md) (setup), [CHAT.md] decision protocol
- **Basis:** CINEHAUS Rev. 3 (PHP ≥ 8.6, MariaDB 12.3.4, public pages + interactive seat selection without accounts)

---

## 1. Goal and scope

The website shall be extended from a purely public cinema site to an **account-bound
cinema system**:

| Layer | Content |
|---|---|
| Public (existing) | film program, hall plan, guest book, imprint |
| **New: Customer** | registration/login, own profile, own reservations with status |
| **New: Management** | manage films (change/swap), hall assignment, create cinema program, view reserved seats, user management |

**Not a goal (deliberately out of scope):** real payment, card data,
multi-tenancy for several cinemas, native apps.

## 2. Role and rights concept

| Role | Abbreviation | May |
|---|---|---|
| Guest | `gast` | view public pages; guest book entry; **view** seat plan (reserving only logged in) |
| Customer | `kunde` | + reserve (own reservations, cancel in time), maintain profile, view own data |
| Management | `mgmt` | + everything from FR-4 (films, cinema program, users, view reservations of all customers) |

**Mandatory principle:** every rights check happens **server-side per request**
(`requireRolle('mgmt')` helper), never only by hiding menu items. Role changes
themselves are `mgmt`-only activity and are audited (section 5).

## 3. Functional requirements (FR) — with approach and duration

Duration in **person-days (PD)**; 1 PD = 1 developer × 8 h. Assumption: one
developer at school/hobby pace with test time; see also section 6.

### FR-1 User management (customers & management) — **3 PD**

**Description:** creation, changing, activating/deactivating and role assignment
of user accounts (customer and management), separate from the public site.

**DB changes:**
```sql
CREATE TABLE Benutzer (
  ID_Benutzer   bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  Email         varchar(254) NOT NULL,          -- login name
  PassHash      varchar(255) NOT NULL,         -- password_hash() / argon2id
  Rolle         enum('kunde','mgmt') NOT NULL DEFAULT 'kunde',
  Aktiv         tinyint(1) NOT NULL DEFAULT 1,
  CreatedAt     datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ID_Benutzer),
  UNIQUE KEY UQ_Email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Approach (order):**
1. Create migration `sql/erweiterung_p1.sql` (table `Benutzer`); import per guide.
2. `db.php`: helpers `benutzerLogin()`, `requireRolle()`, `password_hash/verify` wrapper.
3. Page `admin/benutzer.php` (only `mgmt`): list, create, change role, deactivate.
4. Test: role boundaries (guest sees nothing, customer no admin URLs).

### FR-2 Registration and login — **2 PD**

**Description:** public registration form (email + password + name),
login, logout, "Logged in as …" in the header, session hardening.

**DB changes:** only `Benutzer` (FR-1); optionally `LoginVersuch` (rate limiting, FR-2c).

**Approach:**
1. `register.php`: check email unique, `password_hash(PASSWORD_ARGON2ID)`,
   double-check per CSRF; confirmation mail **optional** (P6).
2. `login.php`/`logout.php`: `session_regenerate_id(true)` after login;
   cookie `httponly`, `samesite=Lax`; rate limit per email+IP (table `LoginVersuch`).
3. Header/footer: display + logout only if session valid.
4. Generic error messages ("email/password wrong" — no user enumeration).

### FR-3 Customer page (profile, own reservations) — **2 PD**

**Description:** logged-in customer sees and maintains **their** data and
reservations (status: reserved → picked up/cancelled).

**DB changes:**
```sql
ALTER TABLE Reservierung
  ADD COLUMN ID_Benutzer bigint UNSIGNED NULL,
  ADD COLUMN Status enum('reserviert','abgeholt','storniert') NOT NULL DEFAULT 'reserviert',
  ADD CONSTRAINT FK_Res_Benutzer FOREIGN KEY (ID_Benutzer) REFERENCES Benutzer(ID_Benutzer);
```

**Approach:**
1. `account.php` (only `kunde`/`mgmt`): change profile data (email stays login;
   name/address optional), list own reservations.
2. Cancel only if `Status='reserviert'` and ≥ 30 min before screening
   (server check, not just JS).
3. Test: customer A does not see data of customer B (access only via session ID).

### FR-4 Admin pages (management) — **5 PD**

**Description:** maintenance of the cinema program and the halls.

| Function | DB effect | Effort |
|---|---|---|
| Change/swap films (CRUD) | `Film` insert/update/delete (soft-delete preferred: `Aktiv` flag) | 1 PD |
| Film→hall assignment / create cinema program | `Auffuehrung` (date, time, hall, film) as week grid UI | 2 PD |
| View reserved seats per screening | read `Res_beinh_Platz`, render seat plan read-only | 0.5 PD |
| User management | see FR-1 | (counted in FR-1) |
| Moderate guest book (optional) | delete/hide `gaestebuch` | 0.5 PD |
| Audit log (who changed what) | `AenderungsLog` (time, user, action, object) | 1 PD |

**Approach:**
1. `admin/` folder with `requireRolle('mgmt')` as the single gatekeeper.
2. Film CRUD with prepared statements; delete = `Aktiv=0` (reservations remain referenceable).
3. Cinema program UI: week grid (7 days × slots), assign film+hall per dropdown;
   check conflicts (double hall time) server-side (UNIQUE check or transaction).
4. Seat view: reuse existing seat plan render logic from `seats.php` (extract helper).

### FR-5 Reservation system & cinema program (end-to-end) — **4 PD**

**Description:** the existing seat selection system becomes account-bound and
linked with the cinema program (FR-4): guest books only logged in; reservation
hangs on user + screening; cancellation in time.

**DB changes:** see FR-3 (`Reservierung.ID_Benutzer`, `Status`);
optional `SitzReservierung` hold table for cart timer (P5).

**Approach:**
1. `seats.php`: without login → redirect `login.php?redirect=…`; with login → booking writes `ID_Benutzer`.
2. Double booking remains protected by `UNIQUE(ID_Auffuehrung,Reihe,Spalte)` (existing).
3. Cancellation endpoint (POST + CSRF) sets `Status='storniert'` and frees the seat
   (unique limit only applies to active reservations → cancellation deletes row or status-wide unique, see section 7 "Improvements").
4. End-to-end test: register → login → film → screening → seat → cancellation.

## 4. Database overview of the extension

| Table | New/change | Purpose |
|---|---|---|
| `Benutzer` | NEW (FR-1) | accounts + role + hash |
| `LoginVersuch` | NEW (optional, FR-2) | rate limiting login |
| `Reservierung` | CHANGE (FR-3) | `ID_Benutzer`, `Status` |
| `AenderungsLog` | NEW (FR-4) | audit trail |
| `Film` | CHANGE (optional) | `Aktiv` flag for soft delete |
| `Auffuehrung` | unchanged | cinema program uses existing columns |
| `Res_beinh_Platz` | unchanged | UNIQUE limit remains booking lock |

## 5. Non-functional duties (CROSS-CUTTING)

- [ ] **Passwords:** `password_hash(..., PASSWORD_ARGON2ID)`; never in plaintext/log; minimum length 10, check against breach list optional.
- [ ] **Sessions:** `session_regenerate_id(true)` on login/role change; cookie httponly + samesite; inactivity timeout 30 min.
- [ ] **CSRF:** every state-changing POST (existing + new) with token.
- [ ] **SQL:** exclusively prepared statements (existing pattern).
- [ ] **XSS:** every output through `e()` (existing pattern).
- [ ] **Errors:** generic messages outward, details only to log (existing).
- [ ] **GDPR/privacy:** purpose binding, deletion concept (delete account → anonymize reservations), privacy page (extend with account/reservation data).
- [ ] **Backup:** daily `mariadb-dump` before upgrade phases (extend guide).
- [ ] **HTTPS from day 1 in production;** local stays HTTP (guide).
- [ ] **Tests:** test matrix per FR (section 8); optional PHPUnit from P4.

## 6. Schedule / phases (durations)

| Phase | Content | Duration | Prerequisite |
|---|---|---|---|
| P1 | FR-1 users + role helper | 3 PD | – |
| P2 | FR-2 registration/login | 2 PD | P1 |
| P3 | FR-3 customer site | 2 PD | P2 |
| P4 | FR-4 admin pages (films, cinema program, seat view, audit) | 5 PD | P1 |
| P5 | FR-5 reservation end-to-end (+ optional hold timer) | 4 PD | P2–P4 |
| P6 | Hardening, GDPR page, backup, docs, acceptance | 2 PD | P1–P5 |
| **Total** | | **18 PD** | |

**Calendar assumptions:** 1 developer full-time ≈ 4 weeks; 2 developers in parallel
≈ 2–2.5 weeks (P3/P4 partially parallelizable). School project pace
(2 h/day, 5 days/week): ≈ 9 weeks.

## 7. Improvements & optimizations (deliberately not in P1–P6, backlog)

1. **Email verification** on registration (token table, mail dispatch).
2. **Password recovery** via one-time link (TTL 30 min).
3. **Seat hold/cart timer:** seats are pre-marked for 10 min (`SitzHold` table with Expires index), so two customers do not book the same seat simultaneously.
4. **Cancellation unique problem:** UNIQUE limit applies per (screening,row,column) also for cancelled rows → solution: physically delete cancellation row + audit entry, or generated column `AktivSlot` with unique only when active.
5. **Pagination** for guest book/reservation lists (> 100 rows).
6. **JSON API** for seat plan (`api/seats.php?auffuehrung=N`) → mobile app possible.
7. **Docker dev setup** (php+ mariadb) for reproducible tests (PLAN AP9).
8. **i18n:** DE/EN language switch (move strings to array).
9. **Performance:** `EXPLAIN` on Res_beinh_Platz queries; caching the film list (APCu) from real loads.
10. **Monitoring:** error_log rotation + fail2ban for login brute force.

## 8. Acceptance criteria (test matrix)

| FR | Criterion | Test |
|---|---|---|
| FR-1 | Only `mgmt` sees `admin/benutzer.php`; role changeable | curl/POST with foreign session → 403 |
| FR-2 | Login wrong password → generic error; rate limit after 5 failed attempts | script |
| FR-3 | Customer B does not see reservations of A; cancellation only blocked < 30 min before | UI test |
| FR-4 | Delete film ⇒ no longer in program, old reservations referenceable; cinema program conflict (same hall/time) rejected | UI test |
| FR-5 | Without login → redirect; after booking seat in `Res_beinh_Platz`; cancellation frees seat | end-to-end |
| QS | Passwords as argon2id hash in DB; no secrets in repo | grep/DB check |

---

*This document is the requirement basis for the extension; decisions
and architecture remain documented in [PLAN.md](PLAN.md) (section 9 links here).*