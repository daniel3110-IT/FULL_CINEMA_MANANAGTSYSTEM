# SIG: Digital Signage

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| SIG-001 | One pairing process | All displays are paired the same way. Today `signage_screens` and `devices` each have their own process. | `devices` | P1 | partial |
| SIG-002 | Pairing page design | The page uses the dark brand design and large text. The audit shows black text on white. | `display` | P2 | partial |
| SIG-003 | Pairing by QR code | Staff scan a code on the display and confirm it on the phone. | SIG-001 | P3 | new |
| SIG-004 | Limit for new displays | The open pairing address accepts only a few requests per minute, and unused entries are removed after a day. | `pair_init` | P1 | new |
| SIG-005 | Display list | Staff see name, place, state and last contact of every display. | `admin_display_config` | P1 | exists |
| SIG-006 | Display picture | The list shows what a display is showing now. | SIG-005 | P2 | new |
| SIG-007 | Display offline | A display without contact for 5 minutes is reported. | `devices.last_seen_at` | P1 | partial |
| SIG-008 | Restart from a distance | Staff reload a display from the office. | `sync_version` | P2 | partial |
| SIG-009 | Groups | Displays are grouped by place and changed together. | `signage_screens` | P2 | new |
| SIG-010 | Replace a display | A new device takes over the settings of a broken one. | `devices` | P2 | new |
| SIG-011 | Foyer view | The next screenings are shown with poster, hall and time. | `FOYER_SPLIT` | P1 | exists |
| SIG-012 | Box office view | Screenings are sorted by hall with age rating and end. | `BOX_OFFICE_COLS` | P1 | exists |
| SIG-013 | Door view | The door shows the current film and the admission state. | `AUDITORIUM_DOOR` | P1 | exists |
| SIG-014 | Snack board | Prices and sold-out items are shown. | `CONCESSION_BOARD` | P1 | exists |
| SIG-015 | Restaurant board | The menu of the day is shown with allergens. | `menu_plans` | P2 | new |
| SIG-016 | Film titles in German | German displays show German titles. Today the English title is used whenever one exists. | `pd_title()` | P1 | partial |
| SIG-017 | Two languages | A display can alternate between German and English. | SIG-016 | P2 | new |
| SIG-018 | Free seats | The display shows free, few or sold out in words. | `traffic` | P2 | partial |
| SIG-019 | Past screenings | Started screenings disappear after the set time. | `grace_period_min` | P1 | exists |
| SIG-020 | After midnight | Late screenings stay visible after the change of day. | `api_public_display.php` | P2 | new |
| SIG-021 | Tomorrow | After the last start the programme of the next day appears. | SIG-011 | P2 | new |
| SIG-022 | Delayed start | A delay is shown with the new time. | CTL-022 | P1 | new |
| SIG-023 | Cancelled screening | A cancelled screening is crossed out with a note. | TIX-043 | P1 | new |
| SIG-024 | Direction arrows | Door signs show the way to the hall. | `facility_rooms` | P3 | new |
| SIG-025 | Ticker | A short text runs at the bottom and can be paused. | `ticker_text` | P2 | partial |
| SIG-026 | Playlist | Staff order pictures and videos with duration. | `signage_playlist_items` | P1 | exists |
| SIG-027 | Playlist per display | Each display can have its own list. | `signage_screen_playlists` | P1 | exists |
| SIG-028 | Times of day | Entries run only at set times. | `daily_start_time` | P2 | exists |
| SIG-029 | Start and end date | Entries start and end by themselves. | `active_from` | P1 | exists |
| SIG-030 | Weekdays | Entries can be limited to weekdays. | `dayparting_schedules` | P2 | new? |
| SIG-031 | Preview | Staff see the result for a display and time before saving. | `admin_signage` | P1 | partial? |
| SIG-032 | Sequence by dragging | Entries are moved by dragging or with buttons. | SIG-026 | P2 | new? |
| SIG-033 | File check | Missing or unsuitable files are refused when saving. | `signage_playlist_items` | P1 | new |
| SIG-034 | Broken entry | A file that fails to load is skipped and reported. | `display_engine.js` | P1 | new |
| SIG-035 | Video length | A video plays to its end instead of being cut. | `display_engine.js` | P2 | new |
| SIG-036 | Own video files | Videos come from the local server instead of an external platform. | `display_engine.js` | P2 | partial |
| SIG-037 | Advertising share | Staff set how much of an hour is advertising. | `marketing_ads` | P2 | new |
| SIG-038 | Advertising by place | An advertisement runs only on chosen displays. Today all banners run on all displays. | `assign_location_ids` | P2 | partial |
| SIG-039 | Youth protection | Alcohol advertising is limited by time and place. Legal check needed. | PRG-024 | P1 | new |
| SIG-040 | Proof of display | Each advertisement is counted per display and day. | `campaign_analytics` | P2 | new |
| SIG-041 | Templates | Staff fill a template with text and picture. | `brand_craft_assets` | P2 | partial |
| SIG-042 | Brand colours only | Templates use the brand colours and fonts. | `tokens.css` | P2 | new |
| SIG-043 | Emergency message | One message covers all displays within 5 seconds. | CTL-019 | P1 | new |
| SIG-044 | Emergency texts stored | Prepared messages work without a network. | SIG-043 | P1 | new |
| SIG-045 | Offline display | Without a network the last programme stays visible with a note. | `display_engine.js` | P1 | exists |
| SIG-046 | Stored files | Pictures and videos stay available offline, not only the data. | SIG-045 | P2 | new |
| SIG-047 | Old data | Data older than 12 hours is no longer shown as current. | SIG-045 | P1 | new |
| SIG-048 | Portrait and landscape | Each view works in both directions. | `orientation` | P1 | partial |
| SIG-049 | Large walls | The foyer wall in 21:9 has its own layout. | `ad_slots` | P3 | new |
| SIG-050 | Readable from a distance | Times can be read from 5 metres on a 55-inch display. | `display.css` | P2 | new |
| SIG-051 | Calm movement | No effect flashes more than three times per second. | `display.css` | P1 | new? |
| SIG-052 | Screen protection | Fixed elements move slightly to protect the display. | `display_engine.js` | P3 | new |
| SIG-053 | Night mode | Displays switch off outside opening hours. | `configurations` | P2 | new |
| SIG-054 | Brightness | Brightness follows the time of day if the device supports it. | SIG-053 | P4 | new |
| SIG-055 | Order number display | Finished food orders are shown by number. | GAS-034 | P3 | new |
| SIG-056 | Event display | A rented hall shows the name of the customer event. | PRG-036 | P3 | new |
| SIG-057 | Touch guide | Guests search film, hall and way on a touch display. | `galerie` | P3 | partial |
| SIG-058 | Member message | Displays show the benefits of membership at chosen times. | SIG-026 | P4 | new |
| SIG-059 | Programme on other websites | Partners embed the programme with a short code. | `web_promos` | P4 | partial |
| SIG-060 | Display report | A monthly report lists downtime per display. | SIG-007 | P3 | new |
