# AS-008 — Պատվերներ' server: suppliers, orders, the invoice over several orders, receiving into the warehouse (D-AS-4…15)

| Field | Value |
|---|---|
| Type / version | features · Unassigned |
| Branch | `as-008` from `main` (the commit of D-AS-15 or later) in `/home/mush/projects/.work/as-008/wt`. Never push. Never `git stash`. |
| Model / effort | opus / high; say in the first answer which model the chat runs on |
| Complexity | 5 — a new section's whole server, a new dependency, a change to the warehouse's `stock`, money in a foreign currency, one transaction over several orders |
| Depth | `wide` — `composer.json`, `config/permissions.php`, `routes/web.php`, the warehouse's stock: `php artisan test` and `npm test` whole, `npm run build`, the reviewer |
| Needs | AS-002, AS-006, AS-007 — on `main` (`33d6708`) |
| Read only | `CLAUDE.md`; `program/tasks/README.md`; **`program/analysis/orders/db.md` and `scenarios.md` (approved — the source of truth)**; `program/analysis/orders/README.md` (§ The invoice's standard, the readings); `program/decisions.md` D-AS-4, -6, -9…15; the samples `program/analysis/orders/data/{dpl-sample.xls,po-contract-sample.xlsx}`; `trennity/analysis/autoservice-warehouse/db.md` (the conventions); `app/Warehouse/` (the services' style: one transaction, `Refusal::on`, locks); `program/review/README.md` |
| Pre-approved | `composer require phpoffice/phpspreadsheet` (D-AS-15); migrations and models of every table of `db.md` §§ 1–3; the `stock` change of `db.md` § 4 (a row with no place, at most one per part, the check «not both»); `app/Orders/` (services, the invoice reader); `app/Http/Controllers/Orders/`, `app/Http/Requests/Orders/`; the routes of `scenarios.md` § The routes and their permissions (`orders.manage`, `orders.invoices.upload`, `orders.receive`, `suppliers.manage` new; `orders.view` exists) in `config/permissions.php`; the orders' section leaving `PageController::section` (its own controller), **with interim Inertia pages** `Orders/Index`, `Orders/Show`, `Orders/Invoice` that only dump their props in a `<pre>` — AS-009 draws them; the seeder of `order_scenarios` (one row) and, for the dev database only, a demo seeder (suppliers, orders in every status, one invoice — the design's sample data); `StockService` / `StockQueries` for the no-place row and the move from it; `lang/{hy,en}/app.php`; tests; `README.md`, `program/README.md` |
| Not pre-approved | any table or column outside `db.md`; a purchase price on the part (D-AS-10 (4)); reading the PO contract (kept as a file only); any other dependency; real screens (AS-009) (→ STOP) |

## Request
The owner, 2026-12-11…12: the orders to suppliers (D-AS-4) with his answers D-AS-6, -9, -10, -11, -12, -13, the design
approved (D-AS-14), the Excel reader (D-AS-15). Verbatim in `program/decisions.md`.

