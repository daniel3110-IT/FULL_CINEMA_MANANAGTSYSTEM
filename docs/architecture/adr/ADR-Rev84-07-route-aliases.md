# ADR-Rev84-07 — Query routes + alias map (D7)

- **Status:** Accepted (2026-12-24)
- **Decision:** public pages use enum routes `?seite=gastronomie` / `?seite=bar` plus legacy-alias entries `restaurant`, `lounge-bar` (router has no RewriteRules).
- **Consequence:** consistent with the existing router (same pattern as `gruppenkino`); literal path URLs intentionally not introduced.
