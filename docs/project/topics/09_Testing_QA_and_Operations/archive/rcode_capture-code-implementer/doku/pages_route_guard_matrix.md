# Pages ↔ Route / Guard / RBAC Matrix (A-09)

> **Zweck:** Vollständige 48-Datei-Matrix aller `kino/pages/*.php` gegen Routen (`enum Seite` in `kino/index.php`) und RBAC (`seiten_recht_map()` in `kino/includes/auth.php`).
> **Quellen (gelesen am 15.12.2026):** `kino/index.php` (Enum Z.35–159, Legacy-Aliase Z.164–178, `$GLOBALS['CINEHAUS_SEITE']` Z.187, Logout/Include-Sonderfälle Z.199–207, Admin-Shell Z.216–230, Seiten-Include Z.235), `kino/includes/auth.php` (`seiten_recht_map` Z.148–167, `hat_recht` Z.198–208, `seiten_recht_aktuell` Z.230–234, `requireRecht` Z.237–250, `requireRolle` Z.256–278), `kino/pages/*.php` (48 Dateien per `ls` bestätigt), `kino/includes/admin_panel_shell.php` (Sub-Page-Include Z.69).
> **Status:** `[x]` G1-01 (A-09) erledigt.

## 1. Zählung

- Routen im Enum `Seite`: **49** — 24 öffentlich/Kunde, 22 Admin/Verwaltung, 3 technische Chat-Endpunkte.
- Seiten-Dateien `kino/pages/*.php`: **48** = **47** routen-gebundene Dateien (3 Chat-Routen teilen `chat_endpoint.php`) + **1** Partial (`_snack_form_fields.php`, nur von `admin_snacks.php` eingebunden, keine eigene Route).
- Einträge in `seiten_recht_map()`: **15**.
- Admin-Routen ohne `seiten_recht_map`-Eintrag: **7** (OFFEN → G5-02, siehe §7).

## 2. Guard-Mechanik (Ist-Stand)

- `requireRolle('mgmt')` (`auth.php` Z.256–278): prüft `hat_rolle('mgmt')`; falls false greift der RBAC-Fallback (Z.263–268): `seiten_recht_aktuell()` liest `$GLOBALS['CINEHAUS_SEITE']` (von `index.php` Z.187 gesetzt) und `hat_recht($recht)` prüft `MitarbeiterRolle → RolleRecht`. **Nur** `requireRolle('mgmt')` hat diesen Fallback; `requireRolle('mitarbeiter'/'kunde')` nicht.
- `requireRecht()` (`auth.php` Z.237–250) ist definiert, wird aber in `kino/` **nirgends aufgerufen** (Grep 15.12.2026: nur die Definition) — Seiten-Guards laufen aktuell ausschließlich über `requireRolle(...)`.
- Admin-Shell (`index.php` Z.216–230): Für 17 Routen in `$adminShellRoutes` wird `requireRolle('mgmt')` **vor** Layout/Ausgabe gerufen (Z.228); die Sub-Page wird aus `admin_panel_shell.php` Z.69 inkludiert.
- **Nicht** in `$adminShellRoutes`: `admin_panel`, `admin_containers`, `admin_timeline`, `admin_statistics` → Seiten-Guard erfolgt direkt am Datei-Anfang.
- `logout.php` (index.php Z.199–201) und die Chat-Endpunkte (`chat_endpoint.php`, index.php Z.204–206) werden vor dem Layout gesondert eingebunden.

## 3. Öffentliche / Kunden-Routen (24)

| ?seite= | Enum | Datei | Guard (requireRolle/requireRecht) | Recht | Login-Pflicht |
|---|---|---|---|---|---|
| home | Home | `home.php` | – | – | nein |
| program | Kinoprogramm | `program.php` | – | – | nein |
| archive | Archiv | `archive.php` | – | – | nein |
| seating_chart | Saalplan | `seating_chart.php` | – | – | nein |
| reservation | Reservierung | `reservation.php` | – | – | nein |
| screening | Auffuehrung | `screening.php` | – | – | nein |
| seats | Sitze | `seats.php` | – | – | nein |
| reservation_ticket | ReservTicket | `reservation_ticket.php` | – | – | nein |
| write_review | RezensionSchreiben | `write_review.php` | – | – | nein |
| reviews | RezensionLesen | `reviews.php` | – | – | nein |
| imprint | Impressum | `imprint.php` | – | – | nein |
| privacy | Datenschutz | `privacy.php` | – | – | nein |
| register | Registrieren | `register.php` | – | – | nein |
| login | Login | `login.php` | – | – | nein |
| logout | Logout | `logout.php` | kein Rollen-Guard; POST + `csrf_verify()` (Z.13–14) | – | nein (Session; Index-Sonderfall Z.199–201) |
| account | Konto | `account.php` | `requireRolle('kunde')` (Z.14) | – | ja (kunde+) |
| specials | Specials | `specials.php` | – | – | nein |
| deals | Deals | `deals.php` | – | – | nein |
| vouchers | Gutscheine | `vouchers.php` | kein Seiten-Guard; POST prüft `hat_rolle('kunde')` → sonst Redirect Login (Z.20–23) | – | nein (Kauf: Login) |
| snacks | Snacks | `snacks.php` | – | – | nein |
| combo | Kombi | `combo.php` | – | – | nein |
| film | Film | `film.php` | – | – | nein |
| accessibility | Barrierefreiheit | `accessibility.php` | – | – | nein |
| news | News | `news.php` | – | – | nein |

