# MEM: Membership, Loyalty, Customer Account

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| MEM-001 | Registration | A guest creates an account with name, e-mail and password. | `register` | P1 | exists |
| MEM-002 | E-mail confirmation | A new account must confirm its e-mail address before points can be redeemed. | `mail_outbox` | P1 | new? |
| MEM-003 | Forgotten password | A link valid for 30 minutes sets a new password. The answer does not reveal whether the account exists. | `login` | P1 | new? |
| MEM-004 | Sign-in by name or e-mail | Both work for every account; names are unique. | `login.php` | P1 | partial |
| MEM-005 | Clear sign-in choice | A customer on the staff tab gets a hint to switch, without revealing account data. | `login.php` | P2 | new |
| MEM-006 | Lock notice | After too many attempts the page states the waiting time. | `login_attempts` | P2 | new |
| MEM-007 | Second factor | Members can add a one-time code to their sign-in. | `login` | P3 | new |
| MEM-008 | Sign out everywhere | A member ends all other sessions. | `session.php` | P2 | new? |
| MEM-009 | Change password | The old password is needed; the new one has at least 10 characters. | `account` | P1 | exists |
| MEM-010 | Change e-mail | The new address is confirmed before it replaces the old one. | `account` | P1 | new |
| MEM-011 | Delete account | The member starts the deletion; data with a legal retention period stays locked. | `gdpr_delete.php` | P1 | new? |
| MEM-012 | Download my data | The member downloads all personal data in a readable file. | `members` | P1 | new |
| MEM-013 | Overview page | The account opens with the next visit, points and open tasks. | `account` | P2 | new |
| MEM-014 | My bookings | Bookings are split into upcoming and past and can be searched. | `account` | P1 | partial |
| MEM-015 | Booking price | Each booking shows price, payment status and receipt. Today the list has no price. | MEM-014 | P1 | new |
| MEM-016 | Ticket in the account | The QR code of an upcoming booking opens with one tap. | `qr_ticket.php` | P1 | new? |
| MEM-017 | Book again | A past booking starts a new one with the same number of seats. | MEM-014 | P3 | new |
| MEM-018 | Receipts | Members open their invoices as PDF. | `member` | P2 | exists |
| MEM-019 | Saved payment methods | A saved method can be used at checkout through the payment provider. Today it is only a note in the profile. | `payment_info` | P2 | partial |
| MEM-020 | Offer page for non-members | A signed-in customer without membership sees benefits and price instead of an error. | `member.php` | P1 | new |
| MEM-021 | Compare memberships | Monthly and yearly membership are shown side by side. | `mitgliedschaft.php` | P2 | partial |
| MEM-022 | Join online | The membership starts after successful payment. | `subscriptions` | P1 | partial |
| MEM-023 | Cancel membership | Cancelling needs two steps and is confirmed by e-mail with the end date. | `subscriptions` | P1 | partial |
| MEM-024 | Renewal notice | Members are informed 30 days before a renewal. | `subscriptions` | P1 | new |
| MEM-025 | Automatic renewal | Renewal uses a stored payment agreement. Legal check needed. | MEM-019 | P3 | new |
| MEM-026 | Failed renewal | After a failed payment the member has 14 days to act. | MEM-025 | P3 | new |
| MEM-027 | Pause membership | A yearly membership can be paused once. | `subscriptions` | P4 | new |
| MEM-028 | Gift membership | A membership can be bought as a gift with a code. | `vouchers` | P3 | new |
| MEM-029 | Family membership | One membership covers up to 5 people with their own accounts. | `subscriptions` | P4 | new |
| MEM-030 | Company membership | An organisation manages members and pays by invoice. | `organizations` | P4 | new |
| MEM-031 | Digital member card | The card shows a QR code for the box office. | `member` | P1 | exists |
| MEM-032 | Card with short validity | The QR code changes so that a screenshot cannot be reused. | MEM-031 | P3 | new |
| MEM-033 | Member discount | The discount is applied to tickets and shown as its own line. | `members.php` | P1 | partial |
| MEM-034 | Levels | Bronze, silver, gold and platinum depend on points. | `loyalty_tiers` | P2 | exists |
| MEM-035 | Progress to next level | The page shows how many points are missing. | MEM-034 | P2 | partial? |
| MEM-036 | Level period | Levels are checked once a year with advance notice. Decision needed. | MEM-034 | P3 | new |
| MEM-037 | Earn points | Points are credited after payment, not after booking. | TIX-006 | P1 | partial |
| MEM-038 | Points after cancellation | A cancelled booking takes back its points and returns redeemed ones. | TIX-039 | P1 | new |
| MEM-039 | Points statement | Each entry shows date, reason and balance. | `loyalty_points` | P1 | partial |
| MEM-040 | One balance | The stored balance always equals the sum of all entries. A daily check reports differences. | `loyalty_points` | P1 | new |
| MEM-041 | Points expiry | Points expire by a published rule with advance notice. Decision needed. | MEM-040 | P3 | new |
| MEM-042 | Rewards | Members exchange points for rewards and get a code. | `loyalty_rewards` | P2 | exists |
| MEM-043 | Use a reward | The box office and the website accept the reward code once. | `member_rewards` | P1 | partial? |
| MEM-044 | Points for food and shop | Purchases outside tickets earn points too. | POS-025 | P3 | new |
| MEM-045 | Birthday benefit | Members get a voucher in their birthday week if they agreed. | `trigger_rules` | P3 | new |
| MEM-046 | Invite friends | Both people get points after the first visit of the new member. | MEM-037 | P3 | new |
| MEM-047 | Watch list | Members save films and remove them. | `watchlist` | P2 | exists |
| MEM-048 | Watch list message | Members are informed when a saved film gets dates. | MEM-047 | P2 | partial |
| MEM-049 | Film diary | Members record visits with rating and note. | `film_journal` | P3 | exists |
| MEM-050 | Diary entry from a visit | A visited screening is suggested as an entry. | MEM-049 | P3 | new |
| MEM-051 | Yearly review | Members see their film year as a page they can share. | MEM-049 | P4 | new |
| MEM-052 | Recommendations | The page suggests films and states the reason. | `member_profile_lib.php` | P3 | partial |
| MEM-053 | Favourite seats | Members save seats per hall. | `seat_preferences` | P2 | exists |
| MEM-054 | Access needs | Members store access needs voluntarily and can delete them at any time. | `members.accessibility` | P2 | partial |
| MEM-055 | Contact choices | E-mail, push and post can be chosen separately, with a record of the consent. | `newsletter_opt_in` | P1 | partial |
| MEM-056 | Early booking | Members can book selected films 24 hours earlier. | TIX-057 | P3 | new |
| MEM-057 | Member events | Screenings only for members are marked and protected. | `specials` | P3 | new |
| MEM-058 | Children's club | Parents manage a child profile without its own sign-in. Privacy check needed. | `members` | P4 | new |
| MEM-059 | Merge accounts | Staff merge two accounts of one person with a preview. | `admin_users` | P3 | new |
| MEM-060 | Member search for staff | Staff find members by name, number or e-mail and see level and status. | `admin_users` | P1 | partial |
