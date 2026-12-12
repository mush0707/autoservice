# Հաճախորդներ / Տեխսպասարկում — the database (phase 4) — answered (D-AS-30, D-AS-32)

On D-AS-20, D-AS-23…25. PostgreSQL 17, as the warehouse and the orders ([../orders/db.md](../orders/db.md)): money in
whole drams (`bigint`), quantities `numeric(12,3)` (whole for «հատ» / «հավաքածու», D-AS-16), every table with
`created_at` / `updated_at` unless it says «never edited», every write of several rows in one transaction. A history
row (who, when, from → to) is never edited — the pattern of the price, the code and the order's status.

## 1. The clients and their cars (D-AS-23)

| table | columns | notes |
|---|---|---|
| `clients` | id, kind, name, tax_number, email, note, is_archived | a client may have no car — one who buys parts but does not bring their car to us (D-AS-30); `kind` `person` or `company`; `tax_number` (ՀՎՀՀ) only for a company, unique when given; archived, never deleted (their history stays) |
| `client_phones` | id, client_id, phone, label, sort | one or more; stored as digits with `+`, shown formatted; the first is the main one; **unique**: a phone another client holds is refused on its field with that client's name and a link (D-AS-30, Q4) |
| `cars` | id, client_id, vin, model_id, year, plate, mileage, note | `model_id` → the warehouse's `vehicle_models` (its make through it); `vin` 17 characters, unique when given (an old car may have none); `plate` searchable; `mileage` — the last known (km), raised by each work order's arrival mileage, never lowered |
| `car_owner_changes` | id, car_id, from_client_id, to_client_id, user_id, created_at | a sold car moves to its new owner; its work orders stay with the car; never edited |

## 2. The services library (D-AS-24 (3))

| table | columns | notes |
|---|---|---|
| `service_groups` | id, name_hy, name_en, sort | managed (e.g. «Շարժիչ», «Ընթացային մաս», «Դիագնոստիկա») |
| `services` | id, group_id, name_hy, name_en, price, is_archived | `price` — the default in drams, editable in a work order; archived, not deleted |

## 3. The work orders (Տեխսպասարկում)

| table | columns | notes |
|---|---|---|
| `work_orders` | id, number, client_id, car_id, mileage, complaint, status, cancel_reason, created_by, handed_over_at | `number` `T-0001` … (Q1); `car_id` of that client at creation; `status` `accepted` (Ընդունված) → `in_work` (Աշխատանքում) → `ready` (Պատրաստ) → `handed_over` (Հանձնված), or `cancelled` with its reason before `handed_over`; nothing is edited after `handed_over` or `cancelled` |
| `work_order_status_changes` | id, work_order_id, from_status, to_status, user_id, created_at | never edited |
| `work_order_works` | id, work_order_id, service_id, name, price, note | from the library (`service_id`) or typed (`service_id` null); `name` and `price` copied at adding, the price editable while the order is open |
| `work_order_parts` | id, work_order_id, part_id, quantity, price, status, issued_quantity, order_line_id | **a request to the warehouse** (D-AS-24): `quantity` asked; `price` — the part's sale price at adding, editable (D-AS-24 (2)); `status` `requested` → `answered` (the warehouse accepted it fully or in part); **`issued_quantity`** — what the warehouse accepted; **missing = quantity − issued** stays on the line until the order closes (D-AS-25 (6)); `order_line_id` → the orders' line it was ordered in (a new draft order, or attached to an existing one); the order's total counts `issued_quantity × price` |

The total of a work order = Σ works' price + Σ parts' `issued_quantity × price`. No payment tracking now (D-AS-23).
After `handed_over` everything stays — the missing parts with their order links included (D-AS-25 (6)).

## 4. The warehouse's «Ելք» — the requests, the sale, the write-off (D-AS-24 (4), D-AS-25 (7), (8))

