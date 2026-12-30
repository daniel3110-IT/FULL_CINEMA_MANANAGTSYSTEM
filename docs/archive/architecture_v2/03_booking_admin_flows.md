# 03 — Booking & admin flows

> Rev. 11.3 · State December 2026. Details on pages/roles: `01_system_overview.md`.
> Rev. 9: added chapter 5 (Kinobot chat with knowledge base) and chapter 6 (REST API/webhooks).
> Rev. 11.1–11.3: combo discount + combo-capability flag (A2), lounge booking lock
> (A3), film archive/delete with reference check (A7), imprint/contact data
> owner change (A1).

## 1. Seat reservation (core flow)

```mermaid
sequenceDiagram
    actor Guest
    participant P as pages/kinoprogramm·film·kombi
    participant S as pages/sitze
    participant D as db.php (mysqli)
    participant DB as MariaDB

    Guest->>P: click program/poster/tile
    P->>D: future screenings (date >= CURDATE())
    D->>DB: SELECT … JOIN Saal/Special
    P-->>Guest: slot badges (direct jump, Luxor path A)
    Guest->>S: ?auffuehrung=<ID> [&modus=kombi]
    S->>D: screening + seat grid + occupancy
    D->>DB: SELECT Platz/Sitzklasse, Res_beinh_Platz
    S-->>Guest: interactive seat plan (prices live via seats.js/combo.js)
    Guest->>S: POST (seats [, snacks, voucher code]) + CSRF
    Note over S: Server re-checks ALL:<br/>seats exist/occupied, snacks active + combo-capable,<br/>voucher open, lounge lock (only events with special)
    S->>D: BEGIN TRANSACTION
    D->>DB: INSERT Reservierung (total price, ID_Gutschein)
    D->>DB: INSERT Res_beinh_Platz (per seat)
    D->>DB: INSERT Res_position (per snack, price snapshot)
    D->>DB: UPDATE Gutschein → 'eingeloest' (only if status='offen')
    alt UNIQUE violation (1062) or voucher not open
        D-->>S: ROLLBACK
        S-->>Guest: error message (new selection needed)
    else success
        D-->>S: COMMIT
        S-->>Guest: confirmation with sum breakdown
    end
```

**Variants:**
- *Classic ticket checkout* (`reserv_ticket`): film required, price =
  quantity × `Film.Preis`, voucher optional — same logic in one
  transaction.
- *Guest mode:* seat plan visible, booking POST redirects to the login page
  (`redirect_nach_login`).
- *Lounge booking lock (Rev. 11.1/A3):* screenings in halls with
  `Saal.Typ='lounge'` are only bookable with special reference (`Auffuehrung.ID_Special`);
  regular attempts are rejected server-side with 403 + notice.
  Lounge slots without event do not appear in `kombi`/`film` lists.
- *Combo-capability flag (Rev. 11.1/A2):* snacks with `Kombifaehig=0` are disabled in the
  combo builder and rejected server-side; the combo discount
  ("X % from N items", keys `kombi_rabatt_prozent/ab`) is only calculated in the combo context
  and only from DB values.

**Manage films (Rev. 11.1/A7):** `admin_filme` now knows three actions —
archive/reactivate (`Aktiv` toggle, message in archive language), edit
incl. trailer DE/EN + PosterUrl (A4) and **permanent delete** only without
referencing `Auffuehrung` (else rejection with archive hint);
all actions audited (`film_archiviert`/`film_geloescht` via `aktiv_toggle`/
`film_loeschen`). Owner/imprint data follows A1 (source: README, imprint
switched to Max Mustermann).

## 2. Combo builder (funnel, Rev. 8 phase 2.4)

```mermaid
flowchart LR
    A["Entry: pages/combo.php\n(film + screening as direct slots)"] --> B["Seat selection: sitze?modus=kombi\n(free seats incl. couple seats)"]
    B --> C["Snacks & drinks\n(quantities, prices from DB)"]
    C --> D["Voucher code\n(server-side checked)"]
    D --> E["Total sum:\nTickets + couple surcharge\n+ snacks − voucher\n− combo discount (Rev. 11.1/A2)"]
    E --> F["One transaction:\nreservation + seats\n+ Res_position + redemption"]
```

## 3. Vouchers (lifecycle)

```mermaid
stateDiagram-v2
    [*] --> offen : customer buys (vouchers.php)\nor admin generates (admin_vouchers.php)
    offen --> eingeloest : redemption at checkout\n(transaction, status condition in UPDATE)
    offen --> gesperrt : admin blocks
    gesperrt --> offen : admin unblocks
    eingeloest --> [*] : no reversal\n(history: EingeloestAm, ID_Reservierung)
```

- Code generation: `random_int()` over a non-confusable alphabet
  (`CH-XXXXX-XXXXX`), uniqueness check via SELECT.
- Double-redemption protection: `UPDATE … WHERE Status='offen'` + transaction;
  `affected_rows !== 1` → rollback with error message.

## 4. Admin area (all routes behind `requireRolle('mgmt')`)

