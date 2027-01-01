# SHP: Fan Shop and Vouchers

Fields and priorities: see `../01-conventions.md`. A question mark after the state means that the
current code was not checked for this point; check it before work starts.

| ID | Feature | Behaviour and acceptance | Builds on | Prio | State |
|---|---|---|---|---|---|
| SHP-001 | Shop page | Guests see all active items with price and picture. | `shop` | P1 | exists |
| SHP-002 | Order request | Guests order online and pay at the counter. | `fanshop_orders` | P1 | exists |
| SHP-003 | Online payment | A shop order can be paid online before pick-up. | TIX-006 | P2 | new |
| SHP-004 | Order number shown | After ordering the guest sees the order number and the pick-up place. Today only a general text appears. | `shop.php` | P1 | new |
| SHP-005 | Order confirmation | The guest gets an e-mail with items, total and pick-up rule. | `mail_outbox` | P1 | new? |
| SHP-006 | Guest contact | Guests without an account leave name and e-mail with the order. | `fanshop_orders` | P1 | new? |
| SHP-007 | Order status | The guest sees open, ready and collected. | `fanshop_orders.status` | P2 | partial |
| SHP-008 | Ready for pick-up | Staff mark an order as ready; the guest is informed. | SHP-007 | P2 | new |
| SHP-009 | Orders not collected | Orders are cancelled after 7 days and the stock is returned. | SHP-007 | P2 | new |
| SHP-010 | Item page | Each item has its own page with pictures, sizes and description. | `fanshop_items` | P2 | new |
| SHP-011 | Variants | Size and colour have their own stock and article number. | `fanshop_items.sku` | P2 | new |
| SHP-012 | Categories and search | Guests filter by category and search by name. | `fanshop_items.category` | P2 | partial? |
| SHP-013 | Items in both languages | Name and description exist in German and English. | `fanshop_items.name_en` | P1 | partial |
| SHP-014 | Stock on the web | Low stock is shown, and sold-out items cannot be ordered. | `fanshop_items.stock` | P1 | partial |
| SHP-015 | Stock reservation | An online order reserves the stock until pick-up. | SHP-014 | P1 | new? |
| SHP-016 | Stock movements | Every change shows reason, person and time. | `audit_log` | P2 | new |
| SHP-017 | Reorder limit | Items below their limit appear on a list. | `fanshop_items.stock` | P2 | new |
| SHP-018 | Goods received | Staff record deliveries by scanning. | POS-041 | P2 | new |
| SHP-019 | Stocktake | Staff count items and confirm the differences. | SHP-016 | P2 | new |
| SHP-020 | Price labels | Labels with name, price and barcode can be printed. | `fanshop_items.sku` | P3 | new |
| SHP-021 | Return | Staff take back an item with the receipt and refund it. | POS-004 | P1 | new |
| SHP-022 | Exchange | An item is exchanged for another size without payment. | SHP-011 | P2 | new |
| SHP-023 | Withdrawal notice | The shop page states the rules for cancelling online orders. Legal check needed. | `shop` | P1 | new |
| SHP-024 | Items for a film | Film items appear on the film page while the film runs. | `films` | P3 | new |
| SHP-025 | Pre-order | New items can be ordered before their arrival. | SHP-002 | P3 | new |
| SHP-026 | Limited edition | The number per person can be limited. | `fanshop_items` | P3 | new |
| SHP-027 | Shop item with ticket | A shop item can be added during ticket booking. | TIX-014 | P2 | new |
| SHP-028 | Bundles | Several items are sold together for one price. | `fanshop_items` | P3 | new |
| SHP-029 | Member price | Members see their own price. | MEM-033 | P3 | new |
| SHP-030 | Delivery by post | Orders can be sent by post with shipping cost. Decision needed. | SHP-003 | P4 | new |
| SHP-031 | VAT rate per item | Each item stores its VAT rate. Today 19 percent is fixed in the code. | `pos_shop.php` | P1 | new |
| SHP-032 | Sync with Dolibarr | Items and stock are matched, and differences are shown. | `dolibarr_product_id` | P2 | partial |
| SHP-033 | Shop without Dolibarr | The shop works from the local database when Dolibarr is off. | `gastro_catalog.php` | P1 | exists |
| SHP-034 | Shop report | Revenue, number and margin per item and period. | `fanshop_order_items` | P2 | new? |
| SHP-035 | Item import | Items can be imported from a CSV file with a preview of errors. | `admin_fanshop` | P3 | new |
| SHP-036 | Buy a voucher online | Guests choose a value and get the voucher after payment. | `vouchers` | P1 | partial? |
| SHP-037 | Voucher as PDF | The voucher has a gift design, a code and its value. | `pdf.php` | P2 | new? |
| SHP-038 | Personal message | The buyer adds a text and sends the voucher to another person. | SHP-036 | P3 | new |
| SHP-039 | Delivery on a date | The voucher is sent on a chosen day. | SHP-038 | P3 | new |
| SHP-040 | Remaining value | A voucher can be used in parts, and the rest stays valid. | `vouchers.value` | P1 | new |
| SHP-041 | Check the value | Guests see the remaining value by entering the code. Attempts are limited. | SHP-040 | P2 | new |
| SHP-042 | Use once | A voucher cannot be used twice at the same time. | `voucher.php` | P1 | exists |
| SHP-043 | Voucher expiry | The expiry date follows a documented rule. Legal check needed. | `vouchers` | P1 | new |
| SHP-044 | Block a voucher | Staff block a lost voucher and issue a new one. | `admin_vouchers` | P2 | new? |
| SHP-045 | Refund to voucher | A cancelled booking can be refunded as a voucher if the guest agrees. | TIX-039 | P2 | new |
| SHP-046 | Voucher after cancellation | Cancelling a booking returns the voucher used for it. | `vouchers.reservation_id` | P1 | new? |
| SHP-047 | Gift card | A plastic card is activated at the till and can be reloaded. | SHP-040 | P3 | new |
| SHP-048 | Company vouchers | A company orders many codes with one invoice. | `organizations` | P3 | new |
| SHP-049 | Voucher batches | Staff create many codes at once and export them. | `admin_vouchers` | P2 | new? |
| SHP-050 | Partner vouchers | Codes of partners are accepted and billed monthly. | SHP-049 | P4 | new |
| SHP-051 | Open voucher value | A report shows the value of all vouchers not yet used. | `vouchers` | P1 | new |
| SHP-052 | Single or multi purpose | Each voucher type stores how it is taxed. Tax adviser decides. | SHP-051 | P1 | new |
| SHP-053 | Experience voucher | A voucher covers two tickets with menu instead of a value. | SHP-036 | P3 | new |
| SHP-054 | Voucher at the kiosk | The kiosk reads a voucher code. | POS-051 | P2 | new |
| SHP-055 | Misuse warning | Many wrong codes from one address are blocked and reported. | `login_attempts` | P2 | new |
| SHP-056 | Voucher history | Staff see purchase, use and refund of one code. | `audit_log` | P2 | new |
| SHP-057 | Lost and found | Found items are recorded with date and place; guests can ask online. | new | P3 | new |
| SHP-058 | Poster sale | Used posters can be offered with film and condition. | `fanshop_items` | P4 | new |
| SHP-059 | Wish list | Members save shop items. | `watchlist` | P4 | new |
| SHP-060 | Gift packaging | Packaging can be added to an order for a fee. | SHP-002 | P4 | new |