| table | columns | notes |
|---|---|---|
| `stock_reservations` | id, work_order_part_id, stock_id, quantity, user_id, created_at | made when the warehouse **accepts** a request: from which place(s) (a stock row each); the place's **free** quantity = `stock.quantity` − its open reservations; released when the order is cancelled (Q2); turned into a sale at `handed_over` |
| `sales` | id, number, work_order_id, client_id, total, user_id, created_at | `number` `S-0001` … (D-AS-30); **`client_id` always required** — every exit has a client (D-AS-30); made by a work order's `handed_over` (`work_order_id`, its client) or by a **direct sale** in «Ելք» (`work_order_id` null, a client picked or made there, without a car); never edited (a return is its own row, D-AS-32) |
| `sale_lines` | id, sale_id, part_id, stock_id, quantity, price, amount | the stock row it left from; `price` — the work order's (or the direct sale's, editable) price; `amount` = quantity × price; the stock goes down by `quantity` in the same transaction |
| `sale_returns` | id, number, sale_id, client_id, note, user_id, created_at | **a return** (D-AS-32): `number` `R-0001` …; the sale's client; never edited |
| `sale_return_lines` | id, sale_return_id, sale_line_id, part_id, quantity, amount, write_off_id | at most the sale line's quantity less what came back before; `amount` at the sale's price; the part goes back to stock **with no place** («Չդասավորված», the orders' D-AS-6 (1)) and is placed from there by a move; a broken one is written off at once (`write_off_id`, reason `damaged`) |
| `write_offs` | id, part_id, stock_id, quantity, reason, note, damaged_item_id, user_id, created_at | `reason` one of `damaged`, `lost`, `internal_use`, `other` — `note` required for `other` (D-AS-25 (8)); `damaged_item_id` when it writes off an order's damaged item (D-AS-6 (2)); the stock goes down at once; never edited |

The stock goes down only by a sale line or a write-off, and comes back by a return line; a reservation keeps the quantity on its shelf, but nobody
else can take it.

**Built 2026-12-12 by AS-021** (`database/migrations/2026_12_12_000004_create_warehouse_exit_tables.php`), the tables as
written, with these readings (the ticket's `decisions.md`): a reservation is open while its row exists — the handover and
the cancel delete it (no status column); `sale_lines.stock_id` and `write_offs.stock_id` are nullable — null for a damaged
item's or a broken return's write-off (they never lay in stock), and set null when the place is emptied (a place at 0 is
removed, B-STOCK-10), the history row itself staying; one sale per work order (a partial unique index).

## 5. The orders — what changes

| table | change | why |
|---|---|---|
| `order_lines` | — (the link lives on `work_order_parts.order_line_id`) | a missing part ordered as a draft order or **attached to an existing order** (D-AS-25 (6)); «attach» also joins the orders' general «Մնացած» |

## 6. Permissions (new)

`clients.view`, `clients.manage`; `service.view`, `service.manage` (work orders: create, works, parts, steps, cancel);
`services.manage` (the library); `warehouse.exit` (accept requests, direct sale, return, write-off).

## Questions for the owner

- **Q1. The numbers.** (a) `T-0001` for a work order, `S-0001` for a sale — *recommended*, as the orders' `P-0001`;
  (b) by year, `T-2026-0001`.
- **Q2. A work order cancelled after the warehouse accepted its parts.** (a) The reservations are released, the parts
  stay on their shelves — *recommended*; (b) the warehouse must confirm the return.
- **Q3. A return after the sale** (the client brings a part back). (a) Not now — *recommended*; (b) a return in «Ելք»
  that puts the stock back.
- **Q4. A client with the same phone as another.** (a) Warned with the other client's name and a link, saved if the person
  confirms — *recommended*; (b) refused.

## The answers (D-AS-30, 2026-12-12)

Q1 (a) `T-0001`, `S-0001`; Q2 (a) released by themselves; Q4 (b) refused. Q3 not answered as asked — instead every
exit (sale) has a client, and a client may have no car; **the return after a sale is still open.**

D-AS-32: the return now, in «Ելք» — `sale_returns`, `sale_return_lines` (§ 4).