## Questions and answers
All answered in D-AS-6…15 — the approved `db.md` and `scenarios.md` carry them. Key ones: one invoice over several orders,
its orders found by `ORDER NO` (= an order's `supplier_order_no`); a row that does not fit is kept, `is_ignored`, counted
nowhere; one order in one invoice only; the invoice's steps move all its orders; no cancel once in an invoice; «Ստացված»
puts the good quantity in the warehouse **with no place**, the damaged apart; price and currency per invoice line in minor
units; our number `P-0001`; a new order from the general «Remaining» takes one supplier's lines.

## Task
The whole server of scenarios O1–O12, answering Inertia props (no JSON API — the general «Remaining» and the invoice's
preview are props / a POST that answers the page back, as the warehouse's import does):

- **Suppliers** (O11): create, edit, archive / restore; the name unique ignoring case and spaces; e-mail checked.
- **Orders** (O1–O6): the list's props (filters status / supplier / scenario, one search over our number, the supplier's
  number and the invoice number, newest first, paginated, each row's remaining count); create (draft) and edit in `draft` /
  `waiting`; `waiting` needs the supplier and a line; `active` needs the supplier's number, unique per supplier
  (the refusal names the other order); the PO contract's file (upload / download / delete while not received); cancel with
  a reason in `draft` / `waiting` / `active` only; every step written to `order_status_changes` (who, when). Our number is
  given in the same transaction as the order (`P-0001`, never reused, concurrency-safe). A part without a code refused.
- **The invoice** (O7, O8): `POST /orders/invoices/preview` reads the uploaded file (.xls / .xlsx, PhpSpreadsheet) — the
  header row found by its names (`SUPPLIED PARTS NO`, `DESCRIPTION`, `QTY`, `… UNIT PRICE (USD)` → the currency from the
  brackets, `… AMOUNT (USD)`, `ORDER NO`, `CASE NO`, `PACKAGE NO`, `REMARK`; case and spaces ignored; the `PL` sheet ignored),
  matches each row to an `active` order of ours by `ORDER NO` and to that order's line by the code (current, other or old —
  AS-007's matcher), marks the others ignored with their reason, and answers the preview grouped by order with the totals and
  the number prefilled from the file's name; refusals as `scenarios.md` O7. `POST /orders/invoices` saves the same (the file
  kept under `storage/app/invoices/`), moves its orders to `pickup`, sets each line's `confirmed_quantity` and `is_filled` —
  one transaction. Customs and received act on the invoice and all its orders. Received: per row a damaged quantity
  (0 … the row's), the good quantity into the warehouse's no-place row of the part (added), the damaged into
  `damaged_items` — one transaction, the rows locked.
- **Remaining** (O9, O10): per order and over all orders by supplier; the new order from picked lines (one supplier) marks
  them filled with `carried_to_line_id`.
- **The warehouse** (O12): `stock` may hold a part with no place; the parts list's filter «Չդասավորված» with its count; the
  move (D3) accepts the no-place row as its source.

**Acceptance (the owner, after AS-009):** the main path of the design's prototype works end to end; for this ticket the
report shows it run by tests and by the interim pages' props (the sample DPL file read: 3 rows, one `ORDER NO`).

**Out of scope:** the screens (AS-009); the law's amendments (AS-009); the PO contract's reading; the damaged items' fate.

## Project
`program/analysis/orders/db.md` (all), `scenarios.md` O1–O12 and its routes table; the design (D-AS-14) for the props'
shape only. Design rules: G-UX-05 (every refusal on its field, HY / EN). No behaviour rules (no screens) — AS-009 names them.

## Engineering
### Done — what exists
- `routes/web.php:20-23` — `/orders` served by `PageController::section` (the empty section); `config/permissions.php:16` — `orders.view`
- `app/Warehouse/Stock/StockService.php` — `put` / `set` / `move`, one transaction, locks; `database/migrations/2026_12_11_000003_create_stock_table.php:25-28` — `stock_one_place_check`, the two partial unique indexes
- `app/Warehouse/Library/PartSearch.php` and AS-007's old-code matcher — finding a part by any code
- `app/Warehouse/Import/PartsImporter.php` — the dry-run / apply pattern and its row errors
- `app/Warehouse/Refusal.php` — refusals on a field

### Planned
- `composer require phpoffice/phpspreadsheet`; the reader in `app/Orders/Invoice/` tested on the two sample files (the PO contract must be refused as «not the DPL shape», naming the missing `ORDER NO` column).
- Migrations: `suppliers`, `order_scenarios`, `orders`, `order_lines`, `order_status_changes`, `order_files`, `invoices`, `invoice_lines`, `damaged_items`; the `stock` check and a partial unique index `(part_id) WHERE cell_id IS NULL AND place_description_id IS NULL`.
- Services: `SupplierService`, `OrderService` (create / edit / steps / cancel / number), `InvoiceService` (preview / save / customs / receive), `RemainingQueries`.
- Controllers, Form Requests, the routes, the permissions; the interim pages; `RoutesTest` green.
- Tests: a feature test per route (its page or redirect, 403 without the permission, guest → login, each refusal on its field); the status machine (every allowed and refused step); the number under two parallel creates; the invoice reader (both samples, a renamed column, an empty file, a non-Excel file); matching (old code, an unknown order, a code not in the order → ignored); the receive's transaction (a failure leaves no stock and no damaged row); the remaining and the new order from it; the no-place stock and its move.

## Sources
- `program/analysis/orders/{README,db,scenarios}.md`, `program/analysis/orders/data/`, `program/decisions.md`
- `routes/web.php`, `config/permissions.php`, `app/Warehouse/**`, the stock migration

## Items
1. The dependency and the invoice reader, tested on the samples.
2. The migrations, models, seeders (scenario; the dev demo).
3. Suppliers and orders (O1–O6, O11) — services, routes, tests.
4. The invoice (O7, O8) and the receive into the warehouse; remaining (O9, O10) — tests.
5. The warehouse's no-place stock (O12) — tests.
6. The three test commands green.
7. **Docs** — `README.md`, `program/README.md` (the orders' row: built server, screens in AS-009), `db.md`'s status.
8. **Review** — the reviewer (depth `wide`).
9. **Report** — with the landing block; what the owner can check now (the interim pages' data) and what AS-009 will draw.

## Done when
- Every scenario O1–O12 works on the server with its refusals, tested; the sample DPL is read; the three commands green;
  the report, the review and the ledger written on `as-008`.
