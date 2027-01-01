# WEB: Public Website and Programme

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| WEB-001 | One brand name | Public pages, e-mails and receipts say CineHouse; `cinehaus` stays the technical name (ADR-Rev84-04). Today both names appear. | `header.php` | P1 | partial |
| WEB-002 | Page titles per language | Titles follow the chosen language. Today German pages are titled Reservation, Vouchers or SeatingChart. | `route_metadata.php` | P1 | partial |
| WEB-003 | Complete translation | No page shows German text when English is chosen. A check lists missing texts. | `i18n.php` | P1 | partial |
| WEB-004 | Language kept | The chosen language stays active on all pages and after sign-in. | `i18n.php` | P1 | partial? |
| WEB-005 | Wider layout | On a 1920 pixel screen the content uses at least 1200 pixels. Today it is about 825. | `cinehouse.css` | P2 | new |
| WEB-006 | Clear main menu | The menu has at most 7 entries, is aligned with the logo and marks the current page. | `header_nav.php` | P1 | partial |
| WEB-007 | Ticket button in the menu | A ticket button is visible on every page without scrolling. | WEB-006 | P1 | new |
| WEB-008 | Mobile menu | The menu opens on phones, closes with Escape and keeps the focus inside. | `header_nav.php` | P1 | partial? |
| WEB-009 | Small consent dialog | The dialog covers at most a quarter of a phone screen; accept and reject look equal. | `consent.js` | P1 | partial |
| WEB-010 | Consent in English | The dialog follows the page language. | `consent.js` | P1 | new |
| WEB-011 | Change consent later | A footer link opens the choice again. | `consent.js` | P1 | new |
| WEB-012 | Only used categories | The dialog lists only categories that the site really uses. | `consent.js` | P2 | new |
| WEB-013 | Highlight film | The first screen shows one film with picture, age rating and ticket button. | `home` | P1 | exists |
| WEB-014 | Several highlights | Staff choose and order up to 5 highlights; guests switch them by hand. | WEB-013 | P2 | new |
| WEB-015 | Today at the top | The home page shows the next screenings of today without opening anything. | `home` | P1 | partial |
| WEB-016 | Quick filters | Today, tomorrow, weekend, evening and original version open the filtered programme. | `home` | P1 | exists |
| WEB-017 | Programme by day | The programme shows one day at a time with a date bar. | `program` | P1 | partial |
| WEB-018 | Programme by film | Guests switch between a view by time and a view by film. | `program` | P2 | new? |
| WEB-019 | Programme filters | Filters for time, format, language and age rating can be combined. | `program_filter.js` | P1 | exists |
| WEB-020 | Filters in the address | A filtered view can be shared as a link. | `program` | P2 | partial |
| WEB-021 | Weekly programme as PDF | The week can be printed on one page. | `program` | P3 | new |
| WEB-022 | Page weight | The programme page has fewer than 300 links in its first view. The audit counted 1,831. | `program` | P1 | new |
| WEB-023 | Combo page with date choice | The combo page shows one day at a time. The audit counted 16,250 links. | `combo.php` | P1 | new |
| WEB-024 | Readable screening buttons | Time, hall and event name do not break inside words. | `combo.php` | P1 | new |
| WEB-025 | Film page | The page shows description, cast, length, age rating, trailer and all dates. | `film` | P1 | partial |
| WEB-026 | Trailer after consent | An external trailer loads only after the guest agrees. | `films.trailer_url` | P2 | new |
| WEB-027 | Similar films | The film page suggests up to 4 films of the same genre. | `films.genre` | P3 | new? |
| WEB-028 | Content notes | The film page explains the reason for the age rating if known. | `films` | P2 | new |
| WEB-029 | Coming soon | Films without dates have their own list with the start date. | `films.premiere_date` | P2 | partial? |
| WEB-030 | Reminder for a film | Guests are informed when tickets for a film go on sale. | `watchlist.notify` | P2 | partial |
| WEB-031 | Film search | The search finds films by title, person and genre and tolerates small typing errors. | `archive` | P2 | partial |
| WEB-032 | Helpful empty results | A search without results suggests other days or films. | WEB-031 | P2 | partial |
| WEB-033 | Missing screening number | Opening the film or seat page without a number leads to the programme. | `seats.php` | P2 | new |
| WEB-034 | Error page | The 404 page is available in both languages and offers search and programme. | `dispatch.php` | P2 | partial |
| WEB-035 | Archive and classics | Guests browse classics by decade, genre and director. | `archive` | P3 | exists |
| WEB-036 | Film series | A series has its own page with all dates. | `film_collections` | P3 | new |
| WEB-037 | Events and specials | Each special has a page with dates, price and booking. | `specials` | P2 | partial |
| WEB-038 | Premiere page | Premieres show guests, schedule and dress code. | WEB-037 | P3 | new |
| WEB-039 | Prices page | One page lists all ticket prices, surcharges and discounts. | `pricing_rules` | P1 | new? |
| WEB-040 | Hall pages | Each hall has a page with picture, seats, sound and accessibility. | `galerie` | P2 | partial |
| WEB-041 | Directions | The page shows address, public transport, parking and a link to a map service. | `facility` | P1 | partial? |
| WEB-042 | Visitor map | Guests find halls, toilets and food on the floor plan. | `galerie` | P2 | exists |
| WEB-043 | Route to the hall | The ticket links to the map with the hall marked. | WEB-042 | P3 | new |
| WEB-044 | Opening hours | Hours depend on the first and last screening and show exceptions. | `configurations` | P2 | partial |
| WEB-045 | Notices | Staff publish a notice with start and end, shown on top of every page. | `in_app_banners` | P1 | new? |
| WEB-046 | News | News articles exist in both languages with a date and picture. | `news` | P2 | exists |
| WEB-047 | News feed | News are available as RSS. | `news_rss` | P3 | exists |
| WEB-048 | Newsletter sign-up | Sign-up needs confirmation by e-mail; every issue has an unsubscribe link. | `newsletter_subscribers` | P2 | partial |
| WEB-049 | Questions and answers | The FAQ has a search and groups. | `faq` | P2 | exists |
| WEB-050 | Contact form | Requests get a number and a confirmation; staff see open requests. | `contact_requests` | P1 | partial |
| WEB-051 | Reviews | Guests write reviews; staff approve them before publication. | `reviews` | P2 | partial? |
| WEB-052 | Reviews per film | A review belongs to a film and shows stars. | WEB-051 | P3 | new |
| WEB-053 | Advertising areas | Ads appear in fixed areas, are labelled and can be switched off. | `marketing_web_ads.php` | P2 | partial |
| WEB-054 | Search engine data | Screenings carry structured data and pass a validator. | `program` | P2 | new? |
| WEB-055 | Site map and language links | A site map lists public pages and links both languages. | `i18n.php` | P2 | new? |
| WEB-056 | Preview when sharing | Shared links show film picture, title and date. | `film` | P2 | new? |
| WEB-057 | Picture sizes | Posters load in the size needed, with reserved space. | `poster.php` | P1 | partial |
| WEB-058 | Loading speed | On a mid-range phone the main content appears within 2.5 seconds for 75 percent of visits. | all pages | P1 | new |
| WEB-059 | Install on the phone | The site can be added to the home screen and shows saved tickets offline. | TIX-033 | P4 | new |
| WEB-060 | Jobs page | Open positions are listed with a contact. | `news` | P4 | new |
