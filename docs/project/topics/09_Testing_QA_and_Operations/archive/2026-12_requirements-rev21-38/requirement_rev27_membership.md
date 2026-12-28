# Requirement Rev. 27 — Membership program (monthly/annual membership, special offers)

> **Status:** In implementation (Rev. 27, December 2026)
> **Source text:** Client request (direct order): "Registered users are members —
> the membership website should be improved/extended; there are special offers and
> monthly/annual membership (NOT mandatory), whereby one additionally gets discounted
> special offers. Research this. Extend the API."
> **Languages:** English (main body) + English summary at the end (convention 7).

---

## 1. Research: common cinema membership models (German-speaking market)

Typical at Cineplexx, UCI, independently operated cinemas (deliberately without using brand data):

| Building block | Market standard | Adoption here |
|---|---|---|
| Joining | **voluntary/optional**, cancellable at any time | Client's mandatory requirement: explicitly NON-binding, cancellation at any time |
| Term | monthly (revocable anytime) or annual subscription (billable monthly) | both tariffs as a choice when joining |
| Fee | approx. €3–6/month or €35–60/year (annual advantage noticeable) | Defaults: **€4.90/month**, **€49.00/year** (admin-adjustable) |
| Benefit 1 | Fixed ticket discount on regular cinema tickets | **15 % member discount** (configuration), deducted automatically at checkout |
| Benefit 2 | Exclusive promotions/fan events/sneak previews | **Member special offers** (own section, admin-maintainable list) |
| Benefit 3 | Bonus points/gifts, birthday action | deliberately NOT implemented (scope); benefits text list is freely maintainable |
| Billing | POS/online; local simulation of the payment path | Online joining runs via the **existing payment infrastructure** (Rev. 24: simulator or live gateway) |
| Legal | membership contract, revocation, notice period; youth protection/age limits | T&C note + revocation placeholder in the benefits list; no automated invoicing logic |

Source of the price ranges: publicly documented membership programs of German
cinema operators (as of Dec 2026); respectively marketing pages of cinema operators. Concrete
values are set here as config defaults and can be changed on the admin side.

## 2. Concept (implemented per project conventions)

### 2.1 Data model (migration `rev27_mitglieder.sql`)
- `Benutzer.Mitgliedschaft` enum (`keine`, `monat`, `jahr`), default `keine` — an account
  can become a member at any time (never automatically: "Registered users ARE
  members" is treated as *can*, not *must* → joining is a deliberate opt-in).
- `Benutzer.MitgliedSeit` / `Benutzer.MitgliedBis` (date, NULL) — validity period.
- Table `MitgliedAbo` (history): join/change/cancellation per user with price,
  payment reference (txn ID of the payment) and status (`aktiv`, `gekuendigt`, `abgelaufen`).
- `Konfiguration` keys: `mitglied_aktiv`, `mitglied_preis_monat`, `mitglied_preis_jahr`,
  `mitglied_rabatt_prozent`, `mitglied_vorteile` (JSON list), `mitglied_angebote` (JSON:
  name/description/discount/price/active) — all admin-maintainable.

### 2.2 Membership area (extended account page)
The account page (`?seite=account`, logged-in users only) becomes the **membership page**:
- Status card: none/member (tariff, valid until)/membership cancelled (runs until),
- Joining form (tariff choice month/year + confirmation → payment via existing
  infrastructure → active until +1 month/+1 year; subscription history in `MitgliedAbo`),
- Cancel button (anytime; tariff runs out at period end),
- Benefits list (admin-maintainable) from `mitglied_vorteile`,
- **Member special offers** (section with the admin-maintainable offers).

### 2.3 Discounted special offers (in addition to the discount framework)
- Discount framework: active members receive **15 % automatically on the ticket total**
  at checkout (seat selection AND ticket reservation), only when logged in; guests unaffected.
- Special offers: own, JSON-configurable (own name + description + price/discount),
  displayed on the **deals page** (publicly visible, with a joining teaser for
  non-members) AND on the membership card in the account.
- No intervention into voucher/combo discount logic (discounts remain separately traceable;
  member discount is calculated ONLY on the pure ticket amount share, snacks/etc. unchanged).

### 2.4 API extension (mandatory item of the order)
- New endpoint **`mitglieder`** (token as usual): delivers active/upcoming
  memberships with customer-number type, tariff, time periods, contributions (CRM/POS export);
  option `?status=alle|aktiv|gekuendigt`.
- Endpoint `benutzer` receives the columns `Mitgliedschaft`+`MitgliedBis` (GDPR-reduced
  remains: no profile data).
- `openapi.yaml` → version 1.4.0 (endpoint list + descriptions).

## 3. Acceptance criteria
1. `php -l` clean; migration idempotent (re-run changes nothing).
2. Joining (non-member→member) and cancellation work via the account page;
   payment lands as a payment record (new: without booking reference, with txn ID).
3. Active member: checkout shows the 15 % note, total sum drops accordingly.
4. Deals page shows member offers publicly (teaser for non-members).
5. API: `endpunkt=mitglieder` delivers plausible data under token protection.
6. Docs adjusted everywhere (README/current_state/docs index/AGENT/quickstart).

---

## English Summary

**Rev. 27 adds an optional membership program to CINEHAUS:**

- **Research (German cinema market):** typical models offer voluntary enrollment with
  monthly (~3–6 €) or annual (~35–60 €) fees, a fixed ticket discount, exclusive fan
  events and birthday perks; cancellation must be possible at any time. Defaults here:
  **4.90 €/month**, **49.00 €/year**, **15 % member ticket discount** — all admin-configurable.
- **Opt-in by design:** registered users are NOT members automatically; the account page
  becomes a full membership area (status card, join form choosing month/year tariff,
  cancel-anytime button, configurable benefits list). Joining charges the fee through
  the existing payment infrastructure (simulation or live gateway from Rev. 24) and is
  recorded in the new `MitgliedAbo` history table plus `Benutzer.Mitgliedschaft/MitgliedSeit/MitgliedBis`.
- **Extra-cheap specials:** member-only offers are managed as a JSON list in the
  configuration, shown publicly on the Deals page (with a join teaser for non-members)
  and inside the membership card on the account page. The 15 % discount applies
  automatically at checkout (seat booking + ticket reservation) for logged-in active
  members only, on the ticket amount alone (vouchers/combos untouched).
- **API extended (client requirement):** new read endpoint `mitglieder` (memberships,
  tariffs, periods, contributions for CRM/cash-desk export; filter `status=`), and the
  `benutzer` endpoint now includes membership columns; OpenAPI bumped to 1.4.0.
- Migration `kino/sql/rev27_mitglieder.sql` is idempotent; docs updated everywhere
  (README highlight, status chapter, index, AGENT commands, quickstart).