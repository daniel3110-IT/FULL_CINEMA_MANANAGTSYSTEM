# GAS: Restaurant, Bar, Snacks, Kitchen

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| GAS-001 | Menu page | Guests see food and drinks by category with price and description. | `gastronomie` | P1 | exists |
| GAS-002 | Allergens | Every item lists its allergens; items without an entry are reported to staff. | `menu_items.allergens` | P1 | partial |
| GAS-003 | Diet filter | Guests filter vegetarian, vegan and gluten-free items. | `menu_items.dietary` | P2 | partial? |
| GAS-004 | Menu in English | Name and description exist in both languages; gaps are listed. | `menu_items.name_en` | P1 | partial |
| GAS-005 | Item pictures | Each item has one picture in the same style, or a neutral placeholder. | `menu_items` | P2 | new? |
| GAS-006 | Sold out today | Staff mark an item as sold out; it disappears from web, kiosk and box office within 10 seconds. | `menu_items.is_active` | P1 | new |
| GAS-007 | Serving times | Breakfast, lunch and evening menus change at set times. | `menu_plans` | P2 | partial |
| GAS-008 | Menu for a film | A menu can belong to a film and is offered with its tickets. | `menu_plans.film_id` | P3 | partial |
| GAS-009 | Price change with date | A new price starts on a chosen day; old receipts keep the old price. | `menu_items.price` | P2 | new |
| GAS-010 | Printed menu | The current menu is available as PDF in both languages. | `pdf.php` | P2 | new |
| GAS-011 | QR menu at the table | A code at the table opens the menu with the table number. | `dining_tables` | P2 | new |
| GAS-012 | Order at the table | Guests order from the table; the order reaches the kitchen with the table number. | GAS-011 | P3 | new |
| GAS-013 | Order at the seat | Guests in selected halls order to their seat until a set time. | `menu_items.in_seat` | P3 | partial |
| GAS-014 | Table booking online | Guests book a table with date, time and number of people. | `table_reservations` | P1 | partial? |
| GAS-015 | Table with film | The booking proposes a table time that fits the film. | `table_reservations.screening_id` | P2 | partial? |
| GAS-016 | Table confirmation | Guests get an e-mail and can cancel by link. | `mail_outbox` | P1 | new? |
| GAS-017 | No-show | Staff mark missing guests; the table is free after 15 minutes. | `table_reservations.status` | P2 | new |
| GAS-018 | Table overlap check | One table cannot be booked twice for the same time. | `table_reservations` | P1 | partial? |
| GAS-019 | Join tables | Staff join tables for a group and separate them later. | `dining_tables` | P2 | new |
| GAS-020 | Floor view | Staff see each table as free, reserved, occupied or paying. | `gastro_floor.php` | P1 | exists |
| GAS-021 | Time at the table | The floor view shows how long a table is occupied. | GAS-020 | P3 | new? |
| GAS-022 | Edit the floor | Staff move tables on the plan and save the layout. | `dining_tables` | P3 | new |
| GAS-023 | Kitchen display | New orders appear within 5 seconds with a sound. | `gastro_kds.php` | P1 | partial |
| GAS-024 | Order steps | The kitchen moves an order from new to preparing to ready. | `gastro_orders.status` | P1 | exists |
| GAS-025 | Recall an order | A finished order can be called back. | `gastro_kds.php` | P2 | exists |
| GAS-026 | Stations | Kitchen and bar see only their own items. | `gastro_orders` | P1 | partial? |
| GAS-027 | Courses | Starter, main course and dessert are released one after another. | `_pos_restaurant.php` | P2 | partial |
| GAS-028 | Order age | Orders older than a set limit change symbol and colour. | `gastro_orders.created_at` | P2 | partial? |
| GAS-029 | Order before the film | Orders show the film start, and urgent ones move up. | `screenings` | P2 | new |
| GAS-030 | Special wishes | Notes such as no onions are shown clearly on the kitchen display. | `items_json` | P1 | partial |
| GAS-031 | Allergy notice | An allergy note must be confirmed by the kitchen. | GAS-030 | P1 | new |
| GAS-032 | Kitchen printer | Orders can also be printed, and are printed when the display fails. | POS-036 | P2 | new |
| GAS-033 | Ready message | Service staff are informed when an order is ready. | GAS-024 | P2 | new |
| GAS-034 | Pick-up screen | Guests see the numbers of finished orders. | `signage_screens` | P3 | new |
| GAS-035 | Bar pre-order | Guests order drinks for a pick-up time. | `bar_preorders` | P2 | exists |
| GAS-036 | Pick-up code | Each pre-order has a short code for the counter. | `gastro_control_pickup_code()` | P2 | exists |
| GAS-037 | Pre-order payment | A pre-order can be paid online and is marked as paid. | `payments` | P2 | new |
| GAS-038 | Late pick-up | Pre-orders waiting 15 minutes or longer are marked. | `gastro_control_preorders()` | P2 | exists |
| GAS-039 | Interval order | Guests order for the break and find the order at a marked place. | GAS-035 | P3 | new |
| GAS-040 | Age check for alcohol | Alcohol orders require a check at pick-up, which staff confirm. | `bar_drinks.abv` | P1 | new |
| GAS-041 | Open bar tab | A guest keeps an open bill at the bar until payment. | `gastro_orders` | P2 | new |
| GAS-042 | Split the bill | A bill is split by item, by person or equally. | POS-023 | P2 | new |
| GAS-043 | Move the bill | Staff move items or a whole bill to another table. | GAS-041 | P2 | new |
| GAS-044 | Hand-over to the till | A table bill opens at the till with all items. | `gastro_pos_handoff_api` | P1 | exists |
| GAS-045 | Eat in or take away | The choice is stored per order because tax can depend on it. | POS-005 | P1 | new |
| GAS-046 | Recipes | Each dish has ingredients with quantity and cost. | `gastro_recipes` | P2 | exists |
| GAS-047 | Margin | Dishes below 30 percent margin are marked. | `gastro_control_inventory()` | P2 | exists |
| GAS-048 | Stock reduction | A sale reduces the stock according to the recipe. | `gastro_stock` | P2 | new? |
| GAS-049 | Low stock | Items below their limit are listed as low or critical. | `gastro_stock` | P1 | exists |
| GAS-050 | Goods received | Staff record deliveries with quantity, price and date. | `gastro_stock.last_restock_at` | P2 | partial |
| GAS-051 | Order list | The system proposes an order list from stock and forecast. | GAS-049 | P3 | new |
| GAS-052 | Suppliers | Suppliers are stored with contact, items and prices. | `organizations` | P3 | new |
| GAS-053 | Stocktake | Staff count stock on a tablet; differences are shown before saving. | `gastro_stock` | P2 | new |
| GAS-054 | Waste record | Thrown-away goods are recorded with reason and value. | GAS-048 | P2 | new |
| GAS-055 | Best-before dates | Goods near their date are listed 3 days earlier. | GAS-050 | P2 | new |
| GAS-056 | Hygiene checks | Temperature and cleaning checks are recorded with person and time. Scope to be confirmed. | `maintenance_tasks` | P1 | new |
| GAS-057 | Demand forecast | The page estimates guests per hour from sold tickets. | `reservations` | P3 | new |
| GAS-058 | Best sellers | A report ranks items by number, revenue and margin. | `reservation_items` | P2 | new? |
| GAS-059 | Catering for events | An offer for a group contains food, drinks and room. | `organizations` | P3 | new |
| GAS-060 | Tip distribution | The tip pool of a day is divided among the staff on duty. | `tip_pools` | P3 | partial |
