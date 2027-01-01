# ACC: Accessibility

Fields and priorities: see `../01-conventions.md`. Target: WCAG 2.2 level A and AA. The number in
brackets is the success criterion. The law (BFSG, section 1) names services in electronic commerce
and certain self-service terminals; whether and how it applies here needs legal advice. No
accessibility test was run for this list, so every state is an assumption until the first audit.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| ACC-001 | First audit | Ten main pages are tested by tool, keyboard and screen reader. Results are stored. | all pages | P1 | new |
| ACC-002 | Automatic check | Each release runs an automatic check on 20 pages. | ACC-001 | P1 | new |
| ACC-003 | Skip link | The first Tab press offers a jump to the content (2.4.1). | `header.php` | P1 | partial? |
| ACC-004 | Visible focus | The focus is clearly visible on every control (2.4.7). | `tokens.css` | P1 | partial? |
| ACC-005 | Focus not covered | Fixed bars and the consent dialog do not hide the focus (2.4.11). | `consent.js` | P1 | new? |
| ACC-006 | Keyboard only | Every function works without a mouse (2.1.1). | all pages | P1 | partial? |
| ACC-007 | No trap | The focus can leave every menu and dialog (2.1.2). | `mgmt_nav.js` | P1 | partial? |
| ACC-008 | Logical order | The focus follows the visible order (2.4.3). | all pages | P1 | new? |
| ACC-009 | Headings | Each page has one main heading and a logical outline (1.3.1). | views | P1 | partial? |
| ACC-010 | Page areas | Header, navigation, main part and footer are marked (1.3.1). | `header.php` | P1 | partial |
| ACC-011 | Picture texts | Pictures have a text or are marked as decoration (1.1.1). | views | P1 | partial? |
| ACC-012 | Icon buttons | Buttons with only an icon have a name (4.1.2). | views | P1 | partial? |
| ACC-013 | Text contrast | Normal text has at least 4.5 to 1 (1.4.3). | `tokens.css` | P1 | partial? |
| ACC-014 | Control contrast | Borders and symbols have at least 3 to 1 (1.4.11). | `tokens.css` | P1 | partial? |
| ACC-015 | Gradient buttons | Text on the gradient is readable at both ends (1.4.3). | `tokens.css` | P1 | new? |
| ACC-016 | Not by colour alone | States also have a symbol or word (1.4.1). | views | P1 | partial? |
| ACC-017 | Text at 200 percent | Nothing is lost when text is enlarged (1.4.4). | all pages | P1 | new? |
| ACC-018 | Narrow screens | At 320 pixels no side scrolling is needed, except for plans and tables (1.4.10). | all pages | P1 | new? |
| ACC-019 | Text spacing | Larger spacing does not cut off text (1.4.12). | CSS | P2 | new? |
| ACC-020 | Target size | Controls are at least 24 by 24 pixels or have enough space (2.5.8). | CSS | P1 | new? |
| ACC-021 | Dragging | Every drag function also works with buttons (2.5.7). | PRG-016 | P1 | new |
| ACC-022 | Hover content | Extra content can be closed and stays while it is read (1.4.13). | views | P2 | new? |
| ACC-023 | Less movement | Movement is reduced when the system asks for it. | `reveal.js` | P2 | partial? |
| ACC-024 | Stop movement | Moving content can be paused (2.2.2). | SIG-025 | P1 | new? |
| ACC-025 | Form labels | Every field has a visible label (3.3.2). | views | P1 | partial? |
| ACC-026 | Error at the field | The error names the field and the reason (3.3.1). | views | P1 | new? |
| ACC-027 | Help with errors | The message says how to correct it (3.3.3). | views | P1 | new? |
| ACC-028 | Check before payment | The guest checks and corrects everything before paying (3.3.4). | TIX-014 | P1 | new |
| ACC-029 | Auto-fill | Name, e-mail and address can be filled in by the browser (1.3.5). | views | P1 | new? |
| ACC-030 | No repeated input | Data entered once is offered again (3.3.7). | TIX-031 | P2 | new? |
| ACC-031 | Sign-in without puzzles | Passwords can be pasted, and no puzzle is needed (3.3.8). | `login` | P1 | partial? |
| ACC-032 | Time limits | The seat hold can be extended (2.2.1). | TIX-004 | P1 | new |
| ACC-033 | Status messages | Results are announced without moving the focus (4.1.3). | `ch_page_feedback()` | P1 | partial |
| ACC-034 | Language of the page | The language is set correctly (3.1.1). | `header.php` | P1 | partial? |
| ACC-035 | Language of parts | Film titles in other languages are marked (3.1.2). | `films` | P3 | new |
| ACC-036 | Page titles | Each page has its own clear title (2.4.2). | WEB-002 | P1 | partial |
| ACC-037 | Clear links | Link texts make sense on their own (2.4.4). | views | P2 | partial? |
| ACC-038 | Same place for help | Help is in the same place on every page (3.2.6). | footer | P1 | new? |
| ACC-039 | Same names | The same function has the same name everywhere (3.2.4). | views | P2 | partial? |
| ACC-040 | No surprise | Choosing a value does not change the page without notice (3.2.2). | views | P1 | new? |
| ACC-041 | Tabs | Tabs work with arrow keys and name the active tab. The staff menu has no arrow keys yet. | `mgmt_meganav.php` | P1 | partial |
| ACC-042 | Dialogs | Dialogs keep the focus and return it after closing. | `profile_modal.js` | P1 | partial? |
| ACC-043 | Menus | Open and closed menus are announced. | `header_nav.php` | P1 | partial? |
| ACC-044 | Tables | Column and row headings are marked. | views | P1 | partial? |
| ACC-045 | Charts | Each chart has a table with the same data. | FIN-044 | P1 | new? |
| ACC-046 | Seat plan | The seat plan is usable by screen reader and as a list. | TIX-027 | P1 | partial |
| ACC-047 | Floor plan | The plan has a text version. | FAC-040 | P1 | new |
| ACC-048 | Consent dialog | The dialog is announced and can be used by keyboard first. | `consent.js` | P1 | partial |
| ACC-049 | Videos | Videos have captions (1.2.2). | WEB-026 | P2 | new |
| ACC-050 | PDF files | Tickets and receipts have marked text, or the same content exists as a page. | `pdf.php` | P2 | new |
| ACC-051 | E-mails | E-mails are readable without pictures and have a text version. | `mail.php` | P2 | partial? |
| ACC-052 | Kiosk | The kiosk has large text, contrast and a reachable layout. | POS-053 | P1 | new |
| ACC-053 | Till for staff | The till works with keyboard and enlarged text. | POS-059 | P2 | new |
| ACC-054 | Accessible cinema | A page lists lifts, toilets, wheelchair spaces and hearing support per hall. | WEB-040 | P1 | partial? |
| ACC-055 | Filter for access | Guests filter screenings with captions, audio description or hearing support. | WEB-019 | P1 | new |
| ACC-056 | Calm screenings | Screenings with lower volume and more light are marked. | PRG-035 | P3 | new |
| ACC-057 | Plain language | The main information exists in plain language. | `accessibility` | P2 | new |
| ACC-058 | Statement | The statement names known problems and the date of the test. | `accessibility` | P1 | partial |
| ACC-059 | Report a barrier | Guests report a barrier and get an answer. | ACC-058 | P1 | new? |
| ACC-060 | Test with users | People with disabilities test the booking once a year. | ACC-001 | P2 | new |
