# MKT: Marketing, Campaigns, Advertising

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point. Consent and advertising rules need legal advice.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| MKT-001 | One marketing page | Campaigns, ads, social posts, e-mail and codes are tabs of one page. | `admin_marketing` | P2 | partial |
| MKT-002 | Campaign record | A campaign has a goal, period, budget and responsible person. | `marketing_campaigns` | P2 | partial |
| MKT-003 | Edit and delete | Campaigns, ads and codes can be changed and archived after creation. | `admin_campaigns` | P1 | partial? |
| MKT-004 | Campaign status | Only allowed status changes are possible, and the dates are checked. | `marketing_campaigns.status` | P2 | partial |
| MKT-005 | Campaign calendar | All measures are shown in one calendar with the film starts. | MKT-002 | P2 | new |
| MKT-006 | Copy a campaign | A past campaign is the start for a new one. | MKT-002 | P3 | new |
| MKT-007 | Approval | A second person approves before publication. | MKT-002 | P3 | new |
| MKT-008 | Ads on the home page | Active web ads appear in a fixed area. The function exists but no page calls it. | `renderMarketingAds()` | P2 | partial |
| MKT-009 | Ad label | Every ad is marked as advertising in both languages. | MKT-008 | P1 | partial? |
| MKT-010 | Ad areas | Areas have a name, shape and maximum file size. | `ad_slots` | P2 | partial |
| MKT-011 | Ad schedule | Ads run on chosen days and hours. | `dayparting_schedules` | P2 | partial? |
| MKT-012 | Ad file check | A missing or unsuitable file is refused when saving. | `marketing_ads.media_path` | P1 | new |
| MKT-013 | Ad preview | Staff see the ad in its area before saving. | MKT-010 | P2 | new |
| MKT-014 | Views and clicks | Views and clicks are counted per ad and day. | `campaign_analytics` | P2 | partial |
| MKT-015 | Honest counting | Visits by staff and known robots are not counted. | MKT-014 | P3 | new |
| MKT-016 | Frequency limit | One visitor sees the same ad only a few times per day, without personal tracking. | MKT-014 | P4 | new |
| MKT-017 | Sponsor contracts | A contract links a sponsor, area, period and price. | `sponsor_contracts` | P2 | partial |
| MKT-018 | Sponsor report | The sponsor gets a report with displays and period. | SIG-040 | P3 | new |
| MKT-019 | Cinema advertising | Ads before the film are planned per film and hall. | CTL-033 | P2 | new |
| MKT-020 | Ad price list | Prices per area and week are stored. | MKT-010 | P3 | new |
| MKT-021 | Promo code record | A code has type, value, period and limit. | `promo_codes` | P1 | exists |
| MKT-022 | Code works at checkout | Codes are accepted on the website and at the till. The check function has no caller today. | TIX-018 | P1 | partial |
| MKT-023 | Code counter | Each use increases the counter in the same step as the booking. | `promo_codes.usage_count` | P1 | new |
| MKT-024 | Code per person | A code can be limited to one use per person. | MKT-023 | P2 | new |
| MKT-025 | Code conditions | A code applies to chosen films, days or ticket types. | `target_genre` | P2 | partial |
| MKT-026 | Many codes at once | Staff create a batch and export it. | `marketing_generate_promo_code()` | P2 | partial |
| MKT-027 | Two for one | The cheaper ticket is free. | MKT-025 | P2 | new |
| MKT-028 | Code report | Uses, revenue and discount are shown per code. | MKT-023 | P2 | new |
| MKT-029 | Newsletter list | Staff see confirmed, open and ended subscriptions. | `newsletter_subscribers` | P2 | partial |
| MKT-030 | Consent record | Time, source and text of the consent are stored. | MKT-029 | P1 | partial |
| MKT-031 | Unsubscribe link | Every e-mail has a working link without sign-in. | MKT-029 | P1 | new? |
| MKT-032 | E-mail editor | Staff build an e-mail from film blocks. | `email_campaigns` | P2 | partial |
| MKT-033 | Test e-mail | A test is sent to the own address. | MKT-032 | P1 | new? |
| MKT-034 | Send in portions | Large mailings are sent in portions and can be stopped. | `mail_outbox` | P2 | new |
| MKT-035 | Undeliverable addresses | Addresses that fail repeatedly are paused. | MKT-029 | P2 | new |
| MKT-036 | Groups of recipients | Groups are formed by interest, place or level, only with consent. | `member_preferences` | P2 | partial |
| MKT-037 | Weekly programme | The programme e-mail is filled from the schedule. | MKT-032 | P2 | partial |
| MKT-038 | Opening rate | Opening and clicks are measured only with consent. | MKT-030 | P3 | partial |
| MKT-039 | Social posts | Posts are planned with text, picture and time. | `social_posts` | P2 | partial |
| MKT-040 | Post export | Text and picture can be downloaded for manual posting. | MKT-039 | P2 | new |
| MKT-041 | Direct posting | Posts are sent to connected accounts. Provider terms must be checked. | MKT-039 | P4 | new |
| MKT-042 | Messenger news | Messages go only to people who agreed. | `messenger_broadcasts` | P3 | partial |
| MKT-043 | Event package | For an event the system prepares poster, post and e-mail together. | `event_marketing_links` | P2 | partial |
| MKT-044 | Poster templates | Posters are made from templates with film data. | `document_templates` | P2 | partial |
| MKT-045 | Print files | Print files have the correct size and edge. | MKT-044 | P3 | new |
| MKT-046 | QR code for campaigns | A real QR code leads to a campaign page. | `utm_links` | P2 | partial |
| MKT-047 | Source of visits | Visits are assigned to campaigns without personal data. | MKT-046 | P2 | partial |
| MKT-048 | Comparison test | Two versions are compared; the result is shown only with enough data. | `ab_tests` | P4 | partial |
| MKT-049 | Birthday message | Members get a message in their birthday week if they agreed. | MEM-045 | P3 | partial |
| MKT-050 | After the visit | Guests are asked for feedback one day later if they agreed. | `trigger_rules` | P3 | partial |
| MKT-051 | Unfinished booking | A reminder is sent only if the guest agreed before. Legal check needed. | TIX-009 | P4 | new |
| MKT-052 | Press area | Press texts and pictures can be downloaded. | `press_kits` | P3 | partial |
| MKT-053 | Picture rights | Each picture stores source, licence and end date. | PRG-007 | P1 | new |
| MKT-054 | Media library | Pictures are searched by film, type and size. | `app/media` | P2 | partial |
| MKT-055 | One mascot | Lynx or owl is chosen, and all files follow. Decision needed. | `mascot_assets` | P2 | partial |
| MKT-056 | Brand guide | Logo, colours, type and tone are shown on one page. | `tokens.css` | P2 | partial |
| MKT-057 | Competitions | A competition has rules, an end and a draw with a record. | new | P4 | new |
| MKT-058 | Partner offers | Partners are listed with their offer and period. | `organizations` | P3 | new |
| MKT-059 | Campaign result | Cost, uses and revenue are compared per campaign. | MKT-028 | P2 | new |
| MKT-060 | Simulation marked | Simulated numbers are never mixed with real ones. | `marketing_simulation.php` | P1 | partial |