## 4. Admin-/Verwaltungs-Routen (22)

| ?seite= | Enum | Datei | Guard (requireRolle/requireRecht) | Recht (`seiten_recht_map`) | Login-Pflicht |
|---|---|---|---|---|---|
| admin_panel | AdminPanel | `admin_panel.php` | Seite `requireRolle('mgmt')` (Z.12; nicht in Shell) | dashboard.view | ja |
| management | Management | `management.php` | Seite `requireRolle('mitarbeiter')` (Z.21) | management.view (**nicht konsultiert → OFFEN**) | ja |
| admin_films | AdminFilme | `admin_films.php` | Shell `requireRolle('mgmt')` (index Z.228) + Seite `requireRolle('mgmt')` (Z.16) | films.manage | ja |
| admin_schedule | AdminKinoplan | `admin_schedule.php` | Shell + Seite `requireRolle('mgmt')` (Z.11) | screenings.manage | ja |
| admin_reservations | AdminReservierungen | `admin_reservations.php` | Shell `requireRolle('mgmt')` (RBAC-Fallback bookings.view) + Seite `requireRolle('mitarbeiter')` (Z.11) | bookings.view | ja |
| admin_users | AdminBenutzer | `admin_users.php` | Shell + Seite `requireRolle('mgmt')` (Z.11) | employees.view | ja |
| admin_employees | AdminMitarbeiter | `admin_employees.php` | Shell + Seite `requireRolle('mgmt')` (Z.17) | employees.view | ja |
| admin_guestbook | AdminGaestebuch | `admin_guestbook.php` | Shell + Seite `requireRolle('mgmt')` (Z.9) | employees.view | ja |
| admin_snacks | AdminSnacks | `admin_snacks.php` | Shell + Seite `requireRolle('mgmt')` (Z.12) | snacks.manage | ja |
| admin_specials | AdminSpecials | `admin_specials.php` | Shell + Seite `requireRolle('mgmt')` (Z.13) | specials.manage | ja |
| admin_vouchers | AdminGutscheine | `admin_vouchers.php` | Shell + Seite `requireRolle('mgmt')` (Z.12) | vouchers.redeem | ja |
| admin_receipts | AdminBelege | `admin_receipts.php` | Shell + Seite `requireRolle('mgmt')` (Z.10) | receipts.preview | ja |
| admin_news | AdminNews | `admin_news.php` | Shell `requireRolle('mgmt')` (RBAC-Fallback news.manage) + Seite `requireRolle('mitarbeiter')` (Z.13) | news.manage | ja |
| admin_statistics | AdminStatistiken | `admin_statistics.php` | Seite `requireRolle('mgmt')` (Z.14; nicht in Shell) | stats.view | ja |
| admin_timeline | AdminZeitplan | `admin_timeline.php` | Seite `requireRolle('mgmt')` (Z.12; nicht in Shell) | planner.gantt | ja |
| admin_system | AdminSystem | `admin_system.php` | Shell + Seite `requireRolle('mgmt')` (Z.17) | **OFFEN** (kein Eintrag) | ja |
| admin_ai | AdminKi | `admin_ai.php` | Shell + Seite `requireRolle('mgmt')` (Z.16) | **OFFEN** (kein Eintrag) | ja |
| admin_knowledge | AdminWissen | `admin_knowledge.php` | Shell + Seite `requireRolle('mgmt')` (Z.13) | **OFFEN** (kein Eintrag) | ja |
| admin_api | AdminApi | `admin_api.php` | Shell + Seite `requireRolle('mgmt')` (Z.12) | **OFFEN** (kein Eintrag) | ja |
| admin_api_view | AdminApiView | `admin_api_view.php` | Shell + Seite `requireRolle('mgmt')` (Z.15) | **OFFEN** (kein Eintrag) | ja |
| admin_nextcloud | AdminNextcloud | `admin_nextcloud.php` | Shell + Seite `requireRolle('mgmt')` (Z.17) | **OFFEN** (kein Eintrag) | ja |
| admin_containers | AdminContainers | `admin_containers.php` | Seite `requireRolle('mgmt')` (Z.14; nicht in Shell) | **OFFEN** (kein Eintrag) | ja |

