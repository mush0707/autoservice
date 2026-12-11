# AS-008 — report (2026-12-12)

The whole server of Պատվերներ, scenarios O1–O12 (D-AS-4…15): suppliers, orders and their steps, and the invoice read
from the supplier's Excel over several orders. «Ստացված» puts the goods into the warehouse with no place. «Մնացած» lists
what did not come, and a new order can be made from it. The warehouse gets «Չդասավորված».
The session ran on **Opus 5.5** (opus / high, as the ticket asks), on branch `as-008` in
`/home/mush/projects/.work/as-008/wt`. Commits: `f0484df` (the server), `1f1c659` (docs), `fe6ed3e` (the review's fixes),
and this report's commit.

## What was done

1. **The dependency and the reader.** `phpoffice/phpspreadsheet` ^5.12 (D-AS-15).
   `App\Orders\Invoice\InvoiceReader` reads .xls / .xlsx:
   - It finds the header row by its names, ignoring case and spaces: `SUPPLIED PARTS NO`, `DESCRIPTION`, `QTY`,
     `… UNIT PRICE (XXX)`, `… AMOUNT (XXX)`, `ORDER NO`, plus `CASE NO`, `PACKAGE NO`, `REMARK` when present.
   - The currency comes from the brackets and must be the same in both columns. The sheet `PL` and the totals row are
     skipped.
   - Money is kept in the currency's minor units. A price with more decimals than the currency has is refused, never
     rounded. A formula cell gives its value.
   - **The owner's DPL sample reads as 3 rows of one `ORDER NO` (`261120MS09167ED`), 54.00 / 67.66 / 54.00 USD**
     ([data/sample-dpl-preview.json](data/sample-dpl-preview.json): the preview's props as the page will get them).
   - **The PO contract is refused** with «the columns «SUPPLIED PARTS NO», «ORDER NO» are missing».
2. **The tables.** The migrations of `db.md` §§ 1–3, as written: `suppliers`, `order_scenarios`, `orders`,
   `order_lines`, `order_status_changes`, `order_files`, `invoices`, `invoice_lines`, `damaged_items`.
   - Checks: the status list, the supplier from `waiting`, the supplier's number from `active`, the reason when
     `cancelled`.
   - Unique: the supplier's name (case and spaces ignored), the supplier's number per supplier (letters and digits),
     the invoice number per supplier (any case).
   - Our number `P-0001` comes from the sequence `orders_number_seq`.
   - `stock` (§ 4): the check is now «not both», and a partial unique index allows one no-place row per part.
   - Models for each table. `OrderScenarioSeeder` (one row `china`) runs from `db:seed`. `OrdersDemoSeeder` holds the
     design's sample data for the dev database only: `php artisan db:seed --class=OrdersDemoSeeder`. It is idempotent,
     refuses production and makes orders in every status and three invoices, the owner's DPL among them.
3. **Suppliers and orders (O1–O6, O11).** `SupplierService` and `OrderService`:
   - **Create** makes a draft, or goes straight to `waiting`. Our number is given in the order's own transaction.
   - **Edit** is allowed in `draft` / `waiting` only, and a kept part keeps its line.
   - **The steps:** `waiting` needs the supplier and a line. `active` needs the supplier's number, unique per supplier,
     and the refusal names the other order. The PO contract's file may come with it.
   - **Cancel** needs a reason and is allowed in `draft` / `waiting` / `active` only.
   - **Files** (upload, download, delete) are allowed while the order is not `received`.
   - Every step locks the order, reads its status again and writes `order_status_changes`.
   - Refused: no line, a quantity ≤ 0 or with more than three decimals, a part twice, a part without a code, an archived
     supplier.
4. **The invoice (O7, O8) and «Մնացած» (O9, O10).**
   - **Matching** (`InvoiceMatcher`): a row's order is the `active` order whose supplier number equals the row's
     `ORDER NO`. Its line is found by a current code of the line's part, then by an old main code (AS-007).
   - **Rows that do not fit** are kept, ignored and counted nowhere. Each has its reason: the order is not ours, the
     order is not active (with its status), the code is not in the order, or the code fits two lines.
   - **Refused:** no row of an active order, two suppliers in one file, a number already used.
   - **Preview:** `POST /orders/invoices/preview` answers the page back with `flash.preview`, grouped by order: rows,
     lines ordered vs in the file, totals, and the number prefilled from the file's name. Nothing is written.
   - **Save:** `POST /orders/invoices` sends the same file with `number`. It is read and matched again under locks, the
     file is kept, the orders move to `pickup`, and each line gets `confirmed_quantity` and `is_filled`. All in one
     transaction; on a failure the file is removed.
   - **Customs and received** step the invoice and all its orders. «Received» puts each row's good quantity into the
     warehouse with no place and the damaged into `damaged_items`, in one transaction.
   - **«Մնացած»** (`RemainingService`) covers the lines of orders that are in an invoice and not filled. A new order from
     one supplier's picked lines makes a draft (a part picked from two orders becomes one line) and fills the old lines
     with `carried_to_line_id`. A removed or cancelled new line gives the remaining back.
5. **The warehouse (O12).** `Place::none()`; `StockService::put` with no place; the move (D3) takes the no-place row as
   its source and refuses to move a part back to no place. `?place=none`, `unplacedCount`, each row's `unplaced`
   (`stock_id`, `quantity`) on the parts list; `unplaced` on the part page's places. A part that an order or an invoice
   names is not deleted (`part_in_orders`; the new foreign keys would otherwise give a 500).
6. **Routes and permissions.** 18 routes under `/orders` and 3 under `/suppliers`, exactly as `scenarios.md`'s table
   lists them. New keys: `orders.manage`, `orders.invoices.upload`, `orders.receive`, `suppliers.manage`. `/orders`
   leaves `PageController::section`. The interim pages `Orders/Index`, `Orders/Show`, `Orders/Invoice` print their
   props in a `<pre>`; AS-009 draws them.
7. **Docs.** `README.md` («The orders (AS-008)», where things are, the stack), `program/README.md` (the pages table),
   `db.md` (built), `analysis/orders/README.md` (phase 8).

## Tests

| Command | Result |
|---|---|
| `flock … php artisan test` | **218 passed** (2633 assertions). The orders' own: 52, in `tests/Unit/Orders/{InvoiceReader,OrderService,InvoiceService,RemainingService}Test` and `tests/Feature/Orders/{OrdersAccess,OrdersPages,OrdersActions,UnplacedStock}Test` |
| `flock … npm test` | **137 passed** (14 files) |
| `flock … npm run build` | clean (vue-tsc + vite) |

What the tests cover:
- **The reader:** both samples; headers in another case and spacing; a renamed column; mixed currencies; an empty
  file; a non-Excel file; a bad quantity and price; a row without an `ORDER NO`; thousands written as text; a formula
  cell; the number from the file's name.
- **The orders:** every step of the status machine, 7 × 7 allowed and refused. The number on two connections at once and
  after a rollback. The lines' refusals. A cancelled order frees its number.
- **Matching:** an old code; an unknown order; an order that is not active; a code that is not in the order.
- **Receive:** a refusal on the second row leaves no stock, no damaged row and the invoice at customs. A second receive
  adds to the same no-place row.
- **Remaining:** the counts, the carry, and the refusals on the picked line.
- **Every route:** its page or redirect with `flash`, the guest sent to the login, 403 without its one key, and each
  refusal on its field in HY. A check that every orders text is in both languages with the same placeholders.
- **O12:** one no-place row per part, the filter and its count, the move from no place. The dev demo makes every status.

## Review

A reviewer subagent (opus) returned 10 findings; [review.md](review.md) has the triage. **Fixed (6):**
- a cancelled order frees its supplier number;
- formula cells are read as values;
- the row limit is checked before loading;
- the remaining's refusal lands on its picked line;
- the invoice page gives an honest reason for an ignored row;
- the suppliers' contacts go only to `suppliers.manage`.

**Deferred (3, BACKLOG B-007…B-009):**
- a number shared by two suppliers' orders;
- the warehouse screens' no-place label and `only` (AS-009's);
- the warehouse's flat size-rule messages, found by the session.

**Kept as is (2):** the precision per unit; the strength of the number's test. Three new checks were added to
`program/review/README.md` § Check.

## Deviations

- **The files' folder.** The files are on the private local disk: `storage/app/private/invoices/` and
  `storage/app/private/orders/{id}/`. The ticket wrote `storage/app/invoices/`; Laravel 13's `local` disk is rooted at
  `private/`. Both are outside the web.
- **No `order_no` on `invoice_lines`.** It is not in db.md. So the saved invoice's ignored row names its reason in
  general («its order was not one of our active orders»); only the preview names the number.
- **«Մնացած» exists only once an order is in an invoice** (`pickup`, `at_customs`, `received`). Before that the order
  has not been answered; otherwise every new order would show all its lines as remaining.
- **A removed or cancelled new line gives the remaining back** to the old line (`is_filled` false again). The scenarios
  are silent here.
- **Every save of an order needs a line**, a draft too, as O2's refusal «no line» reads.
- **A part that an order names cannot be deleted** (`PartService::delete`, outside Pre-approved). Without the check,
  deleting it would give a 500.
- **The demo makes three invoices**, not one, so that «at customs» and «received» also exist.
- **The parts search for the order's form** is the warehouse's `/warehouse/lookup/parts` (`warehouse.view`). A person
  with only `orders.manage` cannot use it. AS-009 decides whether the orders need their own lookup, which would be a
  route outside today's table.
- **The dev database was not migrated** (the landing does it). The props shown are from the test database, in a
  transaction that was rolled back.

## For the owner

Ինչ փոխվեց
- Պատվերներ — բաժինն այլևս «պատրաստ չէ» չի գրում. էջը ցույց է տալիս սերվերի տվյալները՝ պատվերներ, ինվոյս, մնացած (առաջ՝ դատարկ էջ). իսկական էկրանը՝ AS-009-ում
- Պատվերներ — սերվերը պատրաստ է՝ մատակարարներ, պատվերի քայլերը սևագրից մինչև ստացված, չեղարկում պատճառով, PO պայմանագրի ֆայլ (առաջ՝ չկար)
- Ինվոյս — մատակարարի Excel-ը (DPL) կարդացվում է, պատվերները գտնվում են ORDER NO-ով, չհամապատասխանող տողերն անտեսվում են պատճառով (առաջ՝ չկար). ձեր նմուշը՝ 3 տող, մեկ պատվեր
- Ստացված — լավ քանակը մտնում է պահեստ «առանց տեղի», վթարվածը՝ առանձին ցուցակ (առաջ՝ չկար)
- Մնացած — ինչ ինվոյսը չբերեց, և դրանից նոր պատվեր՝ մեկ մատակարարի (առաջ՝ չկար)
- Պահեստ — սերվերը տալիս է «Չդասավորված» ֆիլտրը և «Տեղադրել»-ը (տեղափոխում առանց տեղից). էկրանի կոճակները՝ AS-009-ում
- Պահեստամաս — պատվերում եղածը այլևս չի ջնջվում, միայն արխիվացվում է (առաջ՝ կտար սխալ)

**What can be checked now.** There are no screens yet: `/orders` and its pages print their data. **What AS-009 will
draw:** every window of the approved design (D-AS-14), plus «Չդասավորված» and «Տեղադրել» in the warehouse (B-008).

Landing. The session ran the dry run: `git merge --no-ff --no-commit as-008` in a throwaway worktree of `main` came out
**clean**, and that worktree was removed afterwards. The planner lands, then:

```bash
git -C /home/mush/projects/autoservice merge --no-ff as-008
git -C /home/mush/projects/autoservice worktree remove /home/mush/projects/.work/as-008/wt
git -C /home/mush/projects/autoservice branch -d as-008
rm -rf /home/mush/projects/.work/as-008
cd /home/mush/projects/autoservice && composer install && php artisan migrate && php artisan db:seed && npm run build
php artisan db:seed --class=OrdersDemoSeeder   # optional: the sample orders on the dev database
```

The interim pages can be opened after the landing, once the demo has been seeded:

```zipup-checks
ticket: AS-008
list: the orders' server through the interim pages (the screens are AS-009's)
where: http://127.0.0.1:8000 after the landing and the demo seeder
- /orders | 7 orders (every status), «remainingCount» 2, the suppliers with one archived
- /orders?q=261120 | one order, its invoice 261120MS09167ED
- the order of 261120MS09167ED | the history draft → waiting → active → pickup; SMART KEY 150 ordered, 140 confirmed, 10 remaining, 54.00 USD
- /orders/invoices/<the 261206CQ00450 one> | status at_customs; one row ignored «… does not fit one line of P-…»
- /orders/remaining | 2 lines remaining: the keys and the display
- /warehouse?place=none | the parts received with no place, «unplacedCount»
```