```mermaid
flowchart TB
    Login["Login (argon2id, rate limit: 5 failed attempts/15 min)"] --> Nav["Administration navigation (header.php)"]
    Nav --> Filme["admin_filme\nCreate/edit (incl. format,\nlanguage, premiere, trailer),\nactive toggle (soft delete)"]
    Nav --> Kinoplan["admin_kinoplan\nCreate screening (hall conflict check),\nspecial assignment, delete only without reservations"]
    Nav --> Res["admin_reservierungen\nSeat plan read-only + list\n(seats/snacks/voucher/sum)\n+ overview per user"]
    Nav --> Snacks["admin_snacks\nFull CRUD, soft delete;\nhard delete only without Res_position"]
    Nav --> Specials["admin_specials\nCreate/edit/active toggle"]
    Nav --> Gutscheine["admin_gutscheine\nGenerate codes, block/unblock,\nredemption status"]
    Nav --> Benutzer["admin_benutzer\nRoles/status (own account protected)"]
    Nav --> Gaestebuch["admin_gaestebuch\nManage reviews"]
    Nav --> KI["admin_ki\nProvider/model, emergency off ki_aktiv,\nplayground, connection test, KiLog"]
    Nav --> Wissen["admin_wissen\nWikiArtikel CRUD +\nindexing (embeddings/RAG)"]
    Nav --> API["admin_api\nREST API status, webhook targets,\ntest payload, access log"]
    Filme & Kinoplan & Snacks & Specials & Gutscheine & Benutzer & Gaestebuch & KI & Wissen & API -.-> Audit["audit() → AenderungsLog"]
```

**Server-side gatekeepers:** every admin page calls `requireRolle('mgmt')` as
its very first line; hiding menu items is never the only security boundary.

## 5. Kinobot chat with knowledge base (Rev. 9, P11/P12)

```mermaid
sequenceDiagram
    actor Visitor
    participant W as chat.js (icon bottom right, all pages)
    participant E as pages/chat_endpoint.php
    participant R as includes/rag.php
    participant KI as AI runtime (ki_endpoint)
    participant DB as MariaDB

    W->>E: GET chat_status
    E-->>W: {aktiv: ki_aktiv, csrf}
    Note over W: aktiv=0 → icon stays invisible
    Visitor->>W: click 💬+KI icon → open panel
    Visitor->>W: send question
    W->>E: POST chat_send (JSON {frage, csrf})
    E->>E: CSRF check → rate limit (20/10 min per session/account)
    E->>DB: history (last 10) + day program
    E->>R: rag_kontext(frage)
    R->>KI: /v1/embeddings (question)
    R->>DB: KiChunk similarity (cosine, PHP)
    R-->>E: top-K verified facts (or '' on failure)
    E->>KI: /v1/chat/completions (system + program + knowledge + history)
    KI-->>E: answer (+ usage → KiLog)
    E->>DB: INSERT ChatNachricht (session + ID_Benutzer)
    E-->>W: {antwort} or {fehler} (502/429/…)
```

- **Context hierarchy:** system prompt (`ki_system_prompt`) → day program →
  RAG hits (score ≥ 0.25) → history → current question. The bot should only answer from
  verified knowledge base excerpts + current program.
- **Error paths:** AI off (`ki_aktiv=0`) → 503; rate limit → 429; runtime
  down → 502 with friendly bubble; RAG failure is silent (chat without knowledge).
- **Account binding:** on login `ID_Benutzer` is persisted; history and
  rate limit then additionally apply per account.
- **Answer sources:** `chat_send` additionally delivers `quellen` (article titles
  of the RAG hits); the widget shows them as source chips under the answer.
- **Playground in the backend:** the test playground in "Administration → AI" runs
  deliberately **even with `ki_aktiv=0`** (emergency off only affects the public
  widget), so endpoint/model can be tested independently of the switch.
- **Handover "Talk to a human" (Rev. 10):** inline form in the
  widget (name/email/message) → `POST chat_kontakt` (CSRF, validation,
  spam limit 5/10 min) → `KontaktAnfrage`; moderation ("Done"/delete,
  audited) under "Administration → Guest book". Also runs with `ki_aktiv=0`.

## 6. REST API & webhooks (Rev. 9, P13/P14)

```mermaid
flowchart LR
    Ext["External system\n(ERP/CRM/POS/accounting)"] -->|"GET api/index.php?endpunkt=…\nheader X-API-Token"| Api["api/index.php"]
    Api -->|"Token = env KINO_API_TOKEN\nhash_equals"| Auth{"Auth +\nrate limit 300/min"}
    Auth -->|"401/429"| Ext
    Auth --> ApiZugriff[("ApiZugriff log")]
    Auth -->|"filme/vorstellungen/reservierungen/\numsatz/lager/benutzer"| DB[(MariaDB)]
    Buchung["Booking (web checkout/POS)"] -->|"GeaendertAm"| DB
    Cron["Cron: dev_and_test/tes_seed/webhook_cron.php"] --> DB
    Cron -->|"JSON-POST + X-Cinehaus-Signatur\n(HMAC-SHA256, env KINO_WEBHOOK_SECRET)"| Ext
    Cron --> WebhookLog[("WebhookLog")]
```

- The REST API is the **only** way for external systems to reach booking/
  program data (no direct DB access from outside); personal data only in the
  endpoint `benutzer` (GDPR: legal basis/processing agreement required).
- Webhooks run batch-like via cron (`dev_and_test/tes_seed/webhook_cron.php`, time window
  via `Konfiguration.webhook_last_run` + `Reservierung.GeaendertAm`);
  target management + test payload: **Administration → API & Sync**.