## 5. Technische Endpunkte (3 Routen → 1 Datei)

| ?seite= | Enum | Datei | Guard (requireRolle/requireRecht) | Recht | Login-Pflicht |
|---|---|---|---|---|---|
| chat_status | ChatStatus | `chat_endpoint.php` | kein Rollen-Guard; GET liefert `{aktiv, csrf}` (Z.28–30) | – | nein |
| chat_send | ChatSend | `chat_endpoint.php` | kein Rollen-Guard; POST + `csrf_verify()` (Z.70) + Rate-Limit je Session (20/10 min, laut Datei-Kommentar Z.8) | – | nein |
| chat_kontakt | ChatKontakt | `chat_endpoint.php` | kein Rollen-Guard; POST + `csrf_verify()` (Z.109) | – | nein |

## 6. Partial (keine eigene Route)

| Datei | Rolle | Eingebunden von |
|---|---|---|
| `_snack_form_fields.php` | Formular-Teil (kein Routing) | `admin_snacks.php` Z.142, Z.153 |

## 7. OFFEN — Lücken für G5-02 (C-04)

| Route | Datei | Befund | Fundstelle |
|---|---|---|---|
| admin_system | `admin_system.php` | Admin-Route ohne `seiten_recht_map`-Eintrag (nur `requireRolle('mgmt')`) | `auth.php` Z.148–167; `index.php` Z.221 (Shell) |
| admin_ai | `admin_ai.php` | dito | ebd. |
| admin_knowledge | `admin_knowledge.php` | dito | ebd. |
| admin_api | `admin_api.php` | dito | ebd. |
| admin_api_view | `admin_api_view.php` | dito | ebd. |
| admin_nextcloud | `admin_nextcloud.php` | dito | ebd. |
| admin_containers | `admin_containers.php` | dito (nicht in Shell; Seiten-Guard) | `auth.php` Z.148–167; `admin_containers.php` Z.14 |
| management | `management.php` | `seiten_recht_map` enthält `management => management.view`, aber Guard `requireRolle('mitarbeiter')` konsultiert das Recht nicht (jeder Mitarbeiter hat Zugriff) | `auth.php` Z.152; `management.php` Z.21 |
| (global) | — | `requireRecht()` definiert, aber in `kino/` nirgends aufgerufen | `auth.php` Z.237–250 |

> **Rechtsvorschlag aus `01_audit_und_fehleranalyse.md` §2.4 (nicht erfunden):** fehlende Rechte `guestbook.moderate`, `ai.manage`, `knowledge.manage`, `api.manage`, `nextcloud.manage`, `containers.view`; zusätzlich fehlen `seiten_recht_map`-Einträge für `admin_system`, `admin_ai`, `admin_knowledge`, `admin_api`, `admin_api_view`, `admin_nextcloud`, `admin_containers`. Verbindliche Festlegung + Migration in **G5-02**.

## 8. Legacy-Aliase (`$altRouten`, `index.php` Z.164–178)

| Alt (`?seite=`) | Ziel-Route |
|---|---|
| kinoprogramm | program |
| saalplan | seating_chart |
| reservierung | reservation |
| archiv | archive |
| auffuehrung | screening |
| sitze | seats |
| reserv_ticket | reservation_ticket |
| rezension_schreiben | write_review |
| rezension_lesen | reviews |
| registrieren | register |
| konto | account |
| gutscheine | vouchers |
| kombi | combo |
| barrierefreiheit | accessibility |
| impressum | imprint |
| datenschutz | privacy |
| admin_filme | admin_films |
| admin_kinoplan | admin_schedule |
| admin_reservierungen | admin_reservations |
| admin_benutzer | admin_users |
| admin_gaestebuch | admin_guestbook |
| admin_gutscheine | admin_vouchers |
| admin_statistiken | admin_statistics |
| admin_ki | admin_ai |
| admin_wissen | admin_knowledge |
| admin_zeitplan | admin_timeline |
| admin_belege | admin_receipts |
| admin_mitarbeiter | admin_employees |

## 9. Abnahme G1-01

- [x] 48 `kino/pages/*.php` vollständig erfasst (47 routen-gebundene Dateien + 1 Partial).
- [x] Jede Admin-Route hat Guard + Recht **oder** „OFFEN" mit Fundstelle (siehe §7).
- [x] Keine Rechte erfunden — alle Werte aus `auth.php` Z.148–167 gelesen.
