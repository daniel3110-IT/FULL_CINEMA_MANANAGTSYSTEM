# Requirements (CINEHAUS – MTZ Sulzbach flagship, Rev. 32 scope)

## 1. Functional requirements

### FR-PROG Program & formats
- FR-PROG-1 The program page lists all active films with poster, FSK, runtime,
  genres and format badges (2D/3D, IMAX, OV/OMU, LOUNGE, PREMIERE).
- FR-PROG-2 Visitors can filter the program by format chip and by day.
- Acceptance: filter chips update the list without full page reload; filters
  are reflected in the URL (`?format=imax&day=2026-12-24`) for shareability.

### FR-SEAT Live seat booking
- FR-SEAT-1 Seat maps (SVG, 9 halls) show availability refreshed at least
  every 60 s while the map page is open.
- FR-SEAT-2 Selected seats are held server-side for 5 minutes until checkout.
- Acceptance: two browsers selecting the same seat → second gets a clear,
  accessible error and refreshed map.

### FR-BOOK Booking & checkout
- FR-BOOK-1 Ticket + F&B pre-order in one checkout; pickup window selectable.
- FR-BOOK-2 Member discount (15 %) applies automatically to the ticket amount.
- FR-BOOK-3 Confirmation issues invoice/confirmation PDF and QR ticket.
- Acceptance: booking number `B-YYYY-#####`, customer `K-######`, invoice
  `RE-YYYY-#####` ranges unchanged; PDF passes §14 UStG fields.

### FR-AUTH Accounts & roles
- FR-AUTH-1 Roles: `kunde < mitarbeiter < mgmt`; staff login username-only.
- FR-AUTH-2 Password policy for seeded demo accounts per Rev. 30.3.

### FR-AI AI concierge
- FR-AI-1 Chat answers film recommendations, booking help and FAQs
  (contexts `movies|booking|faq`) using the LlmBridge provider chain.
- FR-AI-2 When no provider is reachable the UI shows a friendly fallback and
  the API returns 503 with a stable error body.
- FR-AI-3 Admin kill switch (Rev. 23/29) disables the public chat icon.

### FR-IMG Image, poster & icon generation (new, Rev. 32)
- FR-IMG-1 `php app/tools/generate_ai_images.php` generates decorative
  images/poster placeholders via the ImageBridge chain; idempotent, offline-safe.
- FR-IMG-2 Every generated asset gets a sidecar `.license.txt` (generator,
  model, license note, date).
- FR-IMG-3 Icon sprite (`sprite/icons.json`) keeps the existing generator
  contract; new icons (e.g. `wallet`, `qr`, `parking`) are reproducible.
- FR-IMG-4 AI images must not imitate real film posters; prompts are prefixed
  with an originality guard and logged.
- Acceptance: run on a machine without any local AI → still produces SVG
  placeholders, exit code 0, report lists provider per file.

### FR-LOC Location content (MTZ Sulzbach)
- FR-LOC-1 Address `Main-Taunus-Zentrum 1, 65843 Sulzbach (Taunus)` and
  parking hint appear in footer, location page and booking PDFs.
- FR-LOC-2 DE/EN strings are `__t()`-wrapped.

### FR-ADMIN Admin & operations
- FR-ADMIN-1 Admin panel gains a "System & Infrastructure" section with
  connection tests (Nextcloud, LM Studio/Ollama) – Phase 4 module.

## 2. Non-functional requirements

| ID | Requirement | Target |
|----|-------------|--------|
| NFR-1 | WCAG 2.2 AA for booking flow | Keyboard-only seat selection, visible focus, contrast ≥ 4.5:1, `aria-live` for map updates |
| NFR-2 | Performance | Program page LCP < 2.5 s on localhost; posters lazy-loaded with fixed dimensions |
| NFR-3 | Security | OWASP checklist in `docs/SECURITY_AUDIT.md`; secrets never global |
| NFR-4 | Multi-dev | Two developers can run LAMP + Docker stacks in parallel on one notebook without port/secret collisions |
| NFR-5 | Portability | Whole dev stack starts with `docker compose up` and `.env` only |

## 3. User stories (selection, with acceptance criteria)

1. **As a visitor** I filter tonight's program for IMAX + original version so
   I only see matching showtimes. *(AC: FR-PROG-2)*
2. **As a booker** I see live seat availability and keep my seat for 5 minutes
   while I add popcorn. *(AC: FR-SEAT-2, FR-BOOK-1)*
3. **As a member** my 15 % discount is applied and shown as a separate line.
   *(AC: FR-BOOK-2)*
4. **As a visitor** I ask the concierge "What runs tonight in Sulzbach with
   Dolby Atmos?" and get real showtime data, not hallucinations.
   *(AC: FR-AI-1; system prompt injects program data)*
5. **As a developer** I generate consistent placeholder art for the deals page
   without a GPU, and get real AI art when ComfyUI runs locally.
   *(AC: FR-IMG-1..4)*
6. **As an admin** I test from the panel whether Nextcloud and the
   local LLM are reachable before a demo. *(AC: FR-ADMIN-1)*

## 4. Out of scope (this revision)

- Native mobile apps / wallet passes beyond QR deep links.
- Real payment gateway certification (simulation mode remains default).
- DB schema rename to English (mapping only, see CHANGELOG §4).