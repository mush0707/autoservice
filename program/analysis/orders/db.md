# Պատվերներ — the database (phase 4) — approved (D-AS-12)

On D-AS-4, D-AS-6, D-AS-9…11. PostgreSQL 17, as the warehouse (`trennity/analysis/autoservice-warehouse/db.md`): money in
whole units of its currency (drams; a foreign price in its **minor units**, cents, with its currency), quantities
`numeric(12,3)`, every table with `created_at` / `updated_at` unless it says «never edited», every write of several rows
in one transaction. **Status: approved 2026-12-11 (D-AS-12)** — Q1–Q3 (a), Q4 as the owner changed it (below). **Built
2026-12-12 by AS-008** (`database/migrations/2026_12_12_00000{1,2}_*.php`): the tables as written; the file paths are
under the private local disk (`storage/app/private/{invoices,orders}/`).

## 1. The suppliers (D-AS-10 (1), D-AS-11 (7))

| table | columns | notes |
|---|---|---|
| `suppliers` | id, name, country, phone, email, note, is_active | name unique ignoring case and spaces; archived (`is_active` false) ones are not offered for a new order; no bank details now |

## 2. The orders

| table | columns | notes |
|---|---|---|
| `order_scenarios` | id, key, name_hy, name_en | seeded, not managed (D-AS-4): one row `china` «Պատվեր դեպի Չինաստան» |
| `orders` | id, number, scenario_id, supplier_id, status, supplier_order_no, cancel_reason, created_by, created_at, updated_at | `number` — ours, given at creation (Q2); `supplier_id` required from `waiting`; `status` one of `draft`, `waiting`, `active`, `pickup`, `at_customs`, `received`, `cancelled`; `supplier_order_no` — the PO contract's `Contract No`, entered at `active`, required from there, unique per supplier; `cancel_reason` required when `cancelled` |
| `order_lines` | id, order_id, part_id, quantity, confirmed_quantity, is_filled, carried_to_line_id | `quantity` ordered (> 0); `confirmed_quantity` — the invoice's quantity for it (0 until then); **`is_filled`** (D-AS-6 (5)) — true when confirmed ≥ ordered, or when its remaining is carried into a new order (`carried_to_line_id` → that order's line); while false, **remaining = ordered − confirmed**; unique (order_id, part_id); a part without a code cannot be added (D-AS-11 Q1) |
| `order_status_changes` | id, order_id, from_status, to_status, user_id, created_at | the order's history (who, when, which step); never edited — the same pattern as the price and the code |
| `order_files` | id, order_id, kind, path, original_name, size, user_id, created_at | `kind`: `po_contract` (the supplier's contract, kept, not read — D-AS-11 (6)), `other`; never edited, deletable only while the order is not `received` |

Editing: `draft` and `waiting` — lines, supplier, quantities; from `active` nothing but the status steps and the files
(D-AS-4). Cancel from any status before `received`, the reason required.

## 3. The invoice — the shipment's document (D-AS-10 (1), D-AS-11 (6))

| table | columns | notes |
|---|---|---|
| `invoices` | id, number, supplier_id, currency, file_path, original_name, status, uploaded_by, created_at, updated_at | uploaded from **one global button of the page**; its orders are found by the file's `ORDER NO`s (D-AS-12); `supplier_id` theirs (one supplier a file); `number` — searchable, prefilled from the file's name («DPL 261119MS09131ED-AIR» → `261119MS09131ED`), editable at upload, unique per supplier; `currency` from the price column's header («USD»); `status` `pickup` → `at_customs` → `received` (Q1); the file kept as uploaded |
| `invoice_lines` | id, invoice_id, row_no, order_id, order_line_id, part_id, is_ignored, code, description, quantity, unit_price, amount, case_no, package_no, remark | one row of the file; `order_id` by its `ORDER NO` = an order's `supplier_order_no`; `part_id` by `code` (current, other or old code — AS-007); `unit_price`, `amount` in the currency's minor units (D-AS-10 (4)); **`is_ignored`** — true when its `ORDER NO` is not one of our active orders or its code is not a line of that order (D-AS-12: «cannot happen», provided for): kept, shown disabled, counted nowhere; `order_line_id` set on every row that is not ignored |
| `damaged_items` | id, invoice_line_id, part_id, quantity, user_id, created_at | entered at «Ստացված»; **apart from the order's line** (D-AS-6 (2)); their fate later; never edited |

At upload, per order: `confirmed_quantity` of each line = the sum of its invoice lines; `is_filled` recalculated.

## 4. The warehouse — what changes

| table | change | why |
|---|---|---|
| `stock` | a row may have **no place** (both `cell_id` and `place_description_id` null) — at most one such row per part; the check becomes «not both» | «Ստացված» sends the good quantity (received − damaged) in with no place; the warehouse's filter «Չդասավորված» lists them; placing one is a move (D3) from «no place» to a place (D-AS-6 (1)) |
| `parts` | — | the purchase price is not written to the part now (D-AS-10 (4): kept on the invoice's lines) |

## 5. Permissions (new)

`orders.view` (exists), `orders.manage` (create, edit, steps, cancel), `orders.invoices.upload`, `orders.receive`
(«Ստացված», the damaged — it writes the stock), `suppliers.manage`.

## Questions for the owner

- **Q1. Whose steps are «pickup → at customs → received»?** (a) The **invoice's** (the shipment travels as one): uploading
  it moves its orders to «pickup», and «at customs» / «received» are pressed once on the invoice and move all its orders —
  *recommended*; (b) each order's own buttons, one by one.
- **Q2. Our order number.** (a) Sequential, `P-0001`, `P-0002` … — *recommended*; (b) by year, `P-2026-0001`.
- **Q3. An order in two shipments.** The supplier sends part of an order now, the rest later. (a) No: an order is in one
  invoice; what did not come is its «remaining», re-ordered through the general «Remaining» button — *recommended*, as
  D-AS-4 describes; (b) yes, an order waits for several invoices.
- **Q4. A row of the file that does not fit** — its `ORDER NO` is not one of our active orders, or its code is not in the
  library. (a) The upload shows the file grouped by order first; such rows stand in red with their reason, a missing part
  can be added there (code, name, kind — as the entry); the upload is saved only when every row is resolved or skipped
  («Բաց թողնել», kept in the invoice as skipped) — *recommended*; (b) the whole file is refused.

## The answers (D-AS-12, 2026-12-11)

Q1 (a) — the invoice's steps move all its orders; Q2 (a) — `P-0001`; Q3 (a) — an order in one invoice only. Q4 changed:
the upload is a global button of the page, the orders found by the file's order numbers; a row whose code is not in the
order it names (or whose order is not ours / not active — the planner's reading) is shown disabled and ignored
(`invoice_lines.is_ignored`); nothing is created from the upload.
