# 03 — Security & Isolation

- Auth: argon2id hashes, throttling (`LoginVersuch`), session hardening (`session_start_secure`, regenerate on login); account mode stamped into session at login.
- RBAC: roles `kunde` ⊂ `mitarbeiter` ⊂ `mgmt`; employee permission sets via `PersonalRolle`/`RolleRecht`/`MitarbeiterRolle`; every protected route guarded by `route_guard()` before output.
- Rev. 84 permissions: restaurant.manage, bar.manage, bar.preorders, floors.view/manage, talk.use, ai.manage (mgmt-only) — matrix in `dev_and_test/tests/rbac_matrix.csv`.
- CSRF on every state change; `audit()` on every write (e.g. `tischreservierung_angelegt`, `bar_vorbestellung_angelegt`, `mgmt_ai_frage`).
- Ledger isolation (D6): `RecordMode` on 8 ledger tables; exports prod-only; sim accounts force the payment simulator; env banner (dev blue / sim amber) in header, admin shell, POS.
- Management AI: endpoint management-only; context builders RBAC-gated per section; RAG chunks filtered via `WikiArtikel.Visibility` + `rag_sichtbarkeit_erlaubt()`.
- Secrets: `.env` only; `test_credentials.md` is fictional (incl. Rev. 84 dev/sim fixture entries).
