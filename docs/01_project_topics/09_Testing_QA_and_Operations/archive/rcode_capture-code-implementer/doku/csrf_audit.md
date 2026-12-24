# CSRF-Audit (G3-11 / B-11 / B-15)

> **Stand:** 15.12.2026 · **Methode:** statischer Scan über `kino/pages/*.php`
> (POST-Formulare vs. `csrf_token()`-Vorkommen vs. `csrf_verify()` pro Datei),
> manuelle Prüfung von Sonderfällen.
> **Ergebnis:** **keine Lücken gefunden** — alle POST-Formulare in Seiten haben
> CSRF-Token + serverseitige Verifikation.

## 1. Seiten mit POST-Formularen (22 Dateien)

| Datei | `method="post"` | `csrf_token()` | `csrf_verify(` | Status |
|---|---|---|---|---|
| `kino/pages/account.php` | 5 | 5 | 1 | OK |
| `kino/pages/admin_ai.php` | 5 | 5 | 1 | OK |
| `kino/pages/admin_api.php` | 4 | 4 | 1 | OK |
| `kino/pages/admin_employees.php` | 5 | 5 | 1 | OK |
| `kino/pages/admin_films.php` | 5 | 5 | 1 | OK |
| `kino/pages/admin_guestbook.php` | 3 | 3 | 1 | OK |
| `kino/pages/admin_knowledge.php` | 5 | 5 | 1 | OK |
| `kino/pages/admin_news.php` | 4 | 4 | 1 | OK |
| `kino/pages/admin_nextcloud.php` | 1 | 1 | 1 | OK |
| `kino/pages/admin_schedule.php` | 2 | 2 | 1 | OK |
| `kino/pages/admin_snacks.php` | 4 | 4 | 1 | OK |
| `kino/pages/admin_specials.php` | 3 | 3 | 1 | OK |
| `kino/pages/admin_system.php` | 12 | 12 | 1 | OK |
| `kino/pages/admin_users.php` | 4 | 4 | 1 | OK |
| `kino/pages/admin_vouchers.php` | 2 | 2 | 1 | OK |
| `kino/pages/login.php` | 1 | 1 | 1 | OK |
| `kino/pages/register.php` | 1 | 1 | 1 | OK |
| `kino/pages/reservation_ticket.php` | 1 | 1 | 1 | OK |
| `kino/pages/seats.php` | 1 | 1 | 1 | OK |
| `kino/pages/vouchers.php` | 1 | 1 | 1 | OK |
| `kino/pages/write_review.php` | 1 | 1 | 1 | OK |
| `kino/pages/logout.php` (kein Formular im Scan) | – | – | 1 | OK (POST + `csrf_verify`, Z.13–14) |

## 2. Sonderfälle (manuell geprüft)

- `kino/pages/chat_endpoint.php`: JSON-Endpunkt, kein HTML-Formular. CSRF wird
  manuell per `hash_equals($_SESSION['csrf_token'], $csrf)` geprüft
  (`chat_send` Z.67–70, `chat_kontakt` Z.104–109) → OK.
- `kino/api/ai.php`: zustandsloser POST-JSON-Endpunkt, Authentifizierung per
  `X-API-Token` (kein Session-Kontext) → CSRF nicht anwendbar (Token-Policy).
- `kino/pages/*`: `$_POST`-Verarbeitung nur nach `csrf_verify()` (Statistik: 22/22).

## 3. Abnahme G3-11

- [x] Liste aller POST-Handler mit CSRF-Status existiert (dieses Dokument).
- [x] Keine fehlenden CSRF-Prüfungen in Seiten-POST-Handlern gefunden.